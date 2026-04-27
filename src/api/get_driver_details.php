<?php
// Get driver details by ID
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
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
    // Get driver details
    $query = "SELECT id, full_name FROM users WHERE id = ? AND role = 'driver' LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$driver_id]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($driver) {
        echo json_encode([
            "success" => true,
            "driver" => [
                "id" => $driver['id'],
                "full_name" => $driver['full_name']
            ]
        ]);
    } else {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Driver not found."]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Error fetching driver details: " . $e->getMessage()]);
}
?>