<?php
// Get user profile information including profile picture
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { $input = $_POST; }

$user_id = isset($input['user_id']) ? intval($input['user_id']) : 0;

if ($user_id <= 0) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid user ID."]);
    exit;
}

try {
    // Get user profile information
    $query = "SELECT id, full_name, profile_picture FROM users WHERE id = ? LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        // Return relative path to profile picture
        $profile_picture_url = null;
        if (!empty($user['profile_picture'])) {
            $profile_picture_url = '../..' . $user['profile_picture'];
        }
        
        echo json_encode([
            "success" => true,
            "user" => [
                "id" => $user['id'],
                "full_name" => $user['full_name'],
                "profile_picture" => $profile_picture_url
            ]
        ]);
    } else {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "User not found."]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Error fetching user profile: " . $e->getMessage()]);
}
?>