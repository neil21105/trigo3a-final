<?php
// Server-side geocoding API to get address from coordinates
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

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
    return null;
}

// Handle the request
$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { $input = $_POST; }

$lat = isset($input['lat']) ? floatval($input['lat']) : null;
$lng = isset($input['lng']) ? floatval($input['lng']) : null;

if ($lat === null || $lng === null) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid coordinates."]);
    exit;
}

$address = getPlaceName($lat, $lng);

if ($address) {
    echo json_encode(["success" => true, "address" => $address]);
} else {
    echo json_encode(["success" => false, "message" => "Could not retrieve address for the given coordinates."]);
}
?>