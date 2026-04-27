<?php
// Test place name functionality
$lat = 13.2233;
$lng = 120.5960;

// Call Nominatim API from backend (no CORS issues)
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
    echo "Place name response:\n";
    print_r($data);
} else {
    echo "Failed to fetch place data\n";
}
?>