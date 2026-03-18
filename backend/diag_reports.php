<?php
require_once 'config.php';
$conn = getConnection();
$result = $conn->query("SELECT report_id, profile_id, overall_score, created_at FROM reports ORDER BY report_id DESC LIMIT 20");
echo "ReportID | ProfileID | Score | CreatedAt\n";
echo "---------|-----------|-------|-----------\n";
while($row = $result->fetch_assoc()) {
    echo $row['report_id'] . " | " . $row['profile_id'] . " | " . $row['overall_score'] . " | " . $row['created_at'] . "\n";
}
$conn->close();
?>
