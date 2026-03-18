<?php
require_once 'config.php';
$conn = getConnection();

$profilesToMock = [2, 4, 5, 7, 8];

foreach ($profilesToMock as $pid) {
    $res = $conn->query("SELECT * FROM test_sessions WHERE profile_id = $pid LIMIT 1");
    if ($res && $res->num_rows > 0) {
        continue; // Already has tests
    }
    
    // Create 6 test sessions for each profile
    $date = date('Y-m-d H:i:s', strtotime('-1 days'));
    
    for ($testId = 1; $testId <= 6; $testId++) {
        $stmt = $conn->prepare("INSERT INTO test_sessions (profile_id, test_id, session_date) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $pid, $testId, $date);
        $stmt->execute();
        $sessionId = $conn->insert_id;
        
        $score = rand(70, 100);
        $status = 'normal';
        
        // Right eye
        $stmt2 = $conn->prepare("INSERT INTO test_results (session_id, eye, score, status) VALUES (?, 'right', ?, ?)");
        $stmt2->bind_param("ids", $sessionId, $score, $status);
        $stmt2->execute();
        
        // Left eye
        $scoreLeft = rand(70, 100);
        $stmt3 = $conn->prepare("INSERT INTO test_results (session_id, eye, score, status) VALUES (?, 'left', ?, ?)");
        $stmt3->bind_param("ids", $sessionId, $scoreLeft, $status);
        $stmt3->execute();
    }
    
    // Simulate game played
    $gameScore = rand(20, 30);
    $stmt4 = $conn->prepare("INSERT INTO game_logs (profile_id, game_id, score, played_at) VALUES (?, 1, ?, ?)");
    $stmt4->bind_param("iis", $pid, $gameScore, $date);
    $stmt4->execute();
    
    // Generate Report
    $ch = curl_init("http://localhost:8080/optovision_API/generate_report.php");
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['profile_id' => $pid]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);
    
    echo "Mocked data and generated report for Profile $pid\n";
}
echo "Done.";
?>
