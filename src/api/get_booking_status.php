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
    if (!$input) { 
        $input = $_POST; 
    }
    
    $booking_id = isset($input['booking_id']) ? intval($input['booking_id']) : 0;
    
    if (!$booking_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Booking ID required']);
        exit;
    }
    
    // Fetch booking status and driver information
    $query = "SELECT 
                r.id,
                r.driver_id,
                r.status,
                r.pickup_lat,
                r.pickup_lng,
                r.drop_lat,
                r.drop_lng,
                r.created_at,
                r.accepted_at,
                r.completed_at,
                u.full_name as driver_name
              FROM rides r
              LEFT JOIN users u ON r.driver_id = u.id
              WHERE r.id = ?";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        http_response_code(404);
        echo json_encode(['error' => 'Booking not found']);
        exit;
    }
    
    // Function to get place name from coordinates
    function getPlaceName($lat, $lng) {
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
    
    // Add place names
    $booking['pickup_location'] = getPlaceName($booking['pickup_lat'], $booking['pickup_lng']);
    $booking['dropoff_location'] = getPlaceName($booking['drop_lat'], $booking['drop_lng']);
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'booking' => $booking
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>