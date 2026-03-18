<?php
require_once 'config.php';
$conn = getConnection();
$result = $conn->query("SELECT * FROM profiles");
$data = [];
while($row = $result->fetch_assoc()) {
    $data[] = $row;
}
file_put_contents('profiles_backup.json', json_encode($data));
echo "Backup complete: " . count($data) . " profiles saved.";
$conn->close();
?>
