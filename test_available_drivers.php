<?php
// Test page for loading available drivers
include_once './src/middleware/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Drivers - TriGO</title>
    <link rel="stylesheet" href="./public/assets/css/style.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: linear-gradient(135deg, #2ecc71 0%, #1abc9c 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .controls {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        input, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        button {
            background: #2ecc71;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
        }
        button:hover {
            background: #27ae60;
        }
        .results {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .driver-card {
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .driver-info h3 {
            margin: 0 0 5px 0;
            color: #333;
        }
        .driver-details {
            font-size: 14px;
            color: #666;
        }
        .driver-rating {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
        }
        .rating-value {
            font-size: 24px;
            font-weight: bold;
            color: #f39c12;
        }
        .loading {
            text-align: center;
            padding: 20px;
            color: #666;
        }
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .success {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Available Drivers</h1>
            <p>View drivers who are currently online and available for bookings</p>
        </div>
        
        <div class="controls">
            <h2>Filter Options</h2>
            <div class="form-group">
                <label for="toda_number">TODA Number (optional)</label>
                <input type="text" id="toda_number" placeholder="Enter TODA number to filter">
            </div>
            <div class="form-group">
                <label for="limit">Limit Results</label>
                <select id="limit">
                    <option value="10">10 drivers</option>
                    <option value="25" selected>25 drivers</option>
                    <option value="50">50 drivers</option>
                    <option value="100">100 drivers</option>
                </select>
            </div>
            <button onclick="loadAvailableDrivers()">Load Available Drivers</button>
        </div>
        
        <div class="results">
            <h2>Available Drivers</h2>
            <div id="drivers-container">
                <p>Click "Load Available Drivers" to fetch the list of currently available drivers.</p>
            </div>
        </div>
    </div>

    <script>
        // Function to load available drivers
        function loadAvailableDrivers() {
            const container = document.getElementById('drivers-container');
            container.innerHTML = '<div class="loading">Loading available drivers...</div>';
            
            // Get filter values
            const todaNumber = document.getElementById('toda_number').value;
            const limit = document.getElementById('limit').value;
            
            // Prepare data for API call
            const requestData = {};
            if (todaNumber) requestData.toda_number = todaNumber;
            requestData.limit = parseInt(limit);
            
            // Make API call
            fetch('./src/api/get_available_drivers.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(requestData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayDrivers(data.drivers);
                } else {
                    container.innerHTML = `<div class="error">Error: ${data.message}</div>`;
                }
            })
            .catch(error => {
                container.innerHTML = `<div class="error">Error loading drivers: ${error.message}</div>`;
            });
        }
        
        // Function to display drivers
        function displayDrivers(drivers) {
            const container = document.getElementById('drivers-container');
            
            if (drivers.length === 0) {
                container.innerHTML = '<div class="success">No available drivers found.</div>';
                return;
            }
            
            let html = `<div class="success">Found ${drivers.length} available drivers.</div>`;
            
            drivers.forEach(driver => {
                const lastOnline = new Date(driver.last_online).toLocaleString();
                const minutesAgo = driver.minutes_since_update;
                
                html += `
                <div class="driver-card">
                    <div class="driver-info">
                        <h3>${driver.name}</h3>
                        <div class="driver-details">
                            <p><strong>TODA:</strong> ${driver.toda_number} | 
                            <strong>Plate:</strong> ${driver.plate_number}</p>
                            <p><strong>Vehicle:</strong> ${driver.vehicle}</p>
                            <p><strong>Last Online:</strong> ${lastOnline} (${minutesAgo} minutes ago)</p>
                        </div>
                    </div>
                    <div class="driver-rating">
                        <div class="rating-value">${driver.rating}</div>
                        <div>${driver.total_ratings} ratings</div>
                    </div>
                </div>
                `;
            });
            
            container.innerHTML = html;
        }
        
        // Load drivers on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadAvailableDrivers();
        });
    </script>
</body>
</html>