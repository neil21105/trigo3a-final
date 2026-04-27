<?php
// Create a ride request (passenger)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { $input = $_POST; }

$passenger_id = isset($input['passenger_id']) ? intval($input['passenger_id']) : 0;
$pickup_lat   = isset($input['pickup_lat']) ? floatval($input['pickup_lat']) : null;
$pickup_lng   = isset($input['pickup_lng']) ? floatval($input['pickup_lng']) : null;
$drop_lat     = isset($input['drop_lat']) ? floatval($input['drop_lat']) : null;
$drop_lng     = isset($input['drop_lng']) ? floatval($input['drop_lng']) : null;
$driver_id    = isset($input['driver_id']) ? intval($input['driver_id']) : null;
$pickup_location = isset($input['pickup_location']) ? $input['pickup_location'] : '';
$dropoff_location = isset($input['dropoff_location']) ? $input['dropoff_location'] : '';
$fare = isset($input['fare']) ? floatval($input['fare']) : null;
$eta = isset($input['eta']) ? intval($input['eta']) : null;

// Support alternative parameter names from frontend
if (!$passenger_id && isset($input['passengerId'])) {
    $passenger_id = intval($input['passengerId']);
}
if (!$pickup_lat && isset($input['pickup_lat'])) {
    $pickup_lat = floatval($input['pickup_lat']);
}
if (!$pickup_lng && isset($input['pickup_lng'])) {
    $pickup_lng = floatval($input['pickup_lng']);
}
if (!$drop_lat && isset($input['dropoff_lat'])) {
    $drop_lat = floatval($input['dropoff_lat']);
}
if (!$drop_lng && isset($input['dropoff_lng'])) {
    $drop_lng = floatval($input['dropoff_lng']);
}
if (!$driver_id && isset($input['driver_id'])) {
    $driver_id = intval($input['driver_id']);
}

if ($passenger_id <= 0 || $pickup_lat === null || $pickup_lng === null || $drop_lat === null || $drop_lng === null) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid booking payload."]);
    exit;
}

// Ensure rides table exists
$db->exec("CREATE TABLE IF NOT EXISTS rides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    passenger_id INT NOT NULL,
    driver_id INT NULL,
    pickup_lat DOUBLE NOT NULL,
    pickup_lng DOUBLE NOT NULL,
    drop_lat DOUBLE NOT NULL,
    drop_lng DOUBLE NOT NULL,
    pickup_location VARCHAR(255) NULL,
    dropoff_location VARCHAR(255) NULL,
    fare DECIMAL(10,2) NULL,
    eta INT NULL,
    status ENUM('pending','accepted','completed','cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Ensure driver notifications table exists
$db->exec("CREATE TABLE IF NOT EXISTS driver_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    driver_id INT NOT NULL,
    ride_id INT NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending','read','dismissed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (ride_id) REFERENCES rides(id) ON DELETE CASCADE
) ENGINE=InnoDB");

// If driver_id is provided, set status to 'accepted' and assign to driver
if ($driver_id) {
    $stmt = $db->prepare("INSERT INTO rides(passenger_id, driver_id, pickup_lat, pickup_lng, drop_lat, drop_lng, pickup_location, dropoff_location, fare, eta, status) VALUES(?,?,?,?,?,?,?,?,?,?,?)");
    $ok = $stmt->execute([$passenger_id, $driver_id, $pickup_lat, $pickup_lng, $drop_lat, $drop_lng, $pickup_location, $dropoff_location, $fare, $eta, 'accepted']);
} else {
    $stmt = $db->prepare("INSERT INTO rides(passenger_id, pickup_lat, pickup_lng, drop_lat, drop_lng, pickup_location, dropoff_location, fare, eta) VALUES(?,?,?,?,?,?,?,?,?)");
    $ok = $stmt->execute([$passenger_id, $pickup_lat, $pickup_lng, $drop_lat, $drop_lng, $pickup_location, $dropoff_location, $fare, $eta]);
}

if ($ok) {
    $ride_id = $db->lastInsertId();
    
    // Try to get place names for the response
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
    
    $pickup_location = getPlaceName($pickup_lat, $pickup_lng, $db);
    $dropoff_location = getPlaceName($drop_lat, $drop_lng, $db);
    
    // If booking is with a specific driver, send notification
    if ($driver_id) {
        // Try to send instant notification to driver (if WebSocket is available)
        // For now, we'll just add a notification to the database
        try {
            // Create a notification for the driver
            $notificationQuery = "INSERT INTO driver_notifications (driver_id, ride_id, message, status, created_at) 
                                 VALUES (?, ?, ?, 'pending', NOW())";
            $notificationStmt = $db->prepare($notificationQuery);
            $notificationStmt->execute([
                $driver_id, 
                $ride_id, 
                "New ride request from passenger. Pickup: {$pickup_location}, Dropoff: {$dropoff_location}, Fare: ₱" . number_format($fare, 2)
            ]);
        } catch (Exception $e) {
            // If notification fails, it's not critical
            error_log("Failed to create driver notification: " . $e->getMessage());
        }
    }
    
    echo json_encode([
        "message" => $driver_id ? "Ride booked successfully with Driver {$driver_id}!" : "Ride booked successfully.", 
        "ride_id" => $ride_id,
        "pickup_location" => $pickup_location,
        "dropoff_location" => $dropoff_location
    ]);
} else {
    http_response_code(500);
    echo json_encode(["message" => "Failed to book ride."]);
}
