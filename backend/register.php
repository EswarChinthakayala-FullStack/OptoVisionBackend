<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$fullName = isset($data['full_name']) ? trim($data['full_name']) : '';
$email = isset($data['email']) ? trim($data['email']) : '';
$phone = isset($data['phone']) ? trim($data['phone']) : '';
$password = isset($data['password']) ? $data['password'] : '';
$confirmPassword = isset($data['confirm_password']) ? $data['confirm_password'] : '';

// Validate inputs
if (empty($fullName) || empty($email) || empty($password)) {
    sendResponse(false, 'Full name, email, and password are required');
}

if (!isValidEmail($email)) {
    sendResponse(false, 'Please enter a valid email address');
}

if (strlen($password) < 6) {
    sendResponse(false, 'Password must be at least 6 characters');
}

if (!empty($confirmPassword) && $password !== $confirmPassword) {
    sendResponse(false, 'Passwords do not match');
}

// Connect to database
$conn = getConnection();

// Detect Schema
$res = $conn->query("SHOW COLUMNS FROM users");
$cols = [];
while ($row = $res->fetch_assoc()) { $cols[] = $row['Field']; }

$userIdCol = in_array('user_id', $cols) ? 'user_id' : 'id';
$passCol = in_array('password_hash', $cols) ? 'password_hash' : 'password';
$nameCol = in_array('full_name', $cols) ? 'full_name' : null;
$verifiedCol = in_array('is_verified', $cols) ? 'is_verified' : null;

// Check if email already exists
$stmt = $conn->prepare("SELECT $userIdCol FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    sendResponse(false, 'Email already registered');
}

// Hash password
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// Build dynamic insert
$fields = ['email', $passCol];
$types = 'ss';
$vals = [$email, $passwordHash];

if ($nameCol) { $fields[] = $nameCol; $types .= 's'; $vals[] = $fullName; }
if ($verifiedCol) { $fields[] = $verifiedCol; $types .= 'i'; $vals[] = 0; }

$placeholders = implode(',', array_fill(0, count($fields), '?'));
$sql = "INSERT INTO users (" . implode(',', $fields) . ") VALUES ($placeholders)";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$vals);

if (!$stmt->execute()) {
    sendResponse(false, 'Registration failed: ' . $conn->error);
}

$userId = $conn->insert_id;

// Check for verification_codes table
$hasVC = $conn->query("SHOW TABLES LIKE 'verification_codes'")->num_rows > 0;
if ($hasVC) {
    $otp = generateOTP();
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt = $conn->prepare("INSERT INTO verification_codes (user_id, code, expiry) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE code = ?, expiry = ?");
    $stmt->bind_param("issss", $userId, $otp, $expiry, $otp, $expiry);
    $stmt->execute();
    $otpSent = @sendEmail($email, 'Verify Account', "OTP: $otp");
    if (!$otpSent) {
        // Log the error but don't stop registration, maybe the user can try Resend OTP later
        error_log("Failed to send registration OTP to $email");
    }
}

$conn->close();

sendResponse(true, 'Registration successful!', [
    'user_id' => $userId,
    'email' => $email
]);
?>
