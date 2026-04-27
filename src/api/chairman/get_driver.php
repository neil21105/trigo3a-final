<?php
// Get Driver API for Chairman
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

include_once '../../config/database.php';
include_once '../../middleware/auth.php';

// Require chairman login
requireRole('chairman');

// Get database connection
$database = new Database();
$db = $database->connect();

try {
    // Get driver ID from query parameter
    $driver_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if (!$driver_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Driver ID is required']);
        exit();
    }
    
    // Verify that the driver belongs to this chairman and their TODA
    $stmt = $db->prepare("
        SELECT * 
        FROM drivers_record 
        WHERE id = ? AND chairman_id = ?
    ");
    $stmt->execute([$driver_id, $logged_in_user_id]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$driver) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Driver not found or access denied']);
        exit();
    }
    
    echo json_encode([
        'success' => true,
        'driver' => $driver
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching driver: ' . $e->getMessage()
    ]);
}
?>