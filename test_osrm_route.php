<?php
// Test OSRM routing functionality
$pickupLat = 13.2233;
$pickupLng = 120.5960;
$dropoffLat = 13.2300;
$dropoffLng = 120.6000;

// Use OSRM to get the actual route
$osrmUrl = "https://router.project-osrm.org/route/v1/driving/{$pickupLng},{$pickupLat};{$dropoffLng},{$dropoffLat}?overview=full&geometries=geojson";

$response = @file_get_contents($osrmUrl);

if ($response) {
    $data = json_decode($response, true);
    if (isset($data['routes']) && count($data['routes']) > 0) {
        $route = $data['routes'][0];
        echo "Route found:\n";
        echo "Distance: " . ($route['distance'] / 1000) . " km\n";
        echo "Duration: " . ($route['duration'] / 60) . " minutes\n";
        echo "Coordinates: " . count($route['geometry']['coordinates']) . " points\n";
    } else {
        echo "No route found\n";
    }
} else {
    echo "Failed to fetch route data\n";
}
?>