<?php
// Get available drivers who are online or have an open account in TriGO
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

// Get input data
$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { 
    $input = $_POST; 
}

// Optional filters
$toda_number = isset($input['toda_number']) ? trim($input['toda_number']) : '';
$limit = isset($input['limit']) ? intval($input['limit']) : 50;

// Ensure locations table exists
$db->exec("CREATE TABLE IF NOT EXISTS locations (
    user_id INT NOT NULL,
    role ENUM('driver','passenger','chairman') NOT NULL,
    lat DOUBLE NOT NULL,
    lng DOUBLE NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id)
) ENGINE=InnoDB");

try {
    // Get available drivers (active drivers with approved applications who are online)
    $query = "SELECT 
                u.id as driver_id,
                u.full_name as driver_name,
                u.email,
                u.todanumber,
                u.status as user_status,
                da.status as application_status,
                da.vehicle_make,
                da.vehicle_model,
                da.plate_number,
                l.lat,
                l.lng,
                l.updated_at as last_location_update,
                TIMESTAMPDIFF(MINUTE, l.updated_at, NOW()) as minutes_since_update,
                COALESCE(AVG(f.rating), 0) as average_rating,
                COUNT(f.id) as total_ratings
              FROM users u
              JOIN driver_applications da ON u.id = da.user_id
              LEFT JOIN locations l ON u.id = l.user_id AND l.role = 'driver'
              LEFT JOIN feedback f ON u.id = f.driver_id
              WHERE u.role = 'driver' 
              AND u.status = 'active'
              AND da.status = 'approved'";
    
    $params = [];
    
    // Filter by TODA number if provided
    if (!empty($toda_number)) {
        $query .= " AND u.todanumber = ?";
        $params[] = $toda_number;
    }
    
    // Only include drivers who have updated their location in the last 30 minutes (considered online)
    $query .= " AND l.updated_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)";
    
    // Group by driver details for feedback aggregation
    $query .= " GROUP BY u.id, u.full_name, u.email, u.todanumber, u.status, 
                         da.status, da.vehicle_make, da.vehicle_model, da.plate_number, 
                         l.lat, l.lng, l.updated_at";
    
    // Order by most recently online first
    $query .= " ORDER BY l.updated_at DESC";
    
    // Apply limit
    $query .= " LIMIT ?";
    $params[] = $limit;
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the response
    $formatted_drivers = [];
    foreach ($drivers as $driver) {
        $formatted_drivers[] = [
            'id' => (int)$driver['driver_id'],
            'name' => $driver['driver_name'],
            'email' => $driver['email'],
            'toda_number' => $driver['todanumber'],
            'vehicle' => trim($driver['vehicle_make'] . ' ' . $driver['vehicle_model']),
            'plate_number' => $driver['plate_number'],
            'rating' => round((float)$driver['average_rating'], 1),
            'total_ratings' => (int)$driver['total_ratings'],
            'latitude' => (float)$driver['lat'],
            'longitude' => (float)$driver['lng'],
            'last_online' => $driver['last_location_update'],
            'minutes_since_update' => (int)$driver['minutes_since_update']
        ];
    }
    
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "message" => "Available drivers retrieved successfully",
        "drivers" => $formatted_drivers,
        "count" => count($formatted_drivers)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error retrieving available drivers: " . $e->getMessage()
    ]);
}
?>