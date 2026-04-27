<?php
// Edit Driver API for Chairman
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
    
    // Update driver record
    $update_query = "
        UPDATE drivers_record 
        SET full_name = ?, email = ?, home_address = ?, driver_license_number = ?, 
            driver_license_expiry = ?, vehicle_make = ?, vehicle_model = ?, 
            vehicle_year = ?, plate_number = ?, status = ?
        WHERE id = ?
    ";
    
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([
        htmlspecialchars(strip_tags($data->full_name)),
        htmlspecialchars(strip_tags($data->email)),
        htmlspecialchars(strip_tags($data->home_address)),
        htmlspecialchars(strip_tags($data->driver_license_number)),
        htmlspecialchars(strip_tags($data->driver_license_expiry)),
        htmlspecialchars(strip_tags($data->vehicle_make)),
        htmlspecialchars(strip_tags($data->vehicle_model)),
        intval($data->vehicle_year),
        htmlspecialchars(strip_tags($data->plate_number)),
        htmlspecialchars(strip_tags($data->status)),
        $driver_id
    ]);
    
    // Update user record if it exists
    if ($driver['user_id']) {
        $update_user_query = "
            UPDATE users 
            SET full_name = ?, email = ?, home_address = ?, 
                license_number = ?, license_expiry = ?, 
                vehicle_make = ?, vehicle_model = ?, 
                vehicle_year = ?, plate_number = ?, status = ?
            WHERE id = ?
        ";
        
        $update_user_stmt = $db->prepare($update_user_query);
        $update_user_stmt->execute([
            htmlspecialchars(strip_tags($data->full_name)),
            htmlspecialchars(strip_tags($data->email)),
            htmlspecialchars(strip_tags($data->home_address)),
            htmlspecialchars(strip_tags($data->driver_license_number)),
            htmlspecialchars(strip_tags($data->driver_license_expiry)),
            htmlspecialchars(strip_tags($data->vehicle_make)),
            htmlspecialchars(strip_tags($data->vehicle_model)),
            intval($data->vehicle_year),
            htmlspecialchars(strip_tags($data->plate_number)),
            htmlspecialchars(strip_tags($data->status)),
            $driver['user_id']
        ]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Driver updated successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error updating driver: ' . $e->getMessage()
    ]);
}
?>