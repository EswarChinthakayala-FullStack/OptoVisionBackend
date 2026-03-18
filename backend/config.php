<?php
// Global Secure Configuration
// Global Configuration - Show errors during development to find sync issues
error_reporting(0);
ini_set('display_errors', 0);

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'optovision');
define('DB_PORT', 3306);

// Include SMTP Mailer
require_once 'smtp_mailer.php';

// API response settings
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

// Create database connection
function getConnection() {
    // Suppress warnings and errors for mysqli
    mysqli_report(MYSQLI_REPORT_OFF);
    
    // Use @ to suppress the warning output
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    
    if ($conn->connect_error) {
        // Log to server error log instead of showing user sensitive info
        error_log('Database connection failed: ' . $conn->connect_error);
        sendResponse(false, 'Service temporarily unavailable');
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Send JSON response
function sendResponse($success, $message, $data = null) {
    if (ob_get_length()) ob_clean(); // Ensure no garbage output interferes with JSON
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit();
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Generate OTP
function generateOTP($length = 6) {
    return str_pad(rand(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

// Send email using SMTP mailer
function sendEmail($to, $subject, $body) {
    return sendSmtpEmail($to, $subject, $body);
}

// Get POST data as JSON
function getPostData() {
    $json = file_get_contents('php://input');

    $data = json_decode($json, true);
    if (empty($data)) { $data = $_POST; }
    return $data;
}

// Include session management functions
require_once __DIR__ . '/session_helper.php';

?>
