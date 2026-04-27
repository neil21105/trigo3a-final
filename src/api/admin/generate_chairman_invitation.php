<?php
// Required headers
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Include database and admin model
include_once '../../config/database.php';
include_once '../../models/Admin.php';

// Include admin authentication middleware
include_once '../../middleware/admin_auth.php';

// Start session to access session variables
session_start();

// Validate admin authentication
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(array("message" => "Unauthorized. Admin access required."));
    return;
}

// Get the logged in admin ID
$logged_in_admin_id = $_SESSION['admin_id'];

// Instantiate database and connect
$database = new Database();
$db = $database->connect();

// Instantiate admin object
$admin = new Admin($db);

// Get posted data
$data = json_decode(file_get_contents("php://input"));

// Get count of codes to generate (default to 1)
$count = isset($data->count) ? (int)$data->count : 1;

// Validate count
if ($count < 1 || $count > 10) {
    http_response_code(400);
    echo json_encode(array("message" => "Count must be between 1 and 10."));
    return;
}

// Generate invitation codes
$codes = array();
try {
    for ($i = 0; $i < $count; $i++) {
        // Generate a unique invitation code
        $invitation_code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 12));
        
        // Insert the invitation code into the database with 24-hour expiration
        $query = "INSERT INTO chairman_invitation_codes (code, created_by_admin_id, expires_at) VALUES (:code, :admin_id, DATE_ADD(NOW(), INTERVAL 24 HOUR))";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(':code', $invitation_code);
        $stmt->bindParam(':admin_id', $logged_in_admin_id);
        
        if ($stmt->execute()) {
            $codes[] = $invitation_code;
        } else {
            throw new Exception("Failed to generate code");
        }
    }
    
    if ($count == 1) {
        http_response_code(201);
        echo json_encode(array("message" => "Invitation code generated successfully.", "code" => $codes[0]));
    } else {
        http_response_code(201);
        echo json_encode(array("message" => "$count invitation codes generated successfully.", "codes" => $codes));
    }
} catch (Exception $e) {
    http_response_code(503);
    echo json_encode(array("message" => "Unable to generate invitation code(s)."));
}
?>