<?php
require_once 'config.php';

function forceGenerateReport($profileId) {
    // We'll simulate a POST request to generate_report.php
    $_POST['profile_id'] = $profileId;
    
    // Instead of including the file which might exit, 
    // we'll just use a curl-like call to itself or just the logic.
    // Simplifying: I'll just create a script that calls generate_report.php via HTTP
    $url = "http://localhost:8080/optovision_API/generate_report.php";
    $data = json_encode(['profile_id' => $profileId]);
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

$conn = getConnection();
$res = $conn->query("SELECT DISTINCT profile_id FROM test_sessions");
while($row = $res->fetch_assoc()) {
    $pid = $row['profile_id'];
    echo "Processing Profile $pid...\n";
    $reportResult = forceGenerateReport($pid);
    echo "Result for Profile $pid: " . $reportResult . "\n\n";
}
?>
