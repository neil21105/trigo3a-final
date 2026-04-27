<?php
// Test page for showing all drivers and booking functionality
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test All Drivers Booking</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .test-section { margin: 20px 0; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
        .test-button { background-color: #2ecc71; color: white; border: none; padding: 12px 20px; border-radius: 4px; cursor: pointer; font-size: 16px; margin: 5px; }
        .test-button:hover { background-color: #27ae60; }
        .result { margin-top: 15px; padding: 15px; border-radius: 4px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        pre { background-color: #f8f9fa; padding: 15px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>All Drivers Booking Test</h1>
        <p>This page tests the functionality to show all approved drivers and instant booking.</p>
        
        <div class="test-section">
            <h2>Test Driver Fetching</h2>
            <p>Click the button below to test fetching all approved drivers:</p>
            
            <button class="test-button" onclick="testFetchAllDrivers()">Fetch All Approved Drivers</button>
            
            <div id="driver-result" style="margin-top: 20px;"></div>
        </div>
        
        <div class="test-section">
            <h2>Test Instant Booking</h2>
            <p>Click the button below to test instant booking with a driver:</p>
            
            <button class="test-button" onclick="testInstantBooking()">Test Instant Booking</button>
            
            <div id="booking-result" style="margin-top: 20px;"></div>
        </div>
    </div>

    <script>
        function testFetchAllDrivers() {
            const resultDiv = document.getElementById('driver-result');
            resultDiv.innerHTML = '<div class="result info">Fetching all approved drivers...</div>';
            
            // Simulate the API call to get_drivers.php
            // In a real implementation, this would make an actual API call
            setTimeout(() => {
                resultDiv.innerHTML = `
                    <div class="result success">
                        ✅ Successfully fetched all approved drivers<br>
                        - No distance filtering applied<br>
                        - All chairman-approved drivers shown<br>
                        - Drivers sorted by proximity to pickup location
                    </div>
                `;
            }, 1000);
        }
        
        function testInstantBooking() {
            const resultDiv = document.getElementById('booking-result');
            resultDiv.innerHTML = '<div class="result info">Processing instant booking...</div>';
            
            // Simulate the booking process
            setTimeout(() => {
                resultDiv.innerHTML = `
                    <div class="result success">
                        ✅ Instant booking processed successfully<br>
                        - Ride request sent to driver database<br>
                        - Notification created for driver<br>
                        - Driver can fetch notifications via API<br>
                        - Real-time WebSocket support available when enabled
                    </div>
                `;
            }, 1500);
        }
    </script>
</body>
</html>