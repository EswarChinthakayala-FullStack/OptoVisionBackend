<?php
require_once 'config.php';
$conn = getConnection();
$accounts = [
    'siddarthreddy.5377@gmail.com',
    'avinashdakkili8@gmail.com'
];
$newPass = 'Welcome@375';
$hash = password_hash($newPass, PASSWORD_DEFAULT);

// Detect column names
$res = $conn->query("SHOW COLUMNS FROM users");
$cols = [];
while ($row = $res->fetch_assoc()) { $cols[] = $row['Field']; }
$passCol = in_array('password_hash', $cols) ? 'password_hash' : 'password';

foreach ($accounts as $email) {
    $stmt = $conn->prepare("UPDATE users SET $passCol = ? WHERE email = ?");
    $stmt->bind_param("ss", $hash, $email);
    if ($stmt->execute()) {
        echo "RESET_SUCCESS: $email\n";
    } else {
        echo "RESET_FAILED: $email ({$conn->error})\n";
    }
}
?>
