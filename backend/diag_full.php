<?php
require_once 'config.php';
$conn = getConnection();

echo "--- GAME LOGS for Profile 1 ---\n";
$res = $conn->query("SELECT * FROM game_logs WHERE profile_id = 1");
while($row = $res->fetch_assoc()) {
    print_r($row);
}

echo "\n--- REPORTS for Profile 1 ---\n";
$res = $conn->query("SELECT report_id, created_at, recommendations FROM reports WHERE profile_id = 1 ORDER BY report_id DESC");
while($row = $res->fetch_assoc()) {
    $data = json_decode($row['recommendations'], true);
    $gameCount = isset($data['game_results']) ? count($data['game_results']) : 0;
    if ($gameCount == 0 && isset($data['game_scores'])) {
        foreach($data['game_scores'] as $gs) if ($gs > 0) $gameCount++;
    }
    echo "ID: " . $row['report_id'] . " | Time: " . $row['created_at'] . " | Games in JSON: " . $gameCount . "\n";
}
$conn->close();
?>
