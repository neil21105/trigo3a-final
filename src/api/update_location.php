<?php
// Update user location (driver or passenger)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) {
    $input = $_POST;
}

$user_id = isset($input['user_id']) ? intval($input['user_id']) : 0;
$role    = isset($input['role']) ? trim($input['role']) : '';
$lat     = isset($input['lat']) ? floatval($input['lat']) : null;
$lng     = isset($input['lng']) ? floatval($input['lng']) : null;

if ($user_id <= 0 || !$role || $lat === null || $lng === null) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid location payload."]);
    exit;
}

// Ensure locations table exists
$db->exec("CREATE TABLE IF NOT EXISTS locations (
    user_id INT NOT NULL,
    role ENUM('driver','passenger','chairman') NOT NULL,
    lat DOUBLE NOT NULL,
    lng DOUBLE NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id)
) ENGINE=InnoDB");

// Upsert location
$stmt = $db->prepare("INSERT INTO locations(user_id, role, lat, lng) VALUES(?, ?, ?, ?)
                      ON DUPLICATE KEY UPDATE role=VALUES(role), lat=VALUES(lat), lng=VALUES(lng), updated_at=CURRENT_TIMESTAMP");
$ok = $stmt->execute([$user_id, $role, $lat, $lng]);

if ($ok) {
    echo json_encode(["message" => "Location updated."]);
} else {
    http_response_code(500);
    echo json_encode(["message" => "Failed to update location."]);
}
