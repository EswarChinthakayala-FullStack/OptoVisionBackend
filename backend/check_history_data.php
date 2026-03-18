<?php
require_once 'config.php';
$conn = getConnection();

echo "--- REPORTS TABLE ---\n";
$res = $conn->query("SELECT * FROM reports ORDER BY created_at DESC LIMIT 5");
if ($res) {
    while($r = $res->fetch_assoc()) {
        echo "Report ID: {$r['report_id']} | Profile ID: {$r['profile_id']} | Date: {$r['created_at']} | Score: {$r['overall_score']}\n";
    }
} else {
    echo "Reports table error: " . $conn->error . "\n";
}

echo "\n--- TEST SESSIONS ---\n";
$res = $conn->query("SELECT * FROM test_sessions ORDER BY session_date DESC LIMIT 5");
if ($res) {
    while($s = $res->fetch_assoc()) {
        echo "Session ID: {$s['session_id']} | Profile ID: {$s['profile_id']} | Date: {$s['session_date']}\n";
    }
} else {
    echo "Test Sessions table error: " . $conn->error . "\n";
}

echo "\n--- TEST RESULTS ---\n";
$res = $conn->query("SELECT * FROM test_results ORDER BY result_id DESC LIMIT 5");
if ($res) {
    while($tr = $res->fetch_assoc()) {
        echo "Result ID: {$tr['result_id']} | Session ID: {$tr['session_id']} | Eye: {$tr['eye']} | Score: {$tr['score']}\n";
    }
} else {
    echo "Test Results table error: " . $conn->error . "\n";
}
?>
