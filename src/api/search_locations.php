<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$query = isset($_GET['q']) ? trim($_GET['q']) : null;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 5;

if (!$query) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing search query']);
    exit;
}

// Call Nominatim API for search (search within Mamburao bounds)
// Mamburao bounds: 13.1800, 120.4900 to 13.2700, 120.6200
$url = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($query) . 
       "&viewbox=120.4900,13.2700,120.6200,13.1800&bounded=1&limit={$limit}&accept-language=en";

$options = [
    'http' => [
        'method' => 'GET',
        'header' => 'User-Agent: TriGO-App/1.0'
    ]
];

$context = stream_context_create($options);
$response = @file_get_contents($url, false, $context);

if (!$response) {
    http_response_code(503);
    echo json_encode(['error' => 'Failed to fetch search results']);
    exit;
}

$data = json_decode($response, true);

// Format results for the frontend
$results = [];
foreach ($data as $item) {
    $results[] = [
        'name' => $item['display_name'],
        'lat' => floatval($item['lat']),
        'lng' => floatval($item['lon']),
        'type' => $item['type']
    ];
}

http_response_code(200);
echo json_encode([
    'success' => true,
    'results' => $results
]);
?>