<?php
require_once 'config.php';

/**
 * get_test_questions.php
 * Fetches matching the Android App expectation.
 * Returns 10 randomized questions from vision_questions table:
 * 5 for right_eye, 5 for left_eye.
 */

$data = getPostData();
$testType = isset($data['test_type']) ? $data['test_type'] : '';

if (empty($testType)) {
    sendResponse(false, 'Missing test_type parameter');
}

$conn = getConnection();

// Ensure the questions table exists (Silent check/create if missing for compatibility)
$checkTable = "CREATE TABLE IF NOT EXISTS vision_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    test_type VARCHAR(50),
    question_text TEXT,
    option_a VARCHAR(255),
    option_b VARCHAR(255),
    option_c VARCHAR(255),
    option_d VARCHAR(255),
    correct_answer VARCHAR(255),
    difficulty INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($checkTable);

// Fetch randomized questions
// We fetch 10 items to ensure variety across both eyes
$query = "SELECT * FROM vision_questions WHERE test_type = ? ORDER BY RAND() LIMIT 10";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $testType);
$stmt->execute();
$result = $stmt->get_result();

$allQuestions = [];
while ($row = $result->fetch_assoc()) {
    // Shuffle the options so correct answer isn't always option_a
    $options = [
        $row['option_a'],
        $row['option_b'],
        $row['option_c'],
        $row['option_d']
    ];
    shuffle($options);
    
    $row['option_a'] = $options[0];
    $row['option_b'] = $options[1];
    $row['option_c'] = $options[2];
    $row['option_d'] = $options[3];
    
    $allQuestions[] = $row;
}

$stmt->close();

// If table is empty, provide default fallback structure to prevent app crash
if (empty($allQuestions)) {
    for ($i = 0; $i < 10; $i++) {
        $letters = ['E', 'D', 'C', 'L', 'P', 'O', 'T', 'F'];
        $correct = $letters[$i % count($letters)];
        $testSpecificData = [
            'option_a' => 'A', 'option_b' => 'B', 'option_c' => 'C', 'option_d' => 'D',
            'correct_answer' => $correct, 'question_text' => $correct
        ];

        if ($testType === 'contrast_sensitivity') {
            $correct = ($i % 2 === 0) ? 'Vertical' : 'Horizontal';
            $testSpecificData = [
                'option_a' => 'Vertical', 'option_b' => 'Horizontal', 'option_c' => '', 'option_d' => '',
                'correct_answer' => $correct, 'question_text' => 'Identify direction'
            ];
        } elseif ($testType === 'astigmatism') {
            $times = ['12:00', '3:00', '6:00', '9:00'];
            $correct = $times[$i % 4];
            $testSpecificData = [
                'option_a' => '12:00', 'option_b' => '3:00', 'option_c' => '6:00', 'option_d' => '9:00',
                'correct_answer' => $correct, 'question_text' => 'Identify time'
            ];
        }

        $allQuestions[] = array_merge([
            "id" => $i,
            "test_type" => $testType,
            "difficulty" => floor($i/2) + 1
        ], $testSpecificData);
    }
}

// Split 5 for right, 5 for left (as expected by Android BaseQuestionActivity)
$rightEye = array_slice($allQuestions, 0, 5);
$leftEye = array_slice($allQuestions, 5, 5);

$conn->close();

sendResponse(true, 'Questions retrieved successfully', [
    'right_eye' => $rightEye,
    'left_eye' => $leftEye
]);
?>
