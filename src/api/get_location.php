<?php
// Get latest location for a user
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { $input = $_POST; }

$user_id = isset($input['user_id']) ? intval($input['user_id']) : 0;
if ($user_id <= 0) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid user id."]);
    exit;
}

// Ensure locations table exists (if update_location hasn't run yet)
$db->exec("CREATE TABLE IF NOT EXISTS locations (
    user_id INT NOT NULL,
    role ENUM('driver','passenger','chairman') NOT NULL,
    lat DOUBLE NOT NULL,
    lng DOUBLE NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id)
) ENGINE=InnoDB");

$stmt = $db->prepare("SELECT user_id, role, lat, lng, updated_at FROM locations WHERE user_id = ?");
$stmt->execute([$user_id]);
$loc = $stmt->fetch(PDO::FETCH_ASSOC);

if ($loc) {
    echo json_encode(["location" => $loc]);
} else {
    http_response_code(404);
    echo json_encode(["message" => "Location not found."]);
}
