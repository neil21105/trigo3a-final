<?php
// Simple test script to verify the new API
echo "<h1>Testing Available Drivers API</h1>";

// Test data
$data = [
    'limit' => 10
];

// Convert to JSON
$json_data = json_encode($data);

// Use cURL to test the API
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, "http://localhost/TriGO/src/api/get_available_drivers.php");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<h2>HTTP Status Code: " . $http_code . "</h2>";
echo "<h2>Response:</h2>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

echo "<h2>Formatted Response:</h2>";
$response_data = json_decode($response, true);
if ($response_data) {
    echo "<pre>" . htmlspecialchars(json_encode($response_data, JSON_PRETTY_PRINT)) . "</pre>";
} else {
    echo "<p>Invalid JSON response</p>";
}
?>