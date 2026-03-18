<?php
require_once 'config.php';
$conn = getConnection();

echo "--- USERS ---\n";
$res = $conn->query("SELECT * FROM users");
while($u = $res->fetch_assoc()) {
    echo "User [ID: " . ($u['user_id'] ?? $u['id']) . "] Email: {$u['email']}\n";
}

echo "\n--- PROFILES ---\n";
$res = $conn->query("SELECT * FROM profiles");
while($p = $res->fetch_assoc()) {
    echo "Profile [ID: {$p['profile_id']}] Name: {$p['name']} | User ID: " . ($p['user_id'] ?? $p['id'] ?? 'N/A') . "\n";
}

echo "\n--- TEST SESSIONS COUNT PER PROFILE ---\n";
$res = $conn->query("SELECT profile_id, COUNT(*) as count FROM test_sessions GROUP BY profile_id");
while($s = $res->fetch_assoc()) {
    echo "Profile {$s['profile_id']}: {$s['count']} sessions\n";
}
?>
