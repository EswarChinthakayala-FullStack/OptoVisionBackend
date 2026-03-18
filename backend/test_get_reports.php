<?php
require_once 'config.php';
$conn = getConnection();
// Simulate a request for profile 1
$_POST['profile_id'] = 1;
ob_start();
include 'get_reports.php';
$output = ob_get_clean();
echo $output;
$conn->close();
?>
