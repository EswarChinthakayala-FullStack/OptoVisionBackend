<?php
require_once 'config.php';
$conn = getConnection();
$res = $conn->query("SELECT * FROM games");
echo "--- GAMES TABLE ---\n";
while($row = $res->fetch_assoc()) {
    print_r($row);
}

$res = $conn->query("SELECT * FROM game_logs ORDER BY log_id DESC LIMIT 5");
echo "\n--- LATEST GAME LOGS ---\n";
while($row = $res->fetch_assoc()) {
    print_r($row);
}
$conn->close();
?>
