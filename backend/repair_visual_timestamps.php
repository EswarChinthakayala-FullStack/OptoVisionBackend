<?php
require_once 'config.php';
$conn = getConnection();

echo "Repairing timestamps with VISUAL offsets (5 mins)...\n";

$result = $conn->query("SELECT created_at, COUNT(*) as c FROM reports GROUP BY created_at HAVING c > 1");
$fixedCount = 0;
while ($row = $result->fetch_assoc()) {
    $time = $row['created_at'];
    $subResult = $conn->query("SELECT report_id FROM reports WHERE created_at = '$time' ORDER BY report_id ASC");
    $offset = 0;
    while ($subRow = $subResult->fetch_assoc()) {
        $id = $subRow['report_id'];
        // Offset by 5 minutes for each duplicate to make them look different in "h:i A"
        $conn->query("UPDATE reports SET created_at = DATE_ADD('$time', INTERVAL " . ($offset * 5) . " MINUTE) WHERE report_id = $id");
        $offset++;
        $fixedCount++;
    }
}

echo "Done. Fixed $fixedCount timestamps.\n";
$conn->close();
?>
