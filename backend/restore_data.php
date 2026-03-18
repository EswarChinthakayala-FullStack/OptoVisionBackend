<?php
require_once 'config.php';
$conn = getConnection();

echo "Restoring data from backup...\n";

$json = file_get_contents('profiles_backup.json');
$profiles = json_decode($json, true);

// Extract unique users
$users = [];
foreach ($profiles as $p) {
    if (!isset($users[$p['user_id']])) {
        // We don't have passwords, so we'll set a default one
        $users[$p['user_id']] = [
            'id' => $p['user_id'],
            'name' => $p['name'],
            'email' => $p['email'] ?? ($p['user_id'] . "@example.com")
        ];
    }
}

// Insert users
$passHash = password_hash('Test@1234', PASSWORD_DEFAULT);
foreach ($users as $id => $u) {
    $stmt = $conn->prepare("INSERT INTO users (user_id, full_name, email, password_hash, is_verified) VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE full_name=VALUES(full_name)");
    $stmt->bind_param("isss", $id, $u['name'], $u['email'], $passHash);
    $stmt->execute();
    $stmt->close();
}
echo "Users restored.\n";

// Insert profiles
foreach ($profiles as $p) {
    $stmt = $conn->prepare("INSERT INTO profiles (profile_id, user_id, name, age, gender, email, phone, relationship, prior_eye_condition, right_eye_power, left_eye_power, street_address, city, country, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name)");
    
    $pid = $p['profile_id'];
    $uid = $p['user_id'];
    $name = $p['name'];
    $age = intval($p['age']);
    $gender = $p['gender'];
    $email = $p['email'] ?? null;
    $phone = $p['phone'] ?? null;
    $rel = $p['relationship'] ?? 'self';
    $cond = $p['prior_eye_condition'] ?? 'None';
    $rp = $p['right_eye_power'] ?? '6/6';
    $lp = $p['left_eye_power'] ?? '6/6';
    $addr = $p['street_address'] ?? null;
    $city = $p['city'] ?? null;
    $country = $p['country'] ?? null;
    $created = $p['created_at'];

    $stmt->bind_param("iisssssssssssss", $pid, $uid, $name, $age, $gender, $email, $phone, $rel, $cond, $rp, $lp, $addr, $city, $country, $created);
    $stmt->execute();
    $stmt->close();
}
echo "Profiles restored.\n";

$conn->close();
echo "Restoration Complete!";
?>
