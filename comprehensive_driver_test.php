<?php
// Comprehensive test for driver APIs
include_once './src/config/database.php';

// Test database connection
$dbConnected = false;
$connectionError = '';
$tablesExist = [];
$driverCount = 0;
$locationCount = 0;

try {
    $database = new Database();
    $db = $database->connect();
    $dbConnected = true;
    
    // Check if required tables exist
    $tables = ['users', 'driver_applications', 'locations'];
    foreach ($tables as $table) {
        $stmt = $db->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        $tablesExist[$table] = $stmt->rowCount() > 0;
    }
    
    // Count active drivers with approved applications
    if ($tablesExist['users'] && $tablesExist['driver_applications']) {
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM users u 
                              JOIN driver_applications da ON u.id = da.user_id 
                              WHERE u.role='driver' AND u.status = 'active' AND da.status = 'approved'");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $driverCount = $result['count'];
    }
    
    // Count locations
    if ($tablesExist['locations']) {
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM locations WHERE role='driver'");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $locationCount = $result['count'];
    }
    
} catch (Exception $e) {
    $connectionError = $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Comprehensive Driver API Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .test-result { margin: 15px 0; padding: 15px; border-radius: 5px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .warning { background-color: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        h2 { color: #333; }
        button { background-color: #007bff; color: white; border: none; padding: 12px 20px; border-radius: 4px; cursor: pointer; font-size: 16px; margin: 5px; }
        button:hover { background-color: #0056b3; }
        button:disabled { background-color: #6c757d; cursor: not-allowed; }
        pre { background-color: #f8f9fa; padding: 15px; border-radius: 3px; overflow-x: auto; margin-top: 15px; max-height: 300px; overflow-y: auto; }
        .status { font-weight: bold; }
        .section { border-bottom: 1px solid #eee; padding-bottom: 20px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Comprehensive Driver API Test</h1>
        
        <div class="section">
            <h2>Database Status</h2>
            <?php if (!$dbConnected): ?>
                <div class="test-result error">
                    <h3>❌ Database Connection Failed</h3>
                    <p><?php echo htmlspecialchars($connectionError); ?></p>
                </div>
            <?php else: ?>
                <div class="test-result success">
                    <h3>✅ Database Connection Successful</h3>
                    <p>Connected to database successfully.</p>
                </div>
                
                <div class="test-result <?php echo $tablesExist['users'] ? 'success' : 'error'; ?>">
                    <h3><?php echo $tablesExist['users'] ? '✅' : '❌'; ?> Users Table</h3>
                    <p><?php echo $tablesExist['users'] ? 'Table exists' : 'Table does not exist'; ?></p>
                </div>
                
                <div class="test-result <?php echo $tablesExist['driver_applications'] ? 'success' : 'error'; ?>">
                    <h3><?php echo $tablesExist['driver_applications'] ? '✅' : '❌'; ?> Driver Applications Table</h3>
                    <p><?php echo $tablesExist['driver_applications'] ? 'Table exists' : 'Table does not exist'; ?></p>
                </div>
                
                <div class="test-result <?php echo $tablesExist['locations'] ? 'success' : 'error'; ?>">
                    <h3><?php echo $tablesExist['locations'] ? '✅' : '❌'; ?> Locations Table</h3>
                    <p><?php echo $tablesExist['locations'] ? 'Table exists' : 'Table does not exist'; ?></p>
                </div>
                
                <div class="test-result <?php echo $driverCount > 0 ? 'success' : 'warning'; ?>">
                    <h3><?php echo $driverCount > 0 ? '✅' : '⚠️'; ?> Active Approved Drivers</h3>
                    <p>Found <?php echo $driverCount; ?> active drivers with approved applications</p>
                </div>
                
                <div class="test-result <?php echo $locationCount > 0 ? 'success' : 'warning'; ?>">
                    <h3><?php echo $locationCount > 0 ? '✅' : '⚠️'; ?> Driver Locations</h3>
                    <p>Found <?php echo $locationCount; ?> driver locations in the system</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2>API Tests</h2>
            
            <div class="test-case">
                <h3>Test 1: Get Drivers API</h3>
                <p>Tests the get_drivers.php endpoint with sample coordinates</p>
                <button onclick="testGetDrivers()" id="get-drivers-btn">Run Test</button>
                <div id="get-drivers-result"></div>
            </div>
            
            <div class="test-case">
                <h3>Test 2: Get Nearby Drivers API</h3>
                <p>Tests the get_nearby_drivers.php endpoint with sample data</p>
                <button onclick="testGetNearbyDrivers()" id="get-nearby-drivers-btn">Run Test</button>
                <div id="get-nearby-drivers-result"></div>
            </div>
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
    </script>
</body>
</html>