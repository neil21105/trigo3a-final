<?php
// Get pending ride requests near a driver's location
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
$lat       = isset($input['lat']) ? floatval($input['lat']) : null;
$lng       = isset($input['lng']) ? floatval($input['lng']) : null;
$radius_km = isset($input['radius_km']) ? floatval($input['radius_km']) : 5.0; // default 5km

if ($driver_id <= 0 || $lat === null || $lng === null) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid driver location."]);
    exit;
}

// Ensure rides table exists (created in book_ride)
$db->exec("CREATE TABLE IF NOT EXISTS rides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    passenger_id INT NOT NULL,
    driver_id INT NULL,
    pickup_lat DOUBLE NOT NULL,
    pickup_lng DOUBLE NOT NULL,
    drop_lat DOUBLE NOT NULL,
    drop_lng DOUBLE NOT NULL,
    status ENUM('pending','accepted','completed','cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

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

// Haversine distance calculation in SQL
$query = "SELECT id, passenger_id, pickup_lat, pickup_lng, drop_lat, drop_lng, status, created_at,
    (6371 * acos(cos(radians(:lat)) * cos(radians(pickup_lat)) * cos(radians(pickup_lng) - radians(:lng)) + sin(radians(:lat)) * sin(radians(pickup_lat)))) AS distance_km
    FROM rides WHERE status='pending' HAVING distance_km <= :radius ORDER BY distance_km ASC LIMIT 20";

$stmt = $db->prepare($query);
$stmt->bindValue(':lat', $lat);
$stmt->bindValue(':lng', $lng);
$stmt->bindValue(':radius', $radius_km);
$stmt->execute();
$rides = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Enhance rides with passenger details and place names
foreach ($rides as &$ride) {
    // Get passenger information
    $passengerQuery = "SELECT full_name, profile_picture FROM users WHERE id = ? LIMIT 1";
    $passengerStmt = $db->prepare($passengerQuery);
    $passengerStmt->execute([$ride['passenger_id']]);
    $passenger = $passengerStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($passenger) {
        $ride['passenger_name'] = $passenger['full_name'] ?: 'Passenger #' . $ride['passenger_id'];
        $ride['passenger_profile_picture'] = $passenger['profile_picture'] ? '../..' . $passenger['profile_picture'] : null;
    } else {
        $ride['passenger_name'] = 'Passenger #' . $ride['passenger_id'];
        $ride['passenger_profile_picture'] = null;
    }
    
    // Get place names
    $ride['pickup_location'] = getPlaceName($ride['pickup_lat'], $ride['pickup_lng'], $db);
    $ride['dropoff_location'] = getPlaceName($ride['drop_lat'], $ride['drop_lng'], $db);
    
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
    
    $ride['estimated_distance'] = round($distance, 1);
    
    // Calculate fare (base fare + distance fare)
    $baseFare = 15; // Starting fare
    $farePerKm = 10; // Fare per km
    $totalFare = $baseFare + ($distance * $farePerKm);
    
    $ride['estimated_fare'] = round($totalFare, 2);
    
    // Add more detailed information
    $ride['request_time'] = date('g:i A', strtotime($ride['created_at'])); // Format time for display
    $ride['request_date'] = date('M j, Y', strtotime($ride['created_at'])); // Format date for display
}

echo json_encode(["rides" => $rides]);
?>