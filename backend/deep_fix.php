<?php
require_once 'config.php';
$conn = getConnection();

echo "Running deep repair...<br>";

// Try to drop the ghost table with a trick
$conn->query("SET FOREIGN_KEY_CHECKS = 0");

$tables = ['reports', 'reports_old', 'reports_backup'];
foreach ($tables as $table) {
    echo "Dropping $table... ";
    if ($conn->query("DROP TABLE IF EXISTS $table")) {
        echo "Success<br>";
    } else {
        echo "Failed: " . $conn->error . "<br>";
    }
}

// Recreate
echo "Recreating reports table... ";
$createTableQuery = "
CREATE TABLE reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    overall_score DECIMAL(5,2) DEFAULT 0,
    risk_level VARCHAR(50) DEFAULT 'Low',
    summary TEXT,
    recommendations LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($createTableQuery)) {
    echo "Success!<br>";
} else {
    echo "Error: " . $conn->error . "<br>";
}

$conn->query("SET FOREIGN_KEY_CHECKS = 1");
$conn->close();
?>
