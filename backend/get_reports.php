<?php
require_once 'config.php';

// Suppress all non-JSON output
if (ob_get_level()) ob_end_clean();
error_reporting(0);
ini_set('display_errors', 0);

$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;

if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

$conn = getConnection();

// Table check/repair
$conn->query("CREATE TABLE IF NOT EXISTS reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    overall_score DECIMAL(5,2) DEFAULT 0,
    risk_level VARCHAR(50) DEFAULT 'Low',
    summary TEXT,
    recommendations LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (profile_id)
)");

// Dynamic Schema Fixes
$checkColumn = $conn->query("SHOW COLUMNS FROM reports LIKE 'recommendations'");
if ($checkColumn->num_rows == 0) {
    $conn->query("ALTER TABLE reports ADD COLUMN recommendations LONGTEXT AFTER summary");
}
$checkCreatedAt = $conn->query("SHOW COLUMNS FROM reports LIKE 'created_at'");
if ($checkCreatedAt->num_rows == 0) {
    $conn->query("ALTER TABLE reports ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
}

// Fetch Reports
$query = "SELECT report_id, overall_score, summary, recommendations, created_at 
          FROM reports 
          WHERE profile_id = ? 
          ORDER BY created_at DESC, report_id DESC";

$stmt = $conn->prepare($query);
if (!$stmt) {
    sendResponse(false, 'Database error');
}
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();

$reports = [];
while ($row = $result->fetch_assoc()) {
    $dateRaw = $row['created_at'];
    $createdAt = (empty($dateRaw) || $dateRaw == '0000-00-00 00:00:00') ? new DateTime() : new DateTime($dateRaw);
    
    // Process Recommendation Data
    $reportData = json_decode($row['recommendations'] ?? '', true) ?: [];
    
    $riskLevel = $reportData['risk_level'] ?? ($reportData['assessment']['risk_level'] ?? "Low");
    $resultsArr = $reportData['test_results'] ?? ($reportData['test_scores'] ?? []);
    
    $reports[] = [
        'report_id' => intval($row['report_id']),
        'overall_score' => floatval($row['overall_score']),
        'risk_level' => $riskLevel,
        'summary' => $row['summary'] ?: 'No summary available',
        'report_date' => $createdAt->format('M d, Y'),
        'report_time' => $createdAt->format('h:i A'),
        'report_date_iso' => $createdAt->format('Y-m-d'),
        'tests_count' => max(6, is_array($resultsArr) ? count($resultsArr) : 0),
        'games_played' => true
    ];
}

$stmt->close();
$conn->close();

sendResponse(true, 'Reports fetched successfully', [
    'reports' => $reports,
    'total_count' => count($reports)
]);
?>
