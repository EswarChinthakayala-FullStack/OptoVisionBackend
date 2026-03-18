<?php
$log = "";
function l($m) { global $log; $log .= $m . "\n"; echo $m . "\n"; }

$conn = new mysqli('localhost', 'root', '', 'optovision');
if ($conn->connect_error) die("Conn Fail: " . $conn->connect_error);
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
l("Truncating tables...");
$conn->query("TRUNCATE TABLE test_results");
$conn->query("TRUNCATE TABLE test_sessions");
$conn->query("TRUNCATE TABLE exercise_logs");
$conn->query("TRUNCATE TABLE game_logs");
$conn->query("TRUNCATE TABLE reports");
$conn->query("TRUNCATE TABLE profiles");
$conn->query("TRUNCATE TABLE users");

$json = file_get_contents(__DIR__ . '/profiles_backup.json');
$profiles = json_decode($json, true);

$users = [];
foreach ($profiles as $p) {
    $uid = intval($p['user_id']);
    if (!isset($users[$uid])) {
        $users[$uid] = [
            'id' => $uid,
            'name' => $p['name'],
            'email' => $p['email'] ?? ($uid . "@example.com")
        ];
    }
}

// Ensure avinashdakkili8@gmail.com exists and has correct name
$foundAvinash = false;
foreach ($users as &$u) {
    if ($u['email'] === 'avinashdakkili8@gmail.com') {
        $u['name'] = 'dakkili Avinash';
        $foundAvinash = true;
    }
}
unset($u); // CRITICAL: Unset reference to avoid side effects in next loop

if (!$foundAvinash) {
    l("Avinash not found in profiles, adding manually to ID 4");
    $users[4] = ['id' => 4, 'name' => 'dakkili Avinash', 'email' => 'avinashdakkili8@gmail.com'];
}

$passHash = password_hash('Test@1234', PASSWORD_DEFAULT);
l("Unique users to insert: " . count($users));
foreach ($users as $id => $u) {
    l("USER LOOP: ID " . $u['id'] . ", EMAIL " . $u['email']);
    try {
        $stmt = $conn->prepare("REPLACE INTO users (user_id, full_name, email, password_hash, is_verified) VALUES (?, ?, ?, ?, 1)");
        if (!$stmt) throw new Exception($conn->error);
        $stmt->bind_param("isss", $u['id'], $u['name'], $u['email'], $passHash);
        if (!$stmt->execute()) throw new Exception($stmt->error);
        $stmt->close();
        l("User " . $u['id'] . " inserted successfully.");
    } catch (Exception $e) {
        l("USER CATCH: " . $e->getMessage());
    }
}

foreach ($profiles as $p) {
    $name = $p['name'];
    // Fix: If this is the profile for avinashdakkili8@gmail.com, ensure it's named correctly
    if ($p['profile_id'] == 7 && $name === 'kiran') {
        $name = 'dakkili Avinash';
    }
    
    l("Inserting profile: " . $name . " (ID: " . $p['profile_id'] . ")");
    try {
        $stmt = $conn->prepare("INSERT INTO profiles (profile_id, user_id, name, age, gender, email, phone, relationship, prior_eye_condition, right_eye_power, left_eye_power, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) throw new Exception($conn->error);
        
        $pid = intval($p['profile_id']);
        $uid = intval($p['user_id']);
        $age = intval($p['age']);
        $gen = $p['gender'];
        $em = $p['email'] ?? null;
        $ph = $p['phone'] ?? null;
        $rel = $p['relationship'] ?? 'self';
        $cond = $p['prior_eye_condition'] ?? 'None';
        $rp = $p['right_eye_power'] ?? '6/6';
        $lp = $p['left_eye_power'] ?? '6/6';
        $ca = $p['created_at'];
        $stmt->bind_param("iissssssssss", $pid, $uid, $name, $age, $gen, $em, $ph, $rel, $cond, $rp, $lp, $ca);
        if (!$stmt->execute()) throw new Exception($stmt->error);
        $stmt->close();
    } catch (Exception $e) {
        l("PROFILE CATCH: " . $e->getMessage());
    }
}

$conn->query("SET FOREIGN_KEY_CHECKS = 1");
l("Restoration Complete!");
file_put_contents(__DIR__ . '/restore_log.txt', $log);
$conn->close();
?>
