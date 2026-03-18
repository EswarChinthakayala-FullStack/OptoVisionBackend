<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$userId = isset($data['user_id']) ? intval($data['user_id']) : 0;

// Validate user_id
if ($userId <= 0) {
    sendResponse(false, 'Invalid user');
}

// Connect to database
$conn = getConnection();

// Detect profiles schema
$res_p = $conn->query("SHOW COLUMNS FROM profiles");
$cols_p = [];
while ($row_p = $res_p->fetch_assoc()) {
    $cols_p[] = $row_p['Field'];
}

$userIdCol = in_array('user_id', $cols_p) ? 'user_id' : '1'; // Fallback if user_id missing
$imgCol = in_array('profile_image', $cols_p) ? ', p.profile_image' : '';

// Detect if vision tables exist
$hasVision = false;
$tablesRes = $conn->query("SHOW TABLES LIKE 'test_results'");
if ($tablesRes->num_rows > 0) {
    $hasVision = true;
}

// Build dynamic query
$visionSubQuery = "";
if ($hasVision) {
    $visionSubQuery = ",
        (SELECT tr.score FROM test_results tr 
         JOIN test_sessions ts ON tr.session_id = ts.session_id 
         WHERE ts.profile_id = p.profile_id AND tr.eye = 'right'
         ORDER BY ts.session_date DESC LIMIT 1) as right_eye_score,
        (SELECT tr.score FROM test_results tr 
         JOIN test_sessions ts ON tr.session_id = ts.session_id 
         WHERE ts.profile_id = p.profile_id AND tr.eye = 'left'
         ORDER BY ts.session_date DESC LIMIT 1) as left_eye_score";
}

// Ensure age and gender exist before selecting
$ageCol = in_array('age', $cols_p) ? 'p.age' : 'NULL as age';
$genderCol = in_array('gender', $cols_p) ? 'p.gender' : 'NULL as gender';
$createdAtCol = in_array('created_at', $cols_p) ? 'p.created_at' : 'p.profile_id';

$sql = "SELECT p.profile_id, p.name, $ageCol, $genderCol $imgCol $visionSubQuery 
        FROM profiles p 
        WHERE $userIdCol = ? 
        ORDER BY $createdAtCol DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    sendResponse(false, 'Database query error: ' . $conn->error);
}

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$profiles = [];
while ($profile = $result->fetch_assoc()) {
    $rightEye = "N/A";
    $leftEye = "N/A";
    
    if (isset($profile['right_eye_score'])) {
        $rightEye = ($profile['right_eye_score'] !== null) ? round($profile['right_eye_score']) . "%" : "N/A";
        $leftEye = ($profile['left_eye_score'] !== null) ? round($profile['left_eye_score']) . "%" : "N/A";
    }
    
    $profiles[] = [
        'profile_id' => $profile['profile_id'],
        'name' => $profile['name'],
        'age' => $profile['age'],
        'gender' => $profile['gender'],
        'right_eye' => $rightEye,
        'left_eye' => $leftEye,
        'profile_image' => isset($profile['profile_image']) ? $profile['profile_image'] : null
    ];
}

$stmt->close();
$conn->close();

sendResponse(true, 'Profiles retrieved successfully', [
    'profiles' => $profiles
]);
?>
