<?php
$conn = new mysqli('localhost', 'root', '', 'optovision');
if ($conn->connect_error) die("Conn fail: " . $conn->connect_error);
$res = $conn->query("SHOW TABLES");
echo "Tables:\n";
while($row = $res->fetch_row()) echo $row[0] . "\n";

$res = $conn->query("SELECT * FROM users");
echo "Users: " . $res->num_rows . "\n";
while($row = $res->fetch_assoc()) {
    echo "ID: " . ($row['user_id'] ?? $row['id']) . " | Email: " . $row['email'] . " | Name: " . ($row['full_name'] ?? 'N/A') . "\n";
}
?>
