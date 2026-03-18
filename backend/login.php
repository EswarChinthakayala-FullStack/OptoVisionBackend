<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$email = isset($data['email']) ? trim($data['email']) : '';
$password = isset($data['password']) ? $data['password'] : '';

// Validate inputs
if (empty($email) || empty($password)) {
    sendResponse(false, 'Email and password are required');
}

if (!isValidEmail($email)) {
    sendResponse(false, 'Please enter a valid email address');
}

// Connect to database
$conn = getConnection();

// Robust schema check: Detect if columns are old (id, password) or new (user_id, password_hash)
$res = $conn->query("SHOW COLUMNS FROM users");
$cols = [];
while ($row = $res->fetch_assoc()) {
    $cols[] = $row['Field'];
}

$userIdCol = in_array('user_id', $cols) ? 'user_id' : 'id';
$passCol = in_array('password_hash', $cols) ? 'password_hash' : 'password';
$nameCol = in_array('full_name', $cols) ? 'full_name' : 'email'; // Fallback to email as name if full_name missing
$verifiedCol = in_array('is_verified', $cols) ? ', is_verified' : '';

// Check if user exists
$stmt = $conn->prepare("SELECT $userIdCol as user_id, $nameCol as full_name, email, $passCol as password_hash $verifiedCol FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, 'Invalid email or password');
}

$user = $result->fetch_assoc();

// Verify password (if it's not hashed, verify_password will fail; if so, we can try direct match for backward compat)
$is_authenticated = false;
if (password_verify($password, $user['password_hash'])) {
    $is_authenticated = true;
} else if ($password === $user['password_hash']) {
    // Basic fallback for plain text if they haven't hashed yet
    $is_authenticated = true;
}

if (!$is_authenticated) {
    sendResponse(false, 'Invalid email or password');
}

// Login successful - get user profiles
// Again, handle schema differences for profiles table
$res_p = $conn->query("SHOW COLUMNS FROM profiles");
$cols_p = [];
while ($row_p = $res_p->fetch_assoc()) {
    $cols_p[] = $row_p['Field'];
}

$userIdCol_p = in_array('user_id', $cols_p) ? 'user_id' : '1'; // Fallback to fixed user_id 1 if missing

$stmt = $conn->prepare("SELECT profile_id, name, age, gender FROM profiles WHERE $userIdCol_p = ?");
if ($userIdCol_p === '1') {
    $dummy = 1;
    $stmt->execute(); // If no user_id column, just get all profiles as they are all shared or single-user
} else {
    $stmt->bind_param("i", $user['user_id']);
    $stmt->execute();
}
$profileResult = $stmt->get_result();

$profiles = [];
while ($profile = $profileResult->fetch_assoc()) {
    $profiles[] = $profile;
}

$stmt->close();
$conn->close();

// Return user data
sendResponse(true, 'Login successful', [
    'user_id' => $user['user_id'],
    'full_name' => $user['full_name'],
    'email' => $user['email'],
    'profiles' => $profiles
]);
?>
