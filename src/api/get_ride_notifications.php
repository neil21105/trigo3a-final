<?php
// Get real-time ride notifications for a driver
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
$last_check = isset($input['last_check']) ? strtotime($input['last_check']) : time() - 300; // Default to 5 minutes ago

if ($driver_id <= 0) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid driver ID."]);
    exit;
}

try {
    // Get recent ride requests assigned to this driver
    $query = "SELECT r.id, r.pickup_lat, r.pickup_lng, r.drop_lat, r.drop_lng, r.status, r.created_at,
                     u.full_name as passenger_name
              FROM rides r
              JOIN users u ON r.passenger_id = u.id
              WHERE r.driver_id = ? AND r.status IN ('accepted', 'in_transit')
              AND UNIX_TIMESTAMP(r.created_at) > ?
              ORDER BY r.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$driver_id, $last_check]);
    $rides = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        "success" => true,
        "notifications" => $rides,
        "timestamp" => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Error fetching notifications: " . $e->getMessage()]);
}
?>