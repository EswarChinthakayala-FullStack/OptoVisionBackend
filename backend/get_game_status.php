<?php
require_once 'config.php';

// Get game completion status since the latest report
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;

if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

$conn = getConnection();

// Get the date of the latest generated report
$reportQuery = "SELECT MAX(created_at) as last_report_date FROM reports WHERE profile_id = ?";
$stmt = $conn->prepare($reportQuery);
$stmt->bind_param("i", $profileId);
$stmt->execute();
$reportResult = $stmt->get_result();
$lastReportDate = '1970-01-01 00:00:00';
if ($row = $reportResult->fetch_assoc()) {
    if ($row['last_report_date']) {
        $lastReportDate = $row['last_report_date'];
    }
}
$stmt->close();

// Get games played since the latest report
$query = "
    SELECT 
        game_id,
        MAX(score) as high_score,
        COUNT(*) as play_count
    FROM game_logs
    WHERE profile_id = ? AND played_at > ?
    GROUP BY game_id
";

$stmt = $conn->prepare($query);
$stmt->bind_param("is", $profileId, $lastReportDate);
$stmt->execute();
$result = $stmt->get_result();

$gameResults = [];
while ($row = $result->fetch_assoc()) {
    $gameResults[] = [
        'game_id' => intval($row['game_id']),
        'score' => intval($row['high_score']),
        'play_count' => intval($row['play_count'])
    ];
}

$stmt->close();
$conn->close();

sendResponse(true, 'Game status retrieved', [
    'results' => $gameResults,
    'profile_id' => $profileId,
    'since_date' => $lastReportDate
]);
?>
