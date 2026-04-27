<?php
// Get pending bookings near driver location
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
$latitude = isset($input['latitude']) ? floatval($input['latitude']) : 0;
$longitude = isset($input['longitude']) ? floatval($input['longitude']) : 0;
$radius_km = isset($input['radius_km']) ? floatval($input['radius_km']) : 10; // Default 10km radius

if (!$driver_id || !$latitude || !$longitude) {
    http_response_code(400);
    echo json_encode(["message" => "Missing required fields"]);
    exit;
}

try {
    // Get pending bookings within radius using Haversine formula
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
                created_at,
                (6371 * acos(cos(radians(:lat)) * cos(radians(pickup_latitude)) * cos(radians(pickup_longitude) - radians(:lng)) + sin(radians(:lat)) * sin(radians(pickup_latitude)))) AS distance_km
              FROM bookings 
              WHERE status = 'pending'
              HAVING distance_km <= :radius
              ORDER BY distance_km ASC
              LIMIT 50";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':lat' => $latitude,
        ':lng' => $longitude,
        ':radius' => $radius_km
    ]);
    
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    http_response_code(200);
    echo json_encode([
        "message" => "Pending bookings retrieved",
        "count" => count($bookings),
        "bookings" => $bookings
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Error retrieving bookings: " . $e->getMessage()]);
}
?>
