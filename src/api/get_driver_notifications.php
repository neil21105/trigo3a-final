<?php
// Get driver notifications
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { $input = $_POST; }

$driver_id = isset($input['driver_id']) ? intval($input['driver_id']) : 0;

if ($driver_id <= 0) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid driver ID."]);
    exit;
}

try {
    // Get pending notifications for this driver
    $query = "SELECT id, ride_id, message, created_at 
              FROM driver_notifications 
              WHERE driver_id = ? AND status = 'pending' 
              ORDER BY created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$driver_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Mark notifications as read
    if (!empty($notifications)) {
        $updateQuery = "UPDATE driver_notifications SET status = 'read' WHERE driver_id = ? AND status = 'pending'";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->execute([$driver_id]);
    }
    
    echo json_encode([
        "success" => true,
        "notifications" => $notifications
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Error fetching notifications: " . $e->getMessage()]);
}
?>