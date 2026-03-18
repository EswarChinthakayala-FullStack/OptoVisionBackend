<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;

// Validate inputs
if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

// Connect to database
$conn = getConnection();

// Detect schemas
$res_p = $conn->query("SHOW COLUMNS FROM profiles");
$cols_p = [];
while ($row_p = $res_p->fetch_assoc()) { $cols_p[] = $row_p['Field']; }

$res_u = $conn->query("SHOW COLUMNS FROM users");
$cols_u = [];
while ($row_u = $res_u->fetch_assoc()) { $cols_u[] = $row_u['Field']; }

$userIdCol_p = in_array('user_id', $cols_p) ? 'p.user_id' : '1';
$userIdCol_u = in_array('user_id', $cols_u) ? 'u.user_id' : 'u.id';
$emailCol_u = in_array('email', $cols_u) ? 'u.email' : "''";
$phoneCol_u = in_array('phone', $cols_u) ? 'u.phone' : "''";
$nameCol_u = in_array('full_name', $cols_u) ? 'u.full_name' : $emailCol_u;

// Schema robustness - check if columns exist
$ageCol = in_array('age', $cols_p) ? 'p.age' : 'NULL as age';
$genderCol = in_array('gender', $cols_p) ? 'p.gender' : 'NULL as gender';
$dobCol = in_array('date_of_birth', $cols_p) ? 'p.date_of_birth' : 'NULL as date_of_birth';
$streetCol = in_array('street_address', $cols_p) ? 'p.street_address' : 'NULL as street_address';
$cityCol = in_array('city', $cols_p) ? 'p.city' : 'NULL as city';
$countryCol = in_array('country', $cols_p) ? 'p.country' : 'NULL as country';

// Get profile details
$sql = "SELECT p.*, $ageCol, $genderCol, $dobCol, $streetCol, $cityCol, $countryCol, 
               $emailCol_u as user_email, $phoneCol_u as user_phone, $nameCol_u as user_name
        FROM profiles p 
        LEFT JOIN users u ON $userIdCol_p = $userIdCol_u 
        WHERE p.profile_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $profile = $result->fetch_assoc();
    
    // Fallback for email/phone if missing in profile record
    if (!isset($profile['email']) || empty($profile['email'])) {
        $profile['email'] = isset($profile['user_email']) ? $profile['user_email'] : '';
    }
    if (!isset($profile['phone']) || empty($profile['phone'])) {
        $profile['phone'] = isset($profile['user_phone']) ? $profile['user_phone'] : '';
    }
    
    sendResponse(true, 'Profile retrieved successfully', $profile);
} else {
    sendResponse(false, 'Profile not found');
}

$stmt->close();
$conn->close();
?>
