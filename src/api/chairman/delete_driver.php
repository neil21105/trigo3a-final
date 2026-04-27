<?php
// Delete Driver API for Chairman
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

include_once '../../config/database.php';
include_once '../../middleware/auth.php';

// Require chairman login
requireRole('chairman');

// Get database connection
$database = new Database();
$db = $database->connect();

try {
    // Get posted data
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->driver_id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Driver ID is required']);
        exit();
    }
    
    $driver_id = intval($data->driver_id);
    
    // Verify that the driver belongs to this chairman and their TODA
    $stmt = $db->prepare("
        SELECT dr.*, u.id as user_id 
        FROM drivers_record dr 
        LEFT JOIN users u ON dr.email = u.email 
        WHERE dr.id = ? AND dr.chairman_id = ?
    ");
    $stmt->execute([$driver_id, $logged_in_user_id]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$driver) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Driver not found or access denied']);
        exit();
    }
    
    // Begin transaction
    $db->beginTransaction();
    
    // Delete from drivers_record table
    $delete_record_stmt = $db->prepare("DELETE FROM drivers_record WHERE id = ?");
    $delete_record_stmt->execute([$driver_id]);
    
    // Delete from users table if it exists and no other records reference it
    if ($driver['user_id']) {
        // Check if this user has any other records in drivers_record
        $check_stmt = $db->prepare("SELECT COUNT(*) FROM drivers_record WHERE email = ?");
        $check_stmt->execute([$driver['email']]);
        $count = $check_stmt->fetchColumn();
        
        // Only delete user if no other driver records reference this email
        if ($count == 0) {
            $delete_user_stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $delete_user_stmt->execute([$driver['user_id']]);
        }
    }
    
    // Commit transaction
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Driver deleted successfully'
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $db->rollback();
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error deleting driver: ' . $e->getMessage()
    ]);
}
?>