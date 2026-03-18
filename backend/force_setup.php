<?php
$conn = new mysqli('localhost', 'root', '', 'optovision');
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$sql = file_get_contents('C:/Users/Admin/AndroidStudioProjects/OptoVision/backend/setup_full_database.sql');
if ($conn->multi_query($sql)) {
    do {
        if ($res = $conn->store_result()) $res->free();
    } while ($conn->next_result());
}
$conn->query("SET FOREIGN_KEY_CHECKS = 1");
echo "Schema Recreated Successfully!";
$conn->close();
?>
