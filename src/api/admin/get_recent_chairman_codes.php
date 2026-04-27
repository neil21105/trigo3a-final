<?php
// Required headers
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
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

// Get recent chairman invitation codes with status information
$query = "SELECT 
            cic.code,
            cic.is_used,
            cic.created_at,
            cic.expires_at,
            cic.used_at,
            u.full_name as used_by,
            CASE 
                WHEN cic.is_used = 1 THEN 'Used'
                WHEN cic.expires_at < NOW() THEN 'Expired'
                ELSE 'Available'
            END as status
          FROM chairman_invitation_codes cic
          LEFT JOIN users u ON cic.used_by_user_id = u.id
          ORDER BY cic.created_at DESC 
          LIMIT 20";

$stmt = $db->prepare($query);
$stmt->execute();

$codes = array();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $codes[] = $row;
}

http_response_code(200);
echo json_encode(array("codes" => $codes));
?>