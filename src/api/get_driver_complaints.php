<?php
// API endpoint to get complaints for a specific driver
header('Content-Type: application/json');

include_once 'config/database.php';
include_once 'middleware/auth.php';

try {
    $database = new Database();
    $db = $database->connect();

    // Get driver ID from query parameter
    $driver_id = isset($_GET['driver_id']) ? intval($_GET['driver_id']) : 0;

    if (!$driver_id) {
        echo json_encode(['success' => false, 'message' => 'Driver ID is required']);
        exit();
    }

    // Fetch complaints for this driver
    $stmt = $db->prepare("
        SELECT id, category, description, created_at 
        FROM complaints 
        WHERE user_id = ? 
        ORDER BY created_at DESC
    ");
    
    $stmt->execute([$driver_id]);
    $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'complaints' => $complaints]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>