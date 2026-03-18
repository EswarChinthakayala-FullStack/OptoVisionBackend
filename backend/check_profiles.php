<?php
require_once 'config.php';
$conn = getConnection();
$result = $conn->query("SELECT profile_id, name FROM profiles");
$profiles = [];
while($row = $result->fetch_assoc()) {
    $profiles[] = $row;
}
echo json_encode(['success' => true, 'profiles' => $profiles]);
$conn->close();
?>
