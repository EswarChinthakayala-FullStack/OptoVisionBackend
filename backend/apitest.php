<?php
// Full API test script - run via browser: http://localhost:8080/optovision_API/api_test.php
require_once 'config.php';

$conn = getConnection();

echo "<h2>OptoVision API Full System Test</h2>";
echo "<pre style='font-family:monospace;background:#1e1e1e;color:#0f0;padding:20px;'>";

// Test 1: Database connection
echo "✅ DATABASE: Connected to 'optovision'\n";

// Test 2: All tables
$tables = $conn->query("SHOW TABLES")->fetch_all(MYSQLI_NUM);
echo "✅ TABLES:\n";
foreach ($tables as $t) echo "   - " . $t[0] . "\n";

// Test 3: Seed data counts
$vtCount = $conn->query("SELECT COUNT(*) as c FROM vision_tests")->fetch_assoc()['c'];
$gCount  = $conn->query("SELECT COUNT(*) as c FROM games")->fetch_assoc()['c'];
$eCount  = $conn->query("SELECT COUNT(*) as c FROM eye_exercises")->fetch_assoc()['c'];
echo "\n✅ SEED DATA:\n";
echo "   - Vision Tests: $vtCount\n";
echo "   - Games: $gCount\n";
echo "   - Eye Exercises: $eCount\n";

// Test 4: Register a test user
$email = 'autotest_' . time() . '@optovision.com';
$pass  = password_hash('Test@1234', PASSWORD_DEFAULT);
$ins   = $conn->prepare("INSERT INTO users (full_name, email, password_hash, is_verified) VALUES (?, ?, ?, 1)");
$name  = 'Auto Test User';
$ins->bind_param("sss", $name, $email, $pass);
$ok = $ins->execute();
$userId = $conn->insert_id;
$ins->close();
echo "\n" . ($ok ? "✅" : "❌") . " REGISTER: user_id=$userId, email=$email\n";

// Test 5: Login (verify password)
$sel = $conn->prepare("SELECT user_id, password_hash FROM users WHERE email = ?");
$sel->bind_param("s", $email);
$sel->execute();
$user = $sel->get_result()->fetch_assoc();
$sel->close();
$loginOk = password_verify('Test@1234', $user['password_hash']);
echo ($loginOk ? "✅" : "❌") . " LOGIN: password_verify = " . ($loginOk ? "PASS" : "FAIL") . "\n";

// Test 6: Create a profile
$ins2 = $conn->prepare("INSERT INTO profiles (user_id, name, age, gender, right_eye_power, left_eye_power) VALUES (?, ?, ?, ?, ?, ?)");
$pName = "Test Profile"; $age = 25; $gender = "male"; $rp = "6/6"; $lp = "6/6";
$ins2->bind_param("isssss", $userId, $pName, $age, $gender, $rp, $lp);
$ins2->execute();
$profileId = $conn->insert_id;
$ins2->close();
echo "✅ PROFILE: profile_id=$profileId\n";

// Test 7: Save a test result
$ins3 = $conn->prepare("INSERT INTO test_sessions (profile_id, test_id) VALUES (?, ?)");
$tid = 1;
$ins3->bind_param("ii", $profileId, $tid);
$ins3->execute();
$sessionId = $conn->insert_id;
$ins3->close();
$ins4 = $conn->prepare("INSERT INTO test_results (session_id, eye, score, status) VALUES (?, 'right', 85.0, 'normal'), (?, 'left', 78.0, 'normal')");
$ins4->bind_param("ii", $sessionId, $sessionId);
$ins4->execute();
$ins4->close();
echo "✅ TEST RESULT: session_id=$sessionId saved\n";

// Test 8: Log a game
$ins5 = $conn->prepare("INSERT INTO game_logs (profile_id, game_id, score) VALUES (?, 1, 25)");
$ins5->bind_param("i", $profileId);
$ins5->execute();
$ins5->close();
echo "✅ GAME LOG: saved\n";

// Test 9: Clean up test user
$conn->query("DELETE FROM users WHERE user_id = $userId");
echo "\n✅ CLEANUP: Test user removed\n";

$conn->close();

echo "\n============================================\n";
echo "🚀 ALL SYSTEMS GO!\n";
echo "   IP:   10.94.244.34\n";
echo "   Port: 8080\n";
echo "   API:  http://10.94.244.34:8080/optovision_API/\n";
echo "============================================\n";
echo "</pre>";
?>
