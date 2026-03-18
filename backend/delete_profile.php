<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include_once 'config.php';

$data = json_decode(file_get_contents("php://input"));

if(!isset($data->profile_id)){
    echo json_encode(["success" => false, "message" => "Profile ID is required."]);
    exit();
}

$profile_id = $data->profile_id;

$stmt = $conn->prepare("DELETE FROM profiles WHERE profile_id = ?");
$stmt->bind_param("i", $profile_id);

if($stmt->execute()){
    // Optionally delete related data from history, reports, etc.
    // Assuming ON DELETE CASCADE in the database, or we can leave it.
    echo json_encode(["success" => true, "message" => "Profile deleted successfully."]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to delete profile: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
