<?php
require_once 'config.php';
$conn = getConnection();

// Drop corrupted table
echo "Dropping corrupted reports table...<br>";
$conn->query("DROP TABLE IF EXISTS reports");

// Recreate table
echo "Recreating reports table...<br>";
$createTableQuery = "
CREATE TABLE IF NOT EXISTS reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    overall_score DECIMAL(5,2) DEFAULT 0,
    risk_level VARCHAR(50) DEFAULT 'Low',
    summary TEXT,
    recommendations LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (profile_id) REFERENCES profiles(profile_id) ON DELETE CASCADE
)";

if ($conn->query($createTableQuery)) {
    echo "Success! Database is now healthy.";
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>
