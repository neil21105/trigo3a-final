<?php
// Driver accepts a ride
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { $input = $_POST; }

$driver_id = isset($input['driver_id']) ? intval($input['driver_id']) : 0;
$ride_id   = isset($input['ride_id']) ? intval($input['ride_id']) : 0;

if ($driver_id <= 0 || $ride_id <= 0) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid accept payload."]);
    exit;
}

// Accept the ride if still pending
$stmt = $db->prepare("UPDATE rides SET driver_id = ?, status = 'accepted' WHERE id = ? AND status = 'pending'");
$stmt->execute([$driver_id, $ride_id]);

if ($stmt->rowCount() > 0) {
    echo json_encode(["message" => "Ride accepted."]);
} else {
    http_response_code(409);
    echo json_encode(["message" => "Ride is no longer available."]);
}
