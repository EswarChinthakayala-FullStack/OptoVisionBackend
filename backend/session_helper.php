<?php
// session_helper.php
// Manages the Diagnostic Session cycle (Start -> Tests -> Games -> Report -> Reset)

function getActiveDiagnosticSession($conn, $profileId) {
    // 1. Ensure the table exists (Automated Migration)
    $createTable = "CREATE TABLE IF NOT EXISTS diagnostic_sessions (
        session_id INT AUTO_INCREMENT PRIMARY KEY,
        profile_id INT NOT NULL,
        status ENUM('active', 'completed') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        completed_at TIMESTAMP NULL DEFAULT NULL,
        INDEX (profile_id),
        INDEX (status)
    )";
    $conn->query($createTable);

    // 2. Fetch the latest active session
    $stmt = $conn->prepare("SELECT session_id FROM diagnostic_sessions WHERE profile_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("i", $profileId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    if ($row) {
        return intval($row['session_id']);
    }
    
    // 3. Create new session if none exists
    $stmt = $conn->prepare("INSERT INTO diagnostic_sessions (profile_id, status) VALUES (?, 'active')");
    $stmt->bind_param("i", $profileId);
    $stmt->execute();
    $newId = $conn->insert_id;
    $stmt->close();
    
    return $newId;
}

function completeDiagnosticSession($conn, $profileId) {
    // Mark ALL active sessions for this profile as completed
    $stmt = $conn->prepare("UPDATE diagnostic_sessions SET status = 'completed', completed_at = CURRENT_TIMESTAMP WHERE profile_id = ? AND status = 'active'");
    $stmt->bind_param("i", $profileId);
    $stmt->execute();
    $stmt->close();
}

/**
 * Migration Helper: Links a test result or game log to a diagnostic session.
 * We'll add a diagnostic_session_id column to existing tables if missing.
 */
function ensureDiagnosticColumn($conn, $table) {
    $check = $conn->query("SHOW COLUMNS FROM $table LIKE 'diagnostic_session_id'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE $table ADD COLUMN diagnostic_session_id INT AFTER profile_id");
        $conn->query("CREATE INDEX idx_diag_session ON $table(diagnostic_session_id)");
    }
}
?>
