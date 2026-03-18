-- =============================================
-- OptoVision Full Database Setup
-- Run this to fix and complete the schema
-- =============================================

CREATE DATABASE IF NOT EXISTS optovision;
USE optovision;

-- =============================================
-- USERS TABLE
-- =============================================
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS exercise_logs;
DROP TABLE IF EXISTS game_logs;
DROP TABLE IF EXISTS test_results;
DROP TABLE IF EXISTS test_sessions;
DROP TABLE IF EXISTS profiles;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS vision_tests;
DROP TABLE IF EXISTS games;
DROP TABLE IF EXISTS eye_exercises;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_verified TINYINT(1) DEFAULT 0,
    otp_code VARCHAR(10) DEFAULT NULL,
    otp_expiry DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- PROFILES TABLE
-- =============================================
CREATE TABLE profiles (
    profile_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    age INT DEFAULT NULL,
    date_of_birth DATE DEFAULT NULL,
    gender VARCHAR(20) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    relationship VARCHAR(50) DEFAULT 'Self',
    prior_eye_condition VARCHAR(255) DEFAULT 'None',
    right_eye_power VARCHAR(20) DEFAULT '6/6',
    left_eye_power VARCHAR(20) DEFAULT '6/6',
    profile_picture_path VARCHAR(500) DEFAULT NULL,
    street_address TEXT DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    country VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- =============================================
-- VISION TESTS TABLE
-- =============================================
CREATE TABLE vision_tests (
    test_id INT AUTO_INCREMENT PRIMARY KEY,
    test_name VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50) DEFAULT NULL,
    max_score INT DEFAULT 100
);

INSERT INTO vision_tests (test_id, test_name, description, category) VALUES
(1, 'Distance Vision Test', 'Tests your ability to see clearly at a distance', 'distance_vision'),
(2, 'Near Vision Test', 'Tests your ability to read text up close', 'near_vision'),
(3, 'Color Vision Test', 'Tests your ability to distinguish colors', 'color_vision'),
(4, 'Astigmatism Test', 'Tests for astigmatism in both eyes', 'astigmatism'),
(5, 'Contrast Sensitivity Test', 'Tests ability to see contrast differences', 'contrast_sensitivity'),
(6, 'Visual Field Test', 'Tests peripheral vision field', 'visual_field');

-- =============================================
-- TEST SESSIONS TABLE
-- =============================================
CREATE TABLE test_sessions (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    test_id INT NOT NULL,
    session_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (profile_id) REFERENCES profiles(profile_id) ON DELETE CASCADE,
    FOREIGN KEY (test_id) REFERENCES vision_tests(test_id)
);

-- =============================================
-- TEST RESULTS TABLE
-- =============================================
CREATE TABLE test_results (
    result_id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    eye ENUM('right', 'left') NOT NULL,
    score DECIMAL(5,2) DEFAULT 0,
    status VARCHAR(50) DEFAULT 'normal',
    raw_data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES test_sessions(session_id) ON DELETE CASCADE
);

-- =============================================
-- GAMES TABLE
-- =============================================
CREATE TABLE games (
    game_id INT AUTO_INCREMENT PRIMARY KEY,
    game_name VARCHAR(100) NOT NULL,
    description TEXT,
    max_score INT DEFAULT 30
);

INSERT INTO games (game_id, game_name, description) VALUES
(1, 'Focus Tracking', 'Track moving objects to improve focus'),
(2, 'Color Match', 'Match colors to improve color discrimination'),
(3, 'Memory Vision', 'Memorize and recall visual patterns'),
(4, 'Eye Coordination', 'Improve eye-hand coordination');

-- =============================================
-- GAME LOGS TABLE
-- =============================================
CREATE TABLE game_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    game_id INT NOT NULL,
    score INT DEFAULT 0,
    duration_seconds INT DEFAULT 0,
    played_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (profile_id) REFERENCES profiles(profile_id) ON DELETE CASCADE,
    FOREIGN KEY (game_id) REFERENCES games(game_id)
);

-- =============================================
-- EYE EXERCISES TABLE
-- =============================================
CREATE TABLE eye_exercises (
    exercise_id INT AUTO_INCREMENT PRIMARY KEY,
    exercise_name VARCHAR(100) NOT NULL,
    description TEXT,
    duration_seconds INT DEFAULT 60
);

INSERT INTO eye_exercises (exercise_id, exercise_name, description) VALUES
(1, 'Palming', 'Cover eyes with palms to relax eye muscles'),
(2, 'Figure Eight', 'Trace a figure eight with your eyes'),
(3, 'Near-Far Focus', 'Alternate focus between near and far objects'),
(4, '20-20-20 Rule', 'Every 20 min, look at something 20 ft away for 20 sec'),
(5, 'Eye Rolling', 'Slowly roll eyes in circular motion'),
(6, 'Blinking', 'Conscious blinking exercise to reduce dryness');

-- =============================================
-- EXERCISE LOGS TABLE
-- =============================================
CREATE TABLE exercise_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    exercise_id INT NOT NULL,
    duration_seconds INT DEFAULT 0,
    performed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (profile_id) REFERENCES profiles(profile_id) ON DELETE CASCADE,
    FOREIGN KEY (exercise_id) REFERENCES eye_exercises(exercise_id)
);

-- =============================================
-- REPORTS TABLE
-- =============================================
CREATE TABLE reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    overall_score DECIMAL(5,2) DEFAULT 0,
    risk_level VARCHAR(50) DEFAULT 'Low',
    summary TEXT,
    recommendations LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (profile_id) REFERENCES profiles(profile_id) ON DELETE CASCADE
);

-- =============================================
-- REPORT TESTS LINK TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS report_tests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    test_id INT NOT NULL,
    interpretation TEXT,
    FOREIGN KEY (report_id) REFERENCES reports(report_id) ON DELETE CASCADE,
    FOREIGN KEY (test_id) REFERENCES vision_tests(test_id)
);

SELECT 'Database setup complete!' as Status;
SHOW TABLES;
