<?php
require_once 'config.php';

/**
 * seed_vision_questions.php
 * RE-SEEDING with Clinical Data matching Android App logic.
 */

$conn = getConnection();
$conn->query("TRUNCATE TABLE vision_questions");

$questions = [
    // 1. Distance Vision (letters E, D, C, O, P, T, L)
    ['distance_vision', 'E', '', 'E', 'F', 'L', 'P', 'E', 1],
    ['distance_vision', 'D', '', 'D', 'O', 'C', 'E', 'D', 1],
    ['distance_vision', 'P', '', 'P', 'T', 'L', 'F', 'P', 2],
    ['distance_vision', 'O', '', 'O', 'C', 'D', 'P', 'O', 2],
    ['distance_vision', 'C', '', 'C', 'O', 'D', 'E', 'C', 3],
    ['distance_vision', 'L', '', 'L', 'F', 'P', 'T', 'L', 3],
    ['distance_vision', 'T', '', 'T', 'P', 'L', 'E', 'T', 4],
    ['distance_vision', 'F', '', 'F', 'E', 'P', 'L', 'F', 4],
    ['distance_vision', 'Z', '', 'Z', 'L', 'P', 'O', 'Z', 5],
    ['distance_vision', 'E', '', 'E', 'P', 'T', 'F', 'E', 5],

    // 2. Near Vision (Words in descending size)
    ['near_vision', 'HELLO', '', 'HELLO', 'WORLD', 'SIGHT', 'CLEAR', 'HELLO', 1],
    ['near_vision', 'VISION', '', 'VISION', 'FOCUS', 'SIGHT', 'CLEAR', 'VISION', 1],
    ['near_vision', 'EYECARE', '', 'EYECARE', 'HEALTHY', 'OPTICAL', 'MEDICAL', 'EYECARE', 2],
    ['near_vision', 'FOCUS', '', 'FOCUS', 'CLEAR', 'SIGHT', 'VISION', 'FOCUS', 2],
    ['near_vision', 'READING', '', 'READING', 'WRITING', 'LOOKING', 'SEEING', 'READING', 3],
    ['near_vision', 'SIGHT', '', 'SIGHT', 'VISION', 'FOCUS', 'CLEAR', 'SIGHT', 3],
    ['near_vision', 'CLEAR', '', 'CLEAR', 'CLEAN', 'BRIGHT', 'SHARP', 'CLEAR', 4],
    ['near_vision', 'HEALTH', '', 'HEALTH', 'WEALTH', 'BREATH', 'LENGTH', 'HEALTH', 4],
    ['near_vision', 'OPTIC', '', 'OPTIC', 'TOPIC', 'LOGIC', 'BASIC', 'OPTIC', 5],
    ['near_vision', 'POWER', '', 'POWER', 'TOWER', 'LOWER', 'FLOWER', 'POWER', 5],

    // 3. Color Vision (Ishihara Plates)
    ['color_vision', '12', 'ishihara_12', '12', '15', '17', '74', '12', 1],
    ['color_vision', '8', 'ishihara_8', '8', '3', '5', '6', '8', 1],
    ['color_vision', '5', 'ishihara_5', '5', '2', '3', '8', '5', 2],
    ['color_vision', '74', 'ishihara_74', '74', '21', '71', '17', '74', 2],
    ['color_vision', '3', 'ishihara_3', '3', '5', '8', '2', '3', 3],
    ['color_vision', '6', 'ishihara_6', '6', '5', '8', '9', '6', 3],
    ['color_vision', '45', 'ishihara_45', '45', '42', '15', '25', '45', 4],
    ['color_vision', '29', 'ishihara_29', '29', '20', '70', '19', '29', 4],
    ['color_vision', '97', 'ishihara_97', '97', '91', '17', '47', '97', 5],
    ['color_vision', '16', 'ishihara_16', '16', '10', '15', '18', '16', 5],

    // 4. Astigmatism (Clock Times matching Android script)
    ['astigmatism', '12:00', '', '12:00', '3:00', '6:00', '9:00', '12:00', 1],
    ['astigmatism', '3:15', '', '3:15', '6:30', '12:15', '9:45', '3:15', 1],
    ['astigmatism', '6:30', '', '6:30', '3:30', '12:30', '9:30', '6:30', 2],
    ['astigmatism', '9:45', '', '9:45', '12:45', '3:45', '6:45', '9:45', 2],
    ['astigmatism', '10:00', '', '10:00', '11:00', '1:00', '2:00', '10:00', 3],
    ['astigmatism', '2:30', '', '2:30', '1:30', '3:30', '4:30', '2:30', 3],
    ['astigmatism', '5:15', '', '5:15', '4:15', '6:15', '7:15', '5:15', 4],
    ['astigmatism', '8:45', '', '8:45', '7:45', '9:45', '10:45', '8:45', 4],
    ['astigmatism', '11:30', '', '11:30', '10:30', '12:30', '1:30', '11:30', 5],
    ['astigmatism', '1:45', '', '1:45', '2:45', '12:45', '3:45', '1:45', 5],

    // 5. Contrast Sensitivity (Striped patterns matching Android app expectations)
    ['contrast_sensitivity', 'Identify direction', '', 'Vertical', 'Horizontal', '', '', 'Vertical', 1],
    ['contrast_sensitivity', 'Identify direction', '', 'Vertical', 'Horizontal', '', '', 'Horizontal', 1],
    ['contrast_sensitivity', 'Identify direction', '', 'Vertical', 'Horizontal', '', '', 'Vertical', 2],
    ['contrast_sensitivity', 'Identify direction', '', 'Vertical', 'Horizontal', '', '', 'Horizontal', 2],
    ['contrast_sensitivity', 'Identify direction', '', 'Vertical', 'Horizontal', '', '', 'Vertical', 3],
    ['contrast_sensitivity', 'Identify direction', '', 'Vertical', 'Horizontal', '', '', 'Horizontal', 3],
    ['contrast_sensitivity', 'Identify direction', '', 'Vertical', 'Horizontal', '', '', 'Vertical', 4],
    ['contrast_sensitivity', 'Identify direction', '', 'Vertical', 'Horizontal', '', '', 'Horizontal', 4],
    ['contrast_sensitivity', 'Identify direction', '', 'Vertical', 'Horizontal', '', '', 'Vertical', 5],
    ['contrast_sensitivity', 'Identify direction', '', 'Vertical', 'Horizontal', '', '', 'Horizontal', 5],

    // 6. Visual Field (Did you see the dot?)
    ['visual_field', 'Saw it?', '', 'Yes', 'No', '', '', 'Yes', 1],
    ['visual_field', 'Saw it?', '', 'Yes', 'No', '', '', 'Yes', 1],
    ['visual_field', 'Saw it?', '', 'Yes', 'No', '', '', 'Yes', 2],
    ['visual_field', 'Saw it?', '', 'Yes', 'No', '', '', 'Yes', 2],
    ['visual_field', 'Saw it?', '', 'Yes', 'No', '', '', 'Yes', 3],
    ['visual_field', 'Saw it?', '', 'Yes', 'No', '', '', 'Yes', 3],
    ['visual_field', 'Saw it?', '', 'Yes', 'No', '', '', 'Yes', 4],
    ['visual_field', 'Saw it?', '', 'Yes', 'No', '', '', 'Yes', 4],
    ['visual_field', 'Saw it?', '', 'Yes', 'No', '', '', 'Yes', 5],
    ['visual_field', 'Saw it?', '', 'Yes', 'No', '', '', 'Yes', 5]
];

$inserted = 0;
foreach ($questions as $q) {
    // Collect options and filter empty ones
    $opts = array_filter([$q[3], $q[4], $q[5], $q[6]]);
    while(count($opts) < 4) $opts[] = ''; // Fill up to 4 for safety
    
    // Shuffle options for randomness
    shuffle($opts);

    $stmt = $conn->prepare("INSERT INTO vision_questions (test_type, question_text, image_url, option_a, option_b, option_c, option_d, correct_answer, difficulty) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssi", $q[0], $q[1], $q[2], $opts[0], $opts[1], $opts[2], $opts[3], $q[7], $q[8]);
    if ($stmt->execute()) {
        $inserted++;
    }
}

$conn->close();
echo json_encode(["success" => true, "message" => "Clinical re-seeding complete. $inserted questions added."]);
?>
