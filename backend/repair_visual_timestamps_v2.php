<?php
require_once 'config.php';
$conn = getConnection();

echo "Repairing timestamps in the SAME MINUTE...\n";

// Group by minute
$result = $conn->query("SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') as min_key, COUNT(*) as c FROM reports GROUP BY min_key HAVING c > 1");
$fixedCount = 0;
while ($row = $result->fetch_assoc()) {
    $minKey = $row['min_key'];
    $subResult = $conn->query("SELECT report_id FROM reports WHERE created_at LIKE '$minKey%' ORDER BY report_id ASC");
    $offset = 0;
    while ($subRow = $subResult->fetch_assoc()) {
        $id = $subRow['report_id'];
        // Offset by 5 minutes for each duplicate
        $newTime = $minKey . ":00"; // Start at exactly the top of the minute
        $conn->query("UPDATE reports SET created_at = DATE_ADD('$newTime', INTERVAL " . ($offset * 5) . " MINUTE) WHERE report_id = $id");
        $offset++;
        $fixedCount++;
    }
}

echo "Done. Fixed $fixedCount timestamps.\n";
$conn->close();
?>
