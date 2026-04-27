<?php
// Passenger polls ride status
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { $input = $_POST; }

$ride_id = isset($input['ride_id']) ? intval($input['ride_id']) : 0;

if ($ride_id <= 0) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid ride id."]);
    exit;
}

$stmt = $db->prepare("SELECT id, passenger_id, driver_id, pickup_lat, pickup_lng, drop_lat, drop_lng, status FROM rides WHERE id = ?");
$stmt->execute([$ride_id]);
$ride = $stmt->fetch(PDO::FETCH_ASSOC);

if ($ride) {
    echo json_encode(["ride" => $ride]);
} else {
    http_response_code(404);
    echo json_encode(["message" => "Ride not found."]);
}
