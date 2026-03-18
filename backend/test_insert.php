<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
$c = new mysqli('localhost', 'root', '', 'optovision');
if ($c->connect_error) die($c->connect_error);

$c->query("TRUNCATE TABLE users");
$stmt = $c->prepare("INSERT INTO users (user_id, full_name, email, password_hash) VALUES (?, ?, ?, 'hash')");

$vals = [
    [1, 'One', 'one@test.com'],
    [2, 'Two', 'two@test.com'],
    [4, 'Four', 'four@test.com']
];

foreach ($vals as $v) {
    $stmt->bind_param("iss", $v[0], $v[1], $v[2]);
    if (!$stmt->execute()) {
        echo "FAIL ID $v[0]: " . $stmt->error . "\n";
    } else {
        echo "SUCCESS ID $v[0]\n";
    }
}
$c->close();
?>
