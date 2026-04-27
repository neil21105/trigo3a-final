<?php
// Test script to verify driver API functionality
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Driver API</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-container { max-width: 800px; margin: 0 auto; }
        .test-case { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .test-name { font-weight: bold; color: #333; }
        .test-result { margin-top: 10px; padding: 10px; border-radius: 3px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        button { background-color: #007bff; color: white; border: none; padding: 10px 15px; border-radius: 3px; cursor: pointer; }
        button:hover { background-color: #0056b3; }
        pre { background-color: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="test-container">
        <h1>Driver API Test</h1>
        
        <div class="test-case">
            <div class="test-name">Test 1: Get Drivers API</div>
            <button onclick="testGetDrivers()">Run Test</button>
            <div id="get-drivers-result"></div>
        </div>
        
        <div class="test-case">
            <div class="test-name">Test 2: Get Nearby Drivers API</div>
            <button onclick="testGetNearbyDrivers()">Run Test</button>
            <div id="get-nearby-drivers-result"></div>
        </div>
    </div>

    <script>
        function testGetDrivers() {
            const resultDiv = document.getElementById('get-drivers-result');
            resultDiv.innerHTML = '<div class="test-result">Testing...</div>';
            
            // Test data with sample coordinates
            const testData = {
                pickup_lat: 13.2233,
                pickup_lng: 120.5960,
                dropoff_lat: 13.2245,
                dropoff_lng: 120.5972
            };
            
            fetch('./src/api/get_drivers.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(testData)
            })
            .then(response => {
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    throw new Error('Server returned invalid response format');
                }
                return response.json();
            })
            .then(data => {
                resultDiv.innerHTML = `
                    <div class="test-result success">
                        <strong>Success!</strong><br>
                        Status: ${data.success ? 'OK' : 'Error'}<br>
                        Message: ${data.message || 'N/A'}<br>
                        Drivers found: ${data.drivers ? data.drivers.length : 0}
                    </div>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                `;
            })
            .catch(error => {
                resultDiv.innerHTML = `
                    <div class="test-result error">
                        <strong>Error:</strong> ${error.message}
                    </div>
                `;
            });
        }
        
        function testGetNearbyDrivers() {
            const resultDiv = document.getElementById('get-nearby-drivers-result');
            resultDiv.innerHTML = '<div class="test-result">Testing...</div>';
            
            // Test data with sample coordinates
            const testData = {
                passenger_id: 1,
                lat: 13.2233,
                lng: 120.5960,
                radius_km: 5.0
            };
            
            fetch('./src/api/get_nearby_drivers.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(testData)
            })
            .then(response => {
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    throw new Error('Server returned invalid response format');
                }
                return response.json();
            })
            .then(data => {
                resultDiv.innerHTML = `
                    <div class="test-result success">
                        <strong>Success!</strong><br>
                        Status: ${data.success ? 'OK' : 'Error'}<br>
                        Message: ${data.message || 'N/A'}<br>
                        Drivers found: ${data.drivers ? data.drivers.length : 0}
                    </div>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                `;
            })
            .catch(error => {
                resultDiv.innerHTML = `
                    <div class="test-result error">
                        <strong>Error:</strong> ${error.message}
                    </div>
                `;
            });
        }
    </script>
</body>
</html>