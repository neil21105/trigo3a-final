<?php
// Admin Dashboard Statistics API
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

try {
    // Get total users by role
    $stmt = $db->prepare("SELECT role, COUNT(*) as count FROM users GROUP BY role");
    $stmt->execute();
    $users_by_role = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total drivers by status
    $stmt = $db->prepare("SELECT status, COUNT(*) as count FROM driver_applications GROUP BY status");
    $stmt->execute();
    $drivers_by_status = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total TODAs by status
    $stmt = $db->prepare("SELECT status, COUNT(*) as count FROM todas GROUP BY status");
    $stmt->execute();
    $todas_by_status = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent bookings (last 7 days)
    $stmt = $db->prepare("SELECT DATE(created_at) as date, COUNT(*) as count FROM bookings WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DATE(created_at) ORDER BY date");
    $stmt->execute();
    $recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total bookings
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM bookings");
    $stmt->execute();
    $total_bookings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get total revenue (assuming fare column exists)
    $stmt = $db->prepare("SELECT SUM(fare) as total_revenue FROM bookings WHERE status = 'completed'");
    $stmt->execute();
    $total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;
    
    // Format the response
    $response = [
        'users_by_role' => $users_by_role,
        'drivers_by_status' => $drivers_by_status,
        'todas_by_status' => $todas_by_status,
        'recent_bookings' => $recent_bookings,
        'total_bookings' => $total_bookings,
        'total_revenue' => floatval($total_revenue)
    ];
    
    http_response_code(200);
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Error fetching dashboard statistics: ' . $e->getMessage()]);
}
?>