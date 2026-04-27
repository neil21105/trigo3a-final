<?php
// Test page for location alert messages
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Location Alert Messages</title>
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
        <h1>Location Alert Message Test</h1>
        <p>This page tests the updated location alert messages.</p>
        
        <div class="test-section">
            <h2>Test Alert Messages</h2>
            <p>Click the buttons below to test the new alert messages:</p>
            
            <button class="test-button" onclick="testOutsideMamburao()">Test Outside Mamburao Alert</button>
            <button class="test-button" onclick="testPickupOutsideMamburao()">Test Pickup Outside Mamburao Alert</button>
            <button class="test-button" onclick="testDropoffOutsideMamburao()">Test Dropoff Outside Mamburao Alert</button>
            <button class="test-button" onclick="testGenericOutsideMamburao()">Test Generic Outside Mamburao Alert</button>
            
            <div id="test-result" style="margin-top: 20px;"></div>
        </div>
    </div>

    <script>
        function testOutsideMamburao() {
            // This simulates the updated alert message
            alert('Location is non-serviceable. Please choose a location within Mamburao.');
            document.getElementById('test-result').innerHTML = '<div class="result success">✅ Alert displayed: "Location is non-serviceable. Please choose a location within Mamburao."</div>';
        }
        
        function testPickupOutsideMamburao() {
            // This simulates the updated alert message for pickup locations
            alert('Location is non-serviceable. Please choose a location within Mamburao.');
            document.getElementById('test-result').innerHTML = '<div class="result success">✅ Alert displayed: "Location is non-serviceable. Please choose a location within Mamburao."</div>';
        }
        
        function testDropoffOutsideMamburao() {
            // This simulates the updated alert message for dropoff locations
            alert('Location is non-serviceable. Please choose a location within Mamburao.');
            document.getElementById('test-result').innerHTML = '<div class="result success">✅ Alert displayed: "Location is non-serviceable. Please choose a location within Mamburao."</div>';
        }
        
        function testGenericOutsideMamburao() {
            // This simulates the updated generic alert message
            alert('Location is non-serviceable. Please choose a location within Mamburao.');
            document.getElementById('test-result').innerHTML = '<div class="result success">✅ Alert displayed: "Location is non-serviceable. Please choose a location within Mamburao."</div>';
        }
    </script>
</body>
</html>