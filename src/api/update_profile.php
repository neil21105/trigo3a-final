<?php
// Update user profile
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

include_once '../config/database.php';
include_once '../middleware/auth.php';

// Check if user is logged in
if (!isset($logged_in_user_id)) {
    http_response_code(401);
    echo json_encode(["message" => "Unauthorized"]);
    exit;
}

// Check if user is a chairman (chairmen cannot update their profiles)
if ($logged_in_user_role === 'chairman') {
    http_response_code(403);
    echo json_encode(["message" => "Chairman profiles cannot be edited"]);
    exit;
}

$database = new Database();
$db = $database->connect();

// Get request body
$input = json_decode(file_get_contents("php://input"), true);
if (!$input) {
    $input = $_POST;
}

try {
    // Handle file upload if present
    $profile_picture_path = null;
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../public/assets/uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
        $file_name = 'profile_' . $logged_in_user_id . '_' . time() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_path)) {
            $profile_picture_path = 'assets/uploads/' . $file_name;
        }
    }
    
    // Update user profile based on role
    $query = "UPDATE users SET ";
    $params = [];
    $fields = [];
    
    // Common fields for all users
    if (isset($input['full_name'])) {
        $fields[] = "full_name = ?";
        $params[] = trim($input['full_name']);
    }
    
    // Profile picture
    if ($profile_picture_path) {
        $fields[] = "profile_picture = ?";
        $params[] = $profile_picture_path;
    }
    
    // Role-specific fields
    if (isset($input['home_address'])) {
        $fields[] = "home_address = ?";
        $params[] = trim($input['home_address']);
    }
    
    // Add user ID to parameters
    $params[] = $logged_in_user_id;
    
    if (!empty($fields)) {
        $query .= implode(", ", $fields) . " WHERE id = ?";
        
        $stmt = $db->prepare($query);
        $result = $stmt->execute($params);
        
        if ($result) {
            http_response_code(200);
            echo json_encode(["message" => "Profile updated successfully"]);
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Error updating profile"]);
        }
    } else {
        http_response_code(400);
        echo json_encode(["message" => "No valid fields to update"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Error updating profile: " . $e->getMessage()]);
}
?>