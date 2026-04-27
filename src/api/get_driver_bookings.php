<?php
// Get driver's current/accepted bookings
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

// Get request body
$input = json_decode(file_get_contents("php://input"), true);
if (!$input) {
    $input = $_POST;
}

$driver_id = isset($input['driver_id']) ? intval($input['driver_id']) : 0;

if (!$driver_id) {
    http_response_code(400);
    echo json_encode(["message" => "Driver ID is required"]);
    exit;
}

try {
    // Get bookings for this driver that are accepted or in_transit
    $query = "SELECT 
                id,
                passenger_id,
                pickup_location,
                dropoff_location,
                pickup_latitude,
                pickup_longitude,
                dropoff_latitude,
                dropoff_longitude,
                status,
                fare,
                estimated_arrival_time,
                created_at
              FROM bookings 
              WHERE driver_id = ? AND status IN ('accepted', 'in_transit')
              ORDER BY created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$driver_id]);
    
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    http_response_code(200);
    echo json_encode([
        "message" => "Driver bookings retrieved",
        "count" => count($bookings),
        "bookings" => $bookings
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Error retrieving bookings: " . $e->getMessage()]);
}
?>
