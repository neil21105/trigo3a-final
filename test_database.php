<?php
// Test database connection and required tables
include_once './src/config/database.php';

try {
    $database = new Database();
    $db = $database->connect();
    
    // Test 1: Check if users table exists
    $stmt = $db->prepare("SHOW TABLES LIKE 'users'");
    $stmt->execute();
    $usersTableExists = $stmt->rowCount() > 0;
    
    // Test 2: Check if driver_applications table exists
    $stmt = $db->prepare("SHOW TABLES LIKE 'driver_applications'");
    $stmt->execute();
    $driverAppsTableExists = $stmt->rowCount() > 0;
    
    // Test 3: Check if locations table exists
    $stmt = $db->prepare("SHOW TABLES LIKE 'locations'");
    $stmt->execute();
    $locationsTableExists = $stmt->rowCount() > 0;
    
    // Test 4: Check if we can insert a test location
    $locationInsertSuccess = false;
    $locationInsertError = "";
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS locations (
            user_id INT NOT NULL,
            role ENUM('driver','passenger','chairman') NOT NULL,
            lat DOUBLE NOT NULL,
            lng DOUBLE NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id)
        ) ENGINE=InnoDB");
        
        // Try to insert a test record
        $stmt = $db->prepare("INSERT INTO locations (user_id, role, lat, lng) VALUES (?, ?, ?, ?) 
                             ON DUPLICATE KEY UPDATE lat=VALUES(lat), lng=VALUES(lng)");
        $stmt->execute([999999, 'driver', 13.2233, 120.5960]);
        $locationInsertSuccess = true;
    } catch (Exception $e) {
        $locationInsertError = $e->getMessage();
    }
    
    // Test 5: Check table structures
    $tablesInfo = [];
    if ($usersTableExists) {
        $stmt = $db->prepare("DESCRIBE users");
        $stmt->execute();
        $tablesInfo['users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    if ($driverAppsTableExists) {
        $stmt = $db->prepare("DESCRIBE driver_applications");
        $stmt->execute();
        $tablesInfo['driver_applications'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    if ($locationsTableExists) {
        $stmt = $db->prepare("DESCRIBE locations");
        $stmt->execute();
        $tablesInfo['locations'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (Exception $e) {
    $connectionError = $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .test-result { margin: 15px 0; padding: 15px; border-radius: 5px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .warning { background-color: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        h2 { color: #333; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        pre { background-color: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Database Connection and Table Test</h1>
        
        <?php if (isset($connectionError)): ?>
            <div class="test-result error">
                <h2>❌ Database Connection Error</h2>
                <p><?php echo htmlspecialchars($connectionError); ?></p>
            </div>
        <?php else: ?>
            <div class="test-result success">
                <h2>✅ Database Connection Successful</h2>
                <p>Connected to database successfully.</p>
            </div>
            
            <div class="test-result <?php echo $usersTableExists ? 'success' : 'error'; ?>">
                <h2><?php echo $usersTableExists ? '✅' : '❌'; ?> Users Table</h2>
                <p><?php echo $usersTableExists ? 'Table exists' : 'Table does not exist'; ?></p>
            </div>
            
            <div class="test-result <?php echo $driverAppsTableExists ? 'success' : 'error'; ?>">
                <h2><?php echo $driverAppsTableExists ? '✅' : '❌'; ?> Driver Applications Table</h2>
                <p><?php echo $driverAppsTableExists ? 'Table exists' : 'Table does not exist'; ?></p>
            </div>
            
            <div class="test-result <?php echo $locationsTableExists ? 'success' : 'error'; ?>">
                <h2><?php echo $locationsTableExists ? '✅' : '❌'; ?> Locations Table</h2>
                <p><?php echo $locationsTableExists ? 'Table exists' : 'Table does not exist'; ?></p>
            </div>
            
            <div class="test-result <?php echo $locationInsertSuccess ? 'success' : 'error'; ?>">
                <h2><?php echo $locationInsertSuccess ? '✅' : '❌'; ?> Location Insert Test</h2>
                <p><?php echo $locationInsertSuccess ? 'Able to insert into locations table' : 'Failed to insert into locations table'; ?></p>
                <?php if (!$locationInsertSuccess && $locationInsertError): ?>
                    <p>Error: <?php echo htmlspecialchars($locationInsertError); ?></p>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($tablesInfo)): ?>
                <h2>Table Structures</h2>
                <?php foreach ($tablesInfo as $tableName => $columns): ?>
                    <h3><?php echo htmlspecialchars($tableName); ?></h3>
                    <table>
                        <tr>
                            <th>Field</th>
                            <th>Type</th>
                            <th>Null</th>
                            <th>Key</th>
                            <th>Default</th>
                            <th>Extra</th>
                        </tr>
                        <?php foreach ($columns as $column): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($column['Field']); ?></td>
                                <td><?php echo htmlspecialchars($column['Type']); ?></td>
                                <td><?php echo htmlspecialchars($column['Null']); ?></td>
                                <td><?php echo htmlspecialchars($column['Key']); ?></td>
                                <td><?php echo htmlspecialchars($column['Default'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($column['Extra'] ?? ''); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>