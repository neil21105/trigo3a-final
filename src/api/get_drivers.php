<?php
// Get available drivers for a passenger
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Enable error reporting for debugging (remove in production)
ini_set('display_errors', 0); // Set to 0 in production
error_reporting(E_ALL);

include_once '../config/database.php';

try {
    // Validate input
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) { $input = $_POST; }
    
    $pickup_lat = isset($input['pickup_lat']) ? floatval($input['pickup_lat']) : null;
    $pickup_lng = isset($input['pickup_lng']) ? floatval($input['pickup_lng']) : null;
    $dropoff_lat = isset($input['dropoff_lat']) ? floatval($input['dropoff_lat']) : null;
    $dropoff_lng = isset($input['dropoff_lng']) ? floatval($input['dropoff_lng']) : null;
    
    if ($pickup_lat === null || $pickup_lng === null || $dropoff_lat === null || $dropoff_lng === null) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Invalid pickup or dropoff location."]);
        exit;
    }
    
    // Connect to database
    $database = new Database();
    $db = $database->connect();
    
    if (!$db) {
        throw new Exception("Database connection failed");
    }
    
    // Ensure locations table exists
    $db->exec("CREATE TABLE IF NOT EXISTS locations (
        user_id INT NOT NULL,
        role ENUM('driver','passenger','chairman') NOT NULL,
        lat DOUBLE NOT NULL,
        lng DOUBLE NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id)
    ) ENGINE=InnoDB");
    
    // First, check if we have any active drivers with approved applications
    $checkQuery = "SELECT COUNT(*) as count FROM users u 
                   JOIN driver_applications da ON u.id = da.user_id 
                   WHERE u.role='driver' AND u.status = 'active' AND da.status = 'approved'";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute();
    $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] == 0) {
        // No active drivers with approved applications
        echo json_encode([
            "success" => true, 
            "message" => "No available drivers at the moment",
            "drivers" => []
        ]);
        exit;
    }
    
    // Get ALL available drivers approved by chairman (regardless of location)
    // Only include drivers who are active and have approved applications
    $query = "SELECT 
                l.user_id, 
                l.lat, 
                l.lng, 
                u.full_name, 
                u.vehicle_plate_number, 
                u.phone_number, 
                u.rating,
                (6371 * acos(cos(radians(?)) * cos(radians(l.lat)) * cos(radians(l.lng) - radians(?)) + sin(radians(?)) * sin(radians(l.lat)))) AS distance_km
              FROM locations l 
              JOIN users u ON l.user_id = u.id 
              JOIN driver_applications da ON u.id = da.user_id
              WHERE l.role='driver' 
              AND u.status = 'active' 
              AND da.status = 'approved'
              ORDER BY distance_km ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$pickup_lat, $pickup_lng, $pickup_lat]);
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Limit to first 20 drivers for performance
    $drivers = array_slice($drivers, 0, 20);
    
    // Calculate ETA for each driver based on distance (assuming 20 km/h average speed)
    foreach ($drivers as &$driver) {
        // Convert distance to time (in minutes)
        $eta_minutes = round(($driver['distance_km'] / 20) * 60);
        $driver['eta'] = $eta_minutes . " mins";
        
        // Format distance
        $driver['distance'] = round($driver['distance_km'], 1) . " km";
        
        // Add vehicle info
        $driver['vehicle'] = "Tricycle " . ($driver['vehicle_plate_number'] ?? 'Unknown');
        
        // Clean up the data
        unset($driver['distance_km']);
        unset($driver['vehicle_plate_number']);
    }
    
    // Return success response with drivers data
    echo json_encode([
        "success" => true, 
        "message" => !empty($drivers) ? "Drivers found successfully" : "No available drivers at the moment",
        "drivers" => array_values($drivers) // Re-index array
    ]);
    
} catch (PDOException $e) {
    // Database error
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Database error: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    // General error
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error fetching drivers: " . $e->getMessage()
    ]);
}
?>