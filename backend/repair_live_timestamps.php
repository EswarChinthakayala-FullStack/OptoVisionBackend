<?php
require_once 'config.php';
$conn = getConnection();

echo "Repairing timestamps in LIVE database...\n";

// 1. Fix any invalid dates
$conn->query("UPDATE reports SET created_at = NOW() WHERE created_at IS NULL OR created_at = '0000-00-00 00:00:00'");

// 2. Add sub-second or second offsets to duplicate timestamps to ensure stable sorting
$result = $conn->query("SELECT created_at, COUNT(*) as c FROM reports GROUP BY created_at HAVING c > 1");
$fixedCount = 0;
while ($row = $result->fetch_assoc()) {
    $time = $row['created_at'];
    $subResult = $conn->query("SELECT report_id FROM reports WHERE created_at = '$time' ORDER BY report_id ASC");
    $offset = 0;
    while ($subRow = $subResult->fetch_assoc()) {
        $id = $subRow['report_id'];
        $conn->query("UPDATE reports SET created_at = DATE_ADD('$time', INTERVAL $offset SECOND) WHERE report_id = $id");
        $offset++;
        $fixedCount++;
    }
}

echo "Done. Fixed $fixedCount timestamps.\n";
$conn->close();
?>
