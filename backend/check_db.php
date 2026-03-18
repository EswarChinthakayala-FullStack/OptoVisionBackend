<?php
require_once 'config.php';
$conn = getConnection();
$result = $conn->query("DESCRIBE reports");
$columns = [];
while($row = $result->fetch_assoc()) {
    $columns[] = $row;
}
echo json_encode(['success' => true, 'columns' => $columns]);
$conn->close();
?>
