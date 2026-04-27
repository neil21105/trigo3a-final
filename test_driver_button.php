<?php
// Test page for driver button functionality
include_once './src/middleware/auth.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Driver Button</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .test-section { margin: 20px 0; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
        .test-button { background-color: #2ecc71; color: white; border: none; padding: 12px 20px; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .test-button:hover { background-color: #27ae60; }
        .test-button:disabled { background-color: #95a5a6; cursor: not-allowed; }
        .result { margin-top: 15px; padding: 15px; border-radius: 4px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        pre { background-color: #f8f9fa; padding: 15px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Driver Button Functionality Test</h1>
        
        <div class="test-section">
            <h2>Test 1: Find Available Drivers Button</h2>
            <p>This test simulates clicking the "Find Available Drivers" button with sample coordinates.</p>
            <button class="test-button" onclick="testFindDrivers()" id="test-btn">Test Find Drivers Button</button>
            <div id="test-result"></div>
        </div>
        
        <div class="test-section">
            <h2>Test 2: Direct API Call</h2>
            <p>This test makes a direct call to the get_drivers.php API.</p>
            <button class="test-button" onclick="testDirectAPI()" id="api-btn">Test Direct API Call</button>
            <div id="api-result"></div>
        </div>
    </div>

    <script>
        function showLoading(buttonId, resultId) {
            document.getElementById(buttonId).disabled = true;
            document.getElementById(resultId).innerHTML = '<div class="result info">Testing... Please wait.</div>';
        }
        
        function hideLoading(buttonId) {
            document.getElementById(buttonId).disabled = false;
        }
        
        function testFindDrivers() {
            const buttonId = 'test-btn';
            const resultId = 'test-result';
            
            showLoading(buttonId, resultId);
            
            // Simulate the button click with sample data
            const testData = {
                pickup_lat: 13.2233,
                pickup_lng: 120.5960,
                dropoff_lat: 13.2245,
                dropoff_lng: 120.5972
            };
            
            // Show loading message similar to the actual implementation
            const loadingMessage = `
                <div class="result info">
                    <div style="text-align: center; padding: 20px;">
                        <div style="margin-bottom: 15px;">🔄</div>
                        <p style="color: rgba(255,255,255,0.8); font-size: 16px; margin: 0;">Finding available drivers near you...</p>
                        <p style="color: rgba(255,255,255,0.6); font-size: 14px; margin: 5px 0 0 0;">Searching within 5km radius</p>
                    </div>
                </div>`;
            
            document.getElementById(resultId).innerHTML = loadingMessage;
            
            // Simulate a delay to show the loading state
            setTimeout(() => {
                // Make the actual API call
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
                        <div class="result ${isSuccess ? 'success' : 'error'}">
                            <strong>${isSuccess ? 'SUCCESS' : 'ERROR'}:</strong><br>
                            Status: <span style="font-weight: bold;">${isSuccess ? 'OK' : 'Failed'}</span><br>
                            Message: ${data.message || 'N/A'}<br>
                            Drivers found: ${data.drivers ? data.drivers.length : 0}
                        </div>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                })
                .catch(error => {
                    document.getElementById(resultId).innerHTML = `
                        <div class="result error">
                            <strong>ERROR:</strong> ${error.message}
                        </div>
                    `;
                })
                .finally(() => {
                    hideLoading(buttonId);
                });
            }, 1500);
        }
        
        function testDirectAPI() {
            const buttonId = 'api-btn';
            const resultId = 'api-result';
            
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
                    <div class="result ${isSuccess ? 'success' : 'error'}">
                        <strong>${isSuccess ? 'SUCCESS' : 'ERROR'}:</strong><br>
                        Status: <span style="font-weight: bold;">${isSuccess ? 'OK' : 'Failed'}</span><br>
                        Message: ${data.message || 'N/A'}<br>
                        Drivers found: ${data.drivers ? data.drivers.length : 0}
                    </div>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                `;
            })
            .catch(error => {
                document.getElementById(resultId).innerHTML = `
                    <div class="result error">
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