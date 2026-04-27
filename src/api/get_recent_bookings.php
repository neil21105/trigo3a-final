<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Include database connection
include_once '../config/database.php';

try {
    $database = new Database();
    $pdo = $database->connect();
    
    // Get input data
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) { $input = $_POST; }
    
    $user_id = isset($input['user_id']) ? intval($input['user_id']) : 0;
    $role = isset($input['role']) ? trim($input['role']) : '';
    
    if (!$user_id || !$role) {
        http_response_code(400);
        echo json_encode(['error' => 'User ID and role required']);
        exit;
    }
    
    // Function to get place name from coordinates
    function getPlaceName($lat, $lng, $pdo) {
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
    
    if ($role === 'passenger') {
        // Fetch recent rides for this passenger
        $query = "SELECT 
                    id,
                    driver_id,
                    pickup_lat,
                    pickup_lng,
                    drop_lat,
                    drop_lng,
                    status,
                    created_at,
                    accepted_at,
                    completed_at
                  FROM rides 
                  WHERE passenger_id = ? 
                  ORDER BY created_at DESC 
                  LIMIT 10";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([$user_id]);
        $rides = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add place names to each ride
        foreach ($rides as &$ride) {
            $ride['pickup_location'] = getPlaceName($ride['pickup_lat'], $ride['pickup_lng'], $pdo);
            $ride['dropoff_location'] = getPlaceName($ride['drop_lat'], $ride['drop_lng'], $pdo);
            
            // Get driver name if driver is assigned
            if ($ride['driver_id']) {
                $driverQuery = "SELECT full_name FROM users WHERE id = ? LIMIT 1";
                $driverStmt = $pdo->prepare($driverQuery);
                $driverStmt->execute([$ride['driver_id']]);
                $driver = $driverStmt->fetch(PDO::FETCH_ASSOC);
                $ride['driver_name'] = $driver ? $driver['full_name'] : 'Driver #' . $ride['driver_id'];
            } else {
                $ride['driver_name'] = 'Pending';
            }
        }
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'bookings' => $rides
        ]);
    } else if ($role === 'driver') {
        // Fetch recent rides for this driver
        $query = "SELECT 
                    id,
                    passenger_id,
                    pickup_lat,
                    pickup_lng,
                    drop_lat,
                    drop_lng,
                    status,
                    created_at,
                    accepted_at,
                    completed_at
                  FROM rides 
                  WHERE driver_id = ? 
                  ORDER BY created_at DESC 
                  LIMIT 10";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([$user_id]);
        $rides = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get passenger names and add place names
        foreach ($rides as &$ride) {
            if ($ride['passenger_id']) {
                $passengerQuery = "SELECT full_name FROM users WHERE id = ? LIMIT 1";
                $passengerStmt = $pdo->prepare($passengerQuery);
                $passengerStmt->execute([$ride['passenger_id']]);
                $passenger = $passengerStmt->fetch(PDO::FETCH_ASSOC);
                $ride['passenger_name'] = $passenger ? $passenger['full_name'] : 'Unknown Passenger';
            } else {
                $ride['passenger_name'] = 'Unknown Passenger';
            }
            
            // Add place names
            $ride['pickup_location'] = getPlaceName($ride['pickup_lat'], $ride['pickup_lng'], $pdo);
            $ride['dropoff_location'] = getPlaceName($ride['drop_lat'], $ride['drop_lng'], $pdo);
        }
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'bookings' => $rides
        ]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid role']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>