<?php
// Get detailed ride information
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
$driver_id = isset($input['driver_id']) ? intval($input['driver_id']) : 0;

if ($ride_id <= 0 || $driver_id <= 0) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid ride or driver ID."]);
    exit;
}

try {
    // Get ride details
    $query = "SELECT r.*, 
        p.full_name as passenger_name, 
        p.profile_picture as passenger_profile_picture,
        d.full_name as driver_name,
        d.profile_picture as driver_profile_picture
        FROM rides r
        LEFT JOIN users p ON r.passenger_id = p.id
        LEFT JOIN users d ON r.driver_id = d.id
        WHERE r.id = ? LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$ride_id]);
    $ride = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$ride) {
        http_response_code(404);
        echo json_encode(["message" => "Ride not found."]);
        exit;
    }
    
    // Check if driver is authorized to view this ride
    if ($ride['driver_id'] != $driver_id && $ride['status'] == 'pending') {
        // For pending rides, any driver can view details
    } else if ($ride['driver_id'] != $driver_id) {
        http_response_code(403);
        echo json_encode(["message" => "You are not authorized to view this ride."]);
        exit;
    }
    
    // Format passenger profile picture URL
    $passenger_profile_picture_url = null;
    if (!empty($ride['passenger_profile_picture'])) {
        $passenger_profile_picture_url = '../..' . $ride['passenger_profile_picture'];
    }
    
    // Format driver profile picture URL
    $driver_profile_picture_url = null;
    if (!empty($ride['driver_profile_picture'])) {
        $driver_profile_picture_url = '../..' . $ride['driver_profile_picture'];
    }
    
    // Get place names
    $pickup_location = getPlaceName($ride['pickup_lat'], $ride['pickup_lng'], $db);
    $dropoff_location = getPlaceName($ride['drop_lat'], $ride['drop_lng'], $db);
    
    // Calculate estimated distance and fare
    $R = 6371; // Earth radius in km
    $dLat = ($ride['drop_lat'] - $ride['pickup_lat']) * M_PI / 180;
    $dLon = ($ride['drop_lng'] - $ride['pickup_lng']) * M_PI / 180;
    $a = 
      sin($dLat/2) * sin($dLat/2) +
      cos($ride['pickup_lat'] * M_PI / 180) * cos($ride['drop_lat'] * M_PI / 180) * 
      sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $R * $c; // Distance in km
    
    $estimated_distance = round($distance, 1);
    
    // Calculate fare (base fare + distance fare)
    $baseFare = 15; // Starting fare
    $farePerKm = 10; // Fare per km
    $totalFare = $baseFare + ($distance * $farePerKm);
    
    $estimated_fare = round($totalFare, 2);
    
    // Format times
    $created_at_formatted = date('M j, Y g:i A', strtotime($ride['created_at']));
    $accepted_at_formatted = $ride['accepted_at'] ? date('M j, Y g:i A', strtotime($ride['accepted_at'])) : null;
    $completed_at_formatted = $ride['completed_at'] ? date('M j, Y g:i A', strtotime($ride['completed_at'])) : null;
    
    echo json_encode([
        "success" => true,
        "ride" => [
            "id" => $ride['id'],
            "passenger_id" => $ride['passenger_id'],
            "passenger_name" => $ride['passenger_name'] ?: 'Passenger #' . $ride['passenger_id'],
            "passenger_profile_picture" => $passenger_profile_picture_url,
            "driver_id" => $ride['driver_id'],
            "driver_name" => $ride['driver_name'] ?: 'Driver #' . $ride['driver_id'],
            "driver_profile_picture" => $driver_profile_picture_url,
            "pickup_lat" => $ride['pickup_lat'],
            "pickup_lng" => $ride['pickup_lng'],
            "drop_lat" => $ride['drop_lat'],
            "drop_lng" => $ride['drop_lng'],
            "pickup_location" => $pickup_location,
            "dropoff_location" => $dropoff_location,
            "status" => $ride['status'],
            "estimated_distance" => $estimated_distance,
            "estimated_fare" => $estimated_fare,
            "created_at" => $ride['created_at'],
            "created_at_formatted" => $created_at_formatted,
            "accepted_at" => $ride['accepted_at'],
            "accepted_at_formatted" => $accepted_at_formatted,
            "completed_at" => $ride['completed_at'],
            "completed_at_formatted" => $completed_at_formatted
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Error fetching ride details: " . $e->getMessage()]);
}

// Function to get place name from coordinates
function getPlaceName($lat, $lng, $db) {
    // Try to get place name from Nominatim API
    $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$lat}&lon={$lng}&zoom=18&addressdetails=1&accept-language=en";
    
    $options = [
        'http' => [
            'method' => 'GET',
            'header' => 'User-Agent: TriGO-App/1.0'
        ]
    ];
    
    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);
    
    if ($response) {
        $data = json_decode($response, true);
        if (isset($data['address'])) {
            $addr = $data['address'];
            $parts = [];
            
            // Include establishment/business name if available
            if (!empty($data['name'])) {
                $parts[] = $data['name'];
            }
            
            // Collect all relevant address components
            if (!empty($addr['road'])) $parts[] = $addr['road'];
            if (!empty($addr['neighbourhood'])) $parts[] = $addr['neighbourhood'];
            if (!empty($addr['suburb'])) $parts[] = $addr['suburb'];
            if (!empty($addr['village'])) $parts[] = $addr['village'];
            if (!empty($addr['city'])) $parts[] = $addr['city'];
            if (!empty($addr['town'])) $parts[] = $addr['town'];
            
            // Remove duplicates and build place name
            $parts = array_unique($parts);
            $placeName = implode(', ', $parts);
            
            if (!empty($placeName)) {
                return $placeName;
            }
        }
    }
    
    // Fallback to coordinates if no place name found
    return "Lat: " . number_format($lat, 4) . ", Lng: " . number_format($lng, 4);
}
?>