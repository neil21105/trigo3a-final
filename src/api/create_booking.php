<?php
// Create a new booking request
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

// Required fields
$passenger_id = isset($input['passenger_id']) ? intval($input['passenger_id']) : 0;
$pickup_location = isset($input['pickup_location']) ? trim($input['pickup_location']) : '';
$dropoff_location = isset($input['dropoff_location']) ? trim($input['dropoff_location']) : '';
$pickup_latitude = isset($input['pickup_latitude']) ? floatval($input['pickup_latitude']) : 0;
$pickup_longitude = isset($input['pickup_longitude']) ? floatval($input['pickup_longitude']) : 0;
$dropoff_latitude = isset($input['dropoff_latitude']) ? floatval($input['dropoff_latitude']) : 0;
$dropoff_longitude = isset($input['dropoff_longitude']) ? floatval($input['dropoff_longitude']) : 0;

// Validate required fields
if (!$passenger_id || !$pickup_location || !$dropoff_location || !$pickup_latitude || !$pickup_longitude || !$dropoff_latitude || !$dropoff_longitude) {
    http_response_code(400);
    echo json_encode(["message" => "Missing required fields"]);
    exit;
}

// Create booking
try {
    $query = "INSERT INTO bookings (passenger_id, pickup_location, dropoff_location, pickup_latitude, pickup_longitude, dropoff_latitude, dropoff_longitude, status) 
              VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$passenger_id, $pickup_location, $dropoff_location, $pickup_latitude, $pickup_longitude, $dropoff_latitude, $dropoff_longitude]);
    
    $booking_id = $db->lastInsertId();
    
    // Fetch the created booking
    $fetchQuery = "SELECT id, passenger_id, pickup_location, dropoff_location, pickup_latitude, pickup_longitude, dropoff_latitude, dropoff_longitude, fare, status, created_at, completed_at 
                   FROM bookings WHERE id = ?";
    $fetchStmt = $db->prepare($fetchQuery);
    $fetchStmt->execute([$booking_id]);
    $booking = $fetchStmt->fetch(PDO::FETCH_ASSOC);
    
    http_response_code(201);
    echo json_encode([
        "message" => "Booking created successfully",
        "booking" => $booking
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Error creating booking: " . $e->getMessage()]);
}
?>