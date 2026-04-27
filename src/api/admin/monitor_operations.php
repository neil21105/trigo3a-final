<?php
// Monitor Operations API
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');

include_once '../../config/database.php';
include_once '../../middleware/admin_auth.php';

// Require admin login
requireAdminLogin();

// Instantiate DB & connect
$database = new Database();
$db = $database->connect();

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    http_response_code(405);
    echo json_encode(['message' => 'Method not allowed']);
    exit();
}

// Get filters
$toda_id = isset($_GET['toda_id']) ? $_GET['toda_id'] : '';
$route_id = isset($_GET['route_id']) ? $_GET['route_id'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

try {
    // Get active drivers
    $active_drivers_query = "
        SELECT 
            u.id as driver_id,
            u.full_name as driver_name,
            u.email,
            t.name as toda_name,
            da.vehicle_make,
            da.vehicle_model,
            da.plate_number,
            u.last_location_lat,
            u.last_location_lng,
            u.last_location_update
        FROM users u
        JOIN driver_applications da ON u.id = da.user_id
        LEFT JOIN todas t ON da.toda_id = t.id
        WHERE u.role = 'driver' 
        AND u.status = 'active'
        AND da.status = 'approved'
    ";
    
    $active_drivers_params = [];
    
    if (!empty($toda_id)) {
        $active_drivers_query .= " AND da.toda_id = ?";
        $active_drivers_params[] = $toda_id;
    }
    
    $active_drivers_query .= " ORDER BY u.full_name";
    
    $stmt = $db->prepare($active_drivers_query);
    $stmt->execute($active_drivers_params);
    $active_drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get idle drivers (drivers without recent bookings)
    $idle_drivers_query = "
        SELECT 
            u.id as driver_id,
            u.full_name as driver_name,
            u.email,
            t.name as toda_name,
            da.vehicle_make,
            da.vehicle_model,
            da.plate_number
        FROM users u
        JOIN driver_applications da ON u.id = da.user_id
        LEFT JOIN todas t ON da.toda_id = t.id
        WHERE u.role = 'driver' 
        AND u.status = 'active'
        AND da.status = 'approved'
        AND (
            u.id NOT IN (
                SELECT DISTINCT driver_id 
                FROM bookings 
                WHERE status IN ('pending', 'accepted', 'in_progress')
            ) OR u.id IS NULL
        )
    ";
    
    $idle_drivers_params = [];
    
    if (!empty($toda_id)) {
        $idle_drivers_query .= " AND da.toda_id = ?";
        $idle_drivers_params[] = $toda_id;
    }
    
    $idle_drivers_query .= " ORDER BY u.full_name";
    
    $stmt = $db->prepare($idle_drivers_query);
    $stmt->execute($idle_drivers_params);
    $idle_drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent bookings
    $bookings_query = "
        SELECT 
            b.id,
            b.pickup_location,
            b.dropoff_location,
            b.status,
            b.fare,
            b.created_at,
            p.full_name as passenger_name,
            d.full_name as driver_name,
            t.name as toda_name
        FROM bookings b
        JOIN users p ON b.passenger_id = p.id
        LEFT JOIN users d ON b.driver_id = d.id
        LEFT JOIN driver_applications da ON d.id = da.user_id
        LEFT JOIN todas t ON da.toda_id = t.id
        WHERE 1=1
    ";
    
    $bookings_params = [];
    
    if (!empty($toda_id)) {
        $bookings_query .= " AND da.toda_id = ?";
        $bookings_params[] = $toda_id;
    }
    
    if (!empty($route_id)) {
        // Assuming route filtering would be implemented here
    }
    
    if (!empty($date_from)) {
        $bookings_query .= " AND b.created_at >= ?";
        $bookings_params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $bookings_query .= " AND b.created_at <= ?";
        $bookings_params[] = $date_to;
    }
    
    $bookings_query .= " ORDER BY b.created_at DESC LIMIT 50";
    
    $stmt = $db->prepare($bookings_query);
    $stmt->execute($bookings_params);
    $recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get system statistics
    $stats_query = "
        SELECT 
            (SELECT COUNT(*) FROM users WHERE role = 'driver' AND status = 'active') as active_drivers,
            (SELECT COUNT(*) FROM users WHERE role = 'driver' AND status = 'suspended') as suspended_drivers,
            (SELECT COUNT(*) FROM users WHERE role = 'chairman' AND status = 'active') as active_chairmen,
            (SELECT COUNT(*) FROM users WHERE role = 'passenger' AND status = 'active') as active_passengers,
            (SELECT COUNT(*) FROM bookings WHERE status IN ('pending', 'accepted', 'in_progress')) as active_bookings,
            (SELECT COUNT(*) FROM bookings WHERE status = 'completed') as completed_bookings,
            (SELECT COUNT(*) FROM bookings WHERE status = 'cancelled') as cancelled_bookings
    ";
    
    $stmt = $db->prepare($stats_query);
    $stmt->execute();
    $system_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    http_response_code(200);
    echo json_encode([
        'message' => 'Operations data retrieved successfully',
        'statistics' => $system_stats,
        'active_drivers' => $active_drivers,
        'idle_drivers' => $idle_drivers,
        'recent_bookings' => $recent_bookings
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Error retrieving operations data: ' . $e->getMessage()]);
}

?>