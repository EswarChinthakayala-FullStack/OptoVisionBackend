<?php
require_once 'config.php';
$conn = getConnection();
$result = $conn->query("SELECT report_id, profile_id, overall_score, created_at, recommendations FROM reports ORDER BY report_id DESC LIMIT 10");
echo "ID | Prof | Score | CreatedAt | Tests | Games\n";
echo "---|------|-------|-----------|-------|-------\n";
while($row = $result->fetch_assoc()) {
    $data = json_decode($row['recommendations'], true);
    $resultsArr = $data['test_results'] ?? ($data['test_scores'] ?? []);
    $testsCount = is_array($resultsArr) ? count($resultsArr) : 0;
    
    $gamesPlayed = "No";
    if (isset($data['games_played']) && $data['games_played']) $gamesPlayed = "Yes";
    elseif (isset($data['scores']['games_played']) && $data['scores']['games_played']) $gamesPlayed = "Yes";
    elseif (isset($data['game_results']) && count($data['game_results']) > 0) $gamesPlayed = "Yes";
    
    echo $row['report_id'] . " | " . $row['profile_id'] . " | " . $row['overall_score'] . " | " . $row['created_at'] . " | " . $testsCount . " | " . $gamesPlayed . "\n";
}
$conn->close();
?>
