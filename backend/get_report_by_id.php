<?php
require_once 'config.php';

/**
 * Get Report by ID API
 * Fetches a specific report by its ID for viewing historical reports
 */

// Suppress HTML error output
error_reporting(0);
ini_set('display_errors', 0);

$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$reportId = isset($data['report_id']) ? intval($data['report_id']) : 0;
$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;

if ($reportId <= 0) {
    sendResponse(false, 'Invalid report ID');
}

$conn = getConnection();

// Auto-heal profiles table
$checkPower = $conn->query("SHOW COLUMNS FROM profiles LIKE 'right_eye_power'");
if ($checkPower->num_rows == 0) {
    $conn->query("ALTER TABLE profiles ADD COLUMN right_eye_power VARCHAR(20) DEFAULT '6/6', ADD COLUMN left_eye_power VARCHAR(20) DEFAULT '6/6'");
}

// Fetch the report
$query = "SELECT r.*, p.name as profile_name, p.date_of_birth, p.age, p.right_eye_power, p.left_eye_power,
                 u.full_name as user_name
          FROM reports r
          JOIN profiles p ON r.profile_id = p.profile_id
          JOIN users u ON p.user_id = u.user_id
          WHERE r.report_id = ?";

// Add profile check if provided
if ($profileId > 0) {
    $query .= " AND r.profile_id = ?";
}

$stmt = $conn->prepare($query);
if (!$stmt) {
    sendResponse(false, 'Database error: ' . $conn->error);
}

if ($profileId > 0) {
    $stmt->bind_param("ii", $reportId, $profileId);
} else {
    $stmt->bind_param("i", $reportId);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    sendResponse(false, 'Report not found');
}

$report = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Calculate age
$age = intval($report['age'] ?? 0);
$ageGroup = "21-40";
if (!empty($report['date_of_birth'])) {
    try {
        $dob = new DateTime($report['date_of_birth']);
        $now = new DateTime();
        $age = $now->diff($dob)->y;
        
        if ($age <= 10) $ageGroup = "0-10";
        else if ($age <= 20) $ageGroup = "11-20";
        else if ($age <= 40) $ageGroup = "21-40";
        else if ($age <= 60) $ageGroup = "40-60";
        else $ageGroup = "60+";
    } catch (Exception $e) {
        // Keep default
    }
} else if ($age > 0) {
    // Use age from profile
    if ($age <= 10) $ageGroup = "0-10";
    else if ($age <= 20) $ageGroup = "11-20";
    else if ($age <= 40) $ageGroup = "21-40";
    else if ($age <= 60) $ageGroup = "40-60";
    else $ageGroup = "60+";
}

$createdAt = new DateTime($report['created_at']);

// Parse JSON fields from recommendations column (where we store everything now)
$recommendationsData = json_decode($report['recommendations'], true);

// If decoding failed, it might be legacy text data. Handle gracefully.
if (json_last_error() !== JSON_ERROR_NONE) {
    $recommendationsData = [];
}

// Extract rich data or set defaults
$testScores = $recommendationsData['test_results'] ?? ($recommendationsData['test_scores'] ?? []);
$gameScores = $recommendationsData['game_results'] ?? ($recommendationsData['game_scores'] ?? []);
$nutritionRecommendations = $recommendationsData['nutrition_recommendations'] ?? [];
$eyeCareInstructions = $recommendationsData['eye_care_instructions'] ?? [];
$riskLevel = $recommendationsData['risk_level'] ?? ($report['risk_level'] ?? 'Unknown');
$rightEyeStatus = $recommendationsData['right_eye_status'] ?? ($report['right_eye_status'] ?? 'See Detailed Report');
$leftEyeStatus = $recommendationsData['left_eye_status'] ?? ($report['left_eye_status'] ?? 'See Detailed Report');
$suggestedAction = $recommendationsData['suggested_action'] ?? ($report['suggested_action'] ?? 'Review full report details below');
$requiredNutrients = $recommendationsData['required_nutrients'] ?? [];

// Use overall score from JSON FIRST
$finalOverallScore = floatval($recommendationsData['overall_score'] ?? $report['overall_score']);

// Build response
$response = [
    'report_id' => intval($report['report_id']),
    'profile' => [
        'name' => $report['profile_name'] ?? $report['user_name'],
        'age' => $age,
        'age_group' => $ageGroup,
        'prior_right_sight' => $report['right_eye_power'] ?? 'Unknown',
        'prior_left_sight' => $report['left_eye_power'] ?? 'Unknown',
        'right_baseline_percent' => floatval($recommendationsData['right_baseline_percent'] ?? 100),
        'left_baseline_percent' => floatval($recommendationsData['left_baseline_percent'] ?? 100)
    ],
    'test_results' => $testScores,
    'game_results' => $gameScores,
    'scores' => [
        'overall_score' => $finalOverallScore,
        'avg_right_test_score' => floatval($recommendationsData['avg_right_test_score'] ?? 0),
        'avg_left_test_score' => floatval($recommendationsData['avg_left_test_score'] ?? 0),
        'avg_game_score' => floatval($recommendationsData['avg_game_score'] ?? 0),
        'games_played' => $recommendationsData['games_played'] ?? (count($gameScores) > 0)
    ],
    'assessment' => [
        'risk_level' => $riskLevel,
        'vision_status' => $recommendationsData['vision_status'] ?? 'Checked',
        'risk_indicator' => $recommendationsData['risk_indicator'] ?? 'Info',
        'estimated_right_eye_status' => $rightEyeStatus,
        'estimated_left_eye_status' => $leftEyeStatus,
        'suggested_action' => $suggestedAction,
        'required_nutrients' => $requiredNutrients
    ],
    'nutrition_recommendations' => $nutritionRecommendations,
    'eye_care_instructions' => $eyeCareInstructions,
    'summary' => $report['summary'] ?? ($recommendationsData['summary'] ?? ''),
    'report_date' => $createdAt->format('M d, Y'),
    'report_time' => $createdAt->format('h:i A')
];

sendResponse(true, 'Report fetched successfully', $response);
?>
