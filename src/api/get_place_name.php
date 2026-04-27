<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Handle both GET and POST requests
$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { 
    $input = $_POST; 
}

// Log the input for debugging
error_log('Input received: ' . print_r($input, true));
error_log('GET parameters: ' . print_r($_GET, true));

$lat = null;
$lng = null;

// Check POST data first, then GET data
if (isset($input['lat']) && isset($input['lng'])) {
    $lat = floatval($input['lat']);
    $lng = floatval($input['lng']);
} else if (isset($_GET['lat']) && isset($_GET['lng'])) {
    $lat = floatval($_GET['lat']);
    $lng = floatval($_GET['lng']);
}

if (!$lat || !$lng) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing coordinates', 'lat' => $lat, 'lng' => $lng, 'input' => $input, 'get' => $_GET]);
    exit;
}

// Call Nominatim API from backend (no CORS issues)
$url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$lat}&lon={$lng}&zoom=18&addressdetails=1&accept-language=en";

error_log('Calling Nominatim API: ' . $url);

$options = [
    'http' => [
        'method' => 'GET',
        'header' => 'User-Agent: TriGO-App/1.0'
    ]
];

$context = stream_context_create($options);
$response = @file_get_contents($url, false, $context);

error_log('Nominatim response: ' . ($response ? substr($response, 0, 200) : 'No response'));

if (!$response) {
    http_response_code(503);
    echo json_encode(['error' => 'Failed to fetch place data']);
    exit;
}

$data = json_decode($response, true);

error_log('Parsed data: ' . print_r($data, true));

if (!isset($data['address'])) {
    http_response_code(404);
    echo json_encode(['error' => 'No address found', 'name' => null, 'data' => $data]);
    exit;
}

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

if (empty($placeName)) {
    $placeName = null;
}

error_log('Final response - Place name: ' . $placeName);

http_response_code(200);
echo json_encode([
    'success' => true,
    'name' => $placeName,
    'lat' => $lat,
    'lng' => $lng
]);
?>