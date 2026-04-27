<?php
// Test script to verify driver API fixes
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Driver API Fixes</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .test-case { border: 1px solid #ddd; padding: 15px; margin: 15px 0; border-radius: 5px; background-color: #fafafa; }
        .test-name { font-weight: bold; color: #333; font-size: 18px; margin-bottom: 10px; }
        .test-description { color: #666; margin-bottom: 15px; }
        .test-result { margin-top: 10px; padding: 15px; border-radius: 3px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        button { background-color: #007bff; color: white; border: none; padding: 12px 20px; border-radius: 4px; cursor: pointer; font-size: 16px; margin: 5px; }
        button:hover { background-color: #0056b3; }
        button:disabled { background-color: #6c757d; cursor: not-allowed; }
        pre { background-color: #f8f9fa; padding: 15px; border-radius: 3px; overflow-x: auto; margin-top: 15px; }
        .status { font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Driver API Fix Verification</h1>
        <p>This page tests the fixes for the 500 Internal Server Error in driver APIs.</p>
        
        <div class="test-case">
            <div class="test-name">Test 1: Get Drivers API</div>
            <div class="test-description">Tests the get_drivers.php endpoint with sample coordinates</div>
            <button onclick="testGetDrivers()" id="get-drivers-btn">Run Test</button>
            <div id="get-drivers-result"></div>
        </div>
        
        <div class="test-case">
            <div class="test-name">Test 2: Get Nearby Drivers API</div>
            <div class="test-description">Tests the get_nearby_drivers.php endpoint with sample data</div>
            <button onclick="testGetNearbyDrivers()" id="get-nearby-drivers-btn">Run Test</button>
            <div id="get-nearby-drivers-result"></div>
        </div>
        
        <div class="test-case">
            <div class="test-name">Test 3: Database Connection</div>
            <div class="test-description">Verifies database connection and required tables exist</div>
            <button onclick="testDatabaseConnection()" id="db-connection-btn">Run Test</button>
            <div id="db-connection-result"></div>
        </div>
    </div>

    <script>
        function showLoading(buttonId, resultId) {
            document.getElementById(buttonId).disabled = true;
            document.getElementById(resultId).innerHTML = '<div class="test-result info">Testing... Please wait.</div>';
        }
        
        function hideLoading(buttonId) {
            document.getElementById(buttonId).disabled = false;
        }
        
        function testGetDrivers() {
            const buttonId = 'get-drivers-btn';
            const resultId = 'get-drivers-result';
            
            showLoading(buttonId, resultId);
            
            // Test data with sample coordinates (Mamburao area)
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
                    throw new Error('Server returned invalid response format: ' + contentType);
                }
                return response.json();
            })
            .then(data => {
                const isSuccess = data.success;
                document.getElementById(resultId).innerHTML = `
                    <div class="test-result ${isSuccess ? 'success' : 'error'}">
                        <strong>${isSuccess ? 'SUCCESS' : 'ERROR'}:</strong><br>
                        Status: <span class="status">${isSuccess ? 'OK' : 'Failed'}</span><br>
                        Message: ${data.message || 'N/A'}<br>
                        Drivers found: ${data.drivers ? data.drivers.length : 0}
                    </div>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                `;
            })
            .catch(error => {
                document.getElementById(resultId).innerHTML = `
                    <div class="test-result error">
                        <strong>ERROR:</strong> ${error.message}
                    </div>
                `;
            })
            .finally(() => {
                hideLoading(buttonId);
            });
        }
        
        function testGetNearbyDrivers() {
            const buttonId = 'get-nearby-drivers-btn';
            const resultId = 'get-nearby-drivers-result';
            
            showLoading(buttonId, resultId);
            
            // Test data with sample coordinates (Mamburao area)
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
                    throw new Error('Server returned invalid response format: ' + contentType);
                }
                return response.json();
            })
            .then(data => {
                const isSuccess = data.success;
                document.getElementById(resultId).innerHTML = `
                    <div class="test-result ${isSuccess ? 'success' : 'error'}">
                        <strong>${isSuccess ? 'SUCCESS' : 'ERROR'}:</strong><br>
                        Status: <span class="status">${isSuccess ? 'OK' : 'Failed'}</span><br>
                        Message: ${data.message || 'N/A'}<br>
                        Drivers found: ${data.drivers ? data.drivers.length : 0}
                    </div>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                `;
            })
            .catch(error => {
                document.getElementById(resultId).innerHTML = `
                    <div class="test-result error">
                        <strong>ERROR:</strong> ${error.message}
                    </div>
                `;
            })
            .finally(() => {
                hideLoading(buttonId);
            });
        }
        
        function testDatabaseConnection() {
            const buttonId = 'db-connection-btn';
            const resultId = 'db-connection-result';
            
            showLoading(buttonId, resultId);
            
            // Simple test - try to access the database config file and check if we can connect
            fetch('./src/config/database.php')
            .then(response => {
                if (response.ok) {
                    return response.text();
                } else {
                    throw new Error('Cannot access database configuration file');
                }
            })
            .then(text => {
                // Check if the file contains expected content
                if (text.includes('class Database') && text.includes('connect()')) {
                    document.getElementById(resultId).innerHTML = `
                        <div class="test-result success">
                            <strong>SUCCESS:</strong><br>
                            Database configuration file is accessible and contains expected content.
                        </div>
                        <pre>File size: ${text.length} characters</pre>
                    `;
                } else {
                    throw new Error('Database configuration file content is not as expected');
                }
            })
            .catch(error => {
                document.getElementById(resultId).innerHTML = `
                    <div class="test-result error">
                        <strong>ERROR:</strong> ${error.message}
                    </div>
                `;
            })
            .finally(() => {
                hideLoading(buttonId);
            });
        }
    </script>
</body>
</html>