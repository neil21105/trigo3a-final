<?php
// Update Driver Status API for Chairman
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
    
    if (!isset($data->driver_id) || !isset($data->action)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Driver ID and action are required']);
        exit();
    }
    
    $driver_id = intval($data->driver_id);
    $action = $data->action;
    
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
    
    // Determine new status based on action
    $new_status = '';
    $message = '';
    
    switch ($action) {
        case 'approve':
            $new_status = 'active';
            $message = 'Driver approved successfully';
            break;
        case 'suspend':
            $new_status = 'suspended';
            $message = 'Driver suspended successfully';
            break;
        case 'activate':
            $new_status = 'active';
            $message = 'Driver activated successfully';
            break;
        case 'retire':
            $new_status = 'retired';
            $message = 'Driver retired successfully';
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit();
    }
    
    // Update driver record status
    $update_stmt = $db->prepare("UPDATE drivers_record SET status = ? WHERE id = ?");
    $update_stmt->execute([$new_status, $driver_id]);
    
    // Update user record status if it exists
    if ($driver['user_id']) {
        $update_user_stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
        $update_user_stmt->execute([$new_status, $driver['user_id']]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error updating driver status: ' . $e->getMessage()
    ]);
}
?>