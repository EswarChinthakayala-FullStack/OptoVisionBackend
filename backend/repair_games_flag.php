<?php
require_once 'config.php';
$conn = getConnection();

echo "Repairing games_played flag for existing reports...\n";

$result = $conn->query("SELECT report_id, profile_id, recommendations FROM reports");
$fixedCount = 0;
while ($row = $result->fetch_assoc()) {
    $reportId = $row['report_id'];
    $profileId = $row['profile_id'];
    $data = json_decode($row['recommendations'], true);
    
    // Check if games actually exist for this profile
    $gameLogs = $conn->query("SELECT log_id FROM game_logs WHERE profile_id = $profileId LIMIT 1");
    $hasGames = ($gameLogs->num_rows > 0);
    
    if ($hasGames && (!$data['games_played'])) {
        $data['games_played'] = true;
        $updatedJson = $conn->real_escape_string(json_encode($data));
        $conn->query("UPDATE reports SET recommendations = '$updatedJson' WHERE report_id = $reportId");
        $fixedCount++;
    }
}

echo "Done. Fixed $fixedCount reports.\n";
$conn->close();
?>
