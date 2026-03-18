<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

echo "Wiping database...<br>";
$conn->query("DROP DATABASE IF EXISTS optovision");
echo "Recreating database...<br>";
$conn->query("CREATE DATABASE optovision");
$conn->select_db("optovision");

echo "Recreating tables...<br>";
// Core users table
$conn->query("CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Profiles table
$conn->query("CREATE TABLE profiles (
    profile_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    age INT,
    gender VARCHAR(20),
    right_eye_power DECIMAL(5,2),
    left_eye_power DECIMAL(5,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Reports table
$conn->query("CREATE TABLE reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    overall_score DECIMAL(5,2) DEFAULT 0,
    risk_level VARCHAR(50) DEFAULT 'Low',
    summary TEXT,
    recommendations LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (profile_id) REFERENCES profiles(profile_id) ON DELETE CASCADE
)");

// Restore profiles
$backup = json_decode(file_get_contents('profiles_backup.json'), true);
if ($backup) {
    foreach ($backup as $p) {
        $stmt = $conn->prepare("INSERT INTO profiles (profile_id, name, age, gender, right_eye_power, left_eye_power, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssdds", $p['profile_id'], $p['name'], $p['age'], $p['gender'], $p['right_eye_power'], $p['left_eye_power'], $p['created_at']);
        $stmt->execute();
    }
    echo "Restored " . count($backup) . " profiles.<br>";
}

echo "Database wipe and restore complete!";
$conn->close();
?>
