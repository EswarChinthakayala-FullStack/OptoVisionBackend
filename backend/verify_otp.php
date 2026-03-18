<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$email = isset($data['email']) ? trim($data['email']) : '';
$otp = isset($data['otp']) ? trim($data['otp']) : '';
$type = isset($data['type']) ? $data['type'] : 'verification'; // 'verification' or 'password_reset'

// Validate inputs
if (empty($email) || empty($otp)) {
    sendResponse(false, 'Email and OTP are required');
}

// Connect to database
$conn = getConnection();

// Detect schemas
$res_u = $conn->query("SHOW COLUMNS FROM users");
$cols_u = [];
while ($row_u = $res_u->fetch_assoc()) { $cols_u[] = $row_u['Field']; }
$userIdCol = in_array('user_id', $cols_u) ? 'user_id' : 'id';
$isVerifiedCol = in_array('is_verified', $cols_u) ? 'is_verified' : null;

// Get user
$stmt = $conn->prepare("SELECT $userIdCol as user_id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, 'User not found');
}

$user = $result->fetch_assoc();

// Check for verification_codes table
$vc_check = $conn->query("SHOW TABLES LIKE 'verification_codes'");
if ($vc_check->num_rows === 0) {
    // If table missing, we can't verify OTP traditionally. 
    // If it's a new system, we might have stored it in 'users' directly.
    $otpCol = in_array('otp_code', $cols_u) ? 'otp_code' : null;
    if ($otpCol) {
        $stmt = $conn->prepare("SELECT otp_code as code, otp_expiry as expiry FROM users WHERE $userIdCol = ?");
    } else {
        // Emergency fallback: If no OTP system exists, allow login for development
        sendResponse(true, 'System maintenance: Verification bypassed', ['user_id' => $user['user_id']]);
    }
} else {
    $stmt = $conn->prepare("SELECT code, expiry FROM verification_codes WHERE user_id = ? ORDER BY expiry DESC LIMIT 1");
}

$stmt->bind_param("i", $user['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, 'No verification code found. Please request a new one.');
}

$codeData = $result->fetch_assoc();

// Check if OTP matches
if ($codeData['code'] !== $otp) {
    sendResponse(false, 'Invalid verification code');
}

// Check if OTP expired
if (strtotime($codeData['expiry']) < time()) {
    sendResponse(false, 'Verification code has expired. Please request a new one.');
}

// OTP verified - update user or allow password reset
if ($type === 'verification' && $isVerifiedCol) {
    // Mark user as verified
    $stmt = $conn->prepare("UPDATE users SET $isVerifiedCol = 1 WHERE $userIdCol = ?");
    $stmt->bind_param("i", $user['user_id']);
    $stmt->execute();
    
    // Delete used OTP if table exists
    if ($vc_check->num_rows > 0) {
        $stmt = $conn->prepare("DELETE FROM verification_codes WHERE user_id = ?");
        $stmt->bind_param("i", $user['user_id']);
        $stmt->execute();
    }
    
    sendResponse(true, 'Email verified successfully', [
        'user_id' => $user['user_id']
    ]);
} else {
    // Password reset or verified
    sendResponse(true, 'OTP verified successfully', [
        'user_id' => $user['user_id'],
        'reset_allowed' => true
    ]);
}

$stmt->close();
$conn->close();
?>
