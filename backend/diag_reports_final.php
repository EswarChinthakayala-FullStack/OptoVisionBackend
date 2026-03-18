<?php
require_once 'config.php';
$conn = getConnection();
$res = $conn->query("SELECT report_id, profile_id, overall_score, created_at, recommendations FROM reports ORDER BY report_id DESC LIMIT 10");
echo "ID | Prof | Time | Tests | GamesPlayed\n";
echo "---|------|------|-------|------------\n";
while($row = $res->fetch_assoc()) {
    $rec = json_decode($row['recommendations'], true);
    $testsCount = 0;
    if (isset($rec['test_results'])) $testsCount = count($rec['test_results']);
    elseif (isset($rec['test_scores'])) $testsCount = count($rec['test_scores']);
    
    $gp = (isset($rec['games_played']) && $rec['games_played']) ? 'YES' : 'NO';
    
    echo $row['report_id'] . " | " . $row['profile_id'] . " | " . $row['created_at'] . " | " . $testsCount . " | " . $gp . "\n";
}
$conn->close();
?>
