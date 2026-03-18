<?php
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli("127.0.0.1", "root", "", "optovision");
if ($conn->connect_error) {
    echo "Connection Failed: " . $conn->connect_error;
} else {
    echo "Connection Success!";
    $conn->close();
}
?>
