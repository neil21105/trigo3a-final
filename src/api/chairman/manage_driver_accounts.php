<?php
// Chairman Driver Accounts Management API
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Include database and authentication
include_once '../../config/database.php';
include_once '../../middleware/auth.php';

// Check if user is logged in and is a chairman
if (!isset($logged_in_user_id) || $logged_in_user_role !== 'chairman') {
    http_response_code(401);
    echo json_encode(array("message" => "Unauthorized. Chairman access required."));
    exit;
}

// Instantiate database and connect
$database = new Database();
$db = $database->connect();

// Get the chairman's TODA number
$chairman_stmt = $db->prepare("SELECT todanumber FROM users WHERE id = ?");
$chairman_stmt->execute([$logged_in_user_id]);
$chairman = $chairman_stmt->fetch(PDO::FETCH_ASSOC);
$chairman_toda_number = $chairman['todanumber'];

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get all drivers for this chairman's TODA
        try {
            $stmt = $db->prepare("SELECT u.id, u.full_name, u.email, u.todanumber, u.status, u.created_at FROM users u WHERE u.role = 'driver' AND u.todanumber = ? ORDER BY u.created_at DESC");
            $stmt->execute([$chairman_toda_number]);
            $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode(array("drivers" => $drivers));
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(array("message" => "Error fetching drivers: " . $e->getMessage()));
        }
        break;
        
    case 'PUT':
        // Manage driver account (suspend, activate, delete)
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!isset($data->driver_id) || !isset($data->action)) {
                http_response_code(400);
                echo json_encode(array("message" => "Driver ID and action are required."));
                exit;
            }
            
            // Verify that the driver belongs to the chairman's TODA
            $verify_stmt = $db->prepare("SELECT id FROM users WHERE id = ? AND role = 'driver' AND todanumber = ?");
            $verify_stmt->execute([$data->driver_id, $chairman_toda_number]);
            
            if ($verify_stmt->rowCount() == 0) {
                http_response_code(404);
                echo json_encode(array("message" => "Driver not found or not under your TODA."));
                exit;
            }
            
            if ($data->action === 'suspend') {
                // Suspend driver account
                $stmt = $db->prepare("UPDATE users SET status = 'suspended' WHERE id = ? AND role = 'driver'");
                $result = $stmt->execute([$data->driver_id]);
                
                if ($stmt->rowCount() > 0) {
                    http_response_code(200);
                    echo json_encode(array("message" => "Driver account suspended successfully."));
                } else {
                    http_response_code(404);
                    echo json_encode(array("message" => "Driver not found."));
                }
            } elseif ($data->action === 'activate') {
                // Activate driver account
                $stmt = $db->prepare("UPDATE users SET status = 'active' WHERE id = ? AND role = 'driver'");
                $result = $stmt->execute([$data->driver_id]);
                
                if ($stmt->rowCount() > 0) {
                    http_response_code(200);
                    echo json_encode(array("message" => "Driver account activated successfully."));
                } else {
                    http_response_code(404);
                    echo json_encode(array("message" => "Driver not found."));
                }
            } elseif ($data->action === 'delete') {
                // Delete driver account
                $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role = 'driver'");
                $result = $stmt->execute([$data->driver_id]);
                
                if ($stmt->rowCount() > 0) {
                    http_response_code(200);
                    echo json_encode(array("message" => "Driver account deleted successfully."));
                } else {
                    http_response_code(404);
                    echo json_encode(array("message" => "Driver not found."));
                }
            } else {
                http_response_code(400);
                echo json_encode(array("message" => "Invalid action. Use 'suspend', 'activate', or 'delete'."));
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(array("message" => "Error managing driver account: " . $e->getMessage()));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Method not allowed."));
        break;
}
?>