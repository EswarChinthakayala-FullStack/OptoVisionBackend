<?php
require_once 'config.php';
$conn = getConnection();
$res = $conn->query("SELECT * FROM test_sessions ORDER BY session_date DESC");
echo "Total Sessions: " . $res->num_rows . "\n";
while($row = $res->fetch_assoc()) {
    echo "Session ID: {$row['session_id']} | Profile ID: {$row['profile_id']} | Date: {$row['session_date']}\n";
}
?>
