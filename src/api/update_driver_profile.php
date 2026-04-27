<?php
// Update driver profile with document uploads
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

include_once '../config/database.php';
include_once '../middleware/auth.php';

// Check if user is logged in and is a driver
if (!isset($logged_in_user_id) || $logged_in_user_role !== 'driver') {
    http_response_code(401);
    echo json_encode(["message" => "Unauthorized"]);
    exit;
}

$database = new Database();
$db = $database->connect();

try {
    // Create upload directory if it doesn't exist
    $upload_dir = '../../uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Handle file uploads
    $uploaded_files = [];
    
    // Handle driver license front
    if (isset($_FILES['license_front']) && $_FILES['license_front']['error'] === UPLOAD_ERR_OK) {
        $file_extension = pathinfo($_FILES['license_front']['name'], PATHINFO_EXTENSION);
        $file_name = 'license_front_' . $logged_in_user_id . '_' . time() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['license_front']['tmp_name'], $target_path)) {
            $uploaded_files['driver_license_front'] = 'uploads/' . $file_name;
        }
    }
    
    // Handle driver license back
    if (isset($_FILES['license_back']) && $_FILES['license_back']['error'] === UPLOAD_ERR_OK) {
        $file_extension = pathinfo($_FILES['license_back']['name'], PATHINFO_EXTENSION);
        $file_name = 'license_back_' . $logged_in_user_id . '_' . time() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['license_back']['tmp_name'], $target_path)) {
            $uploaded_files['driver_license_back'] = 'uploads/' . $file_name;
        }
    }
    
    // Handle OR/CR document
    if (isset($_FILES['orcr_document']) && $_FILES['orcr_document']['error'] === UPLOAD_ERR_OK) {
        $file_extension = pathinfo($_FILES['orcr_document']['name'], PATHINFO_EXTENSION);
        $file_name = 'orcr_' . $logged_in_user_id . '_' . time() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['orcr_document']['tmp_name'], $target_path)) {
            $uploaded_files['or_cr_document'] = 'uploads/' . $file_name;
        }
    }
    
    // Handle vehicle photos
    if (isset($_FILES['vehicle_front']) && $_FILES['vehicle_front']['error'] === UPLOAD_ERR_OK) {
        $file_extension = pathinfo($_FILES['vehicle_front']['name'], PATHINFO_EXTENSION);
        $file_name = 'vehicle_front_' . $logged_in_user_id . '_' . time() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['vehicle_front']['tmp_name'], $target_path)) {
            $uploaded_files['vehicle_photo_front'] = 'uploads/' . $file_name;
        }
    }
    
    if (isset($_FILES['vehicle_back']) && $_FILES['vehicle_back']['error'] === UPLOAD_ERR_OK) {
        $file_extension = pathinfo($_FILES['vehicle_back']['name'], PATHINFO_EXTENSION);
        $file_name = 'vehicle_back_' . $logged_in_user_id . '_' . time() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['vehicle_back']['tmp_name'], $target_path)) {
            $uploaded_files['vehicle_photo_back'] = 'uploads/' . $file_name;
        }
    }
    
    if (isset($_FILES['vehicle_left']) && $_FILES['vehicle_left']['error'] === UPLOAD_ERR_OK) {
        $file_extension = pathinfo($_FILES['vehicle_left']['name'], PATHINFO_EXTENSION);
        $file_name = 'vehicle_left_' . $logged_in_user_id . '_' . time() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['vehicle_left']['tmp_name'], $target_path)) {
            $uploaded_files['vehicle_photo_left'] = 'uploads/' . $file_name;
        }
    }
    
    if (isset($_FILES['vehicle_right']) && $_FILES['vehicle_right']['error'] === UPLOAD_ERR_OK) {
        $file_extension = pathinfo($_FILES['vehicle_right']['name'], PATHINFO_EXTENSION);
        $file_name = 'vehicle_right_' . $logged_in_user_id . '_' . time() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['vehicle_right']['tmp_name'], $target_path)) {
            $uploaded_files['vehicle_photo_right'] = 'uploads/' . $file_name;
        }
    }
    
    // Update driver application
    $query = "UPDATE driver_applications SET ";
    $params = [];
    $fields = [];
    
    // Vehicle information
    if (isset($_POST['vehicle_make']) && !empty($_POST['vehicle_make'])) {
        $fields[] = "vehicle_make = ?";
        $params[] = trim($_POST['vehicle_make']);
    }
    
    if (isset($_POST['vehicle_model']) && !empty($_POST['vehicle_model'])) {
        $fields[] = "vehicle_model = ?";
        $params[] = trim($_POST['vehicle_model']);
    }
    
    if (isset($_POST['vehicle_year']) && !empty($_POST['vehicle_year'])) {
        $fields[] = "vehicle_year = ?";
        $params[] = intval($_POST['vehicle_year']);
    }
    
    if (isset($_POST['vehicle_color']) && !empty($_POST['vehicle_color'])) {
        $fields[] = "vehicle_color = ?";
        $params[] = trim($_POST['vehicle_color']);
    }
    
    if (isset($_POST['plate_number']) && !empty($_POST['plate_number'])) {
        $fields[] = "plate_number = ?";
        $params[] = trim($_POST['plate_number']);
    }
    
    // Driver license information
    if (isset($_POST['license_number']) && !empty($_POST['license_number'])) {
        $fields[] = "driver_license_number = ?";
        $params[] = trim($_POST['license_number']);
    }
    
    if (isset($_POST['license_expiry']) && !empty($_POST['license_expiry'])) {
        $fields[] = "driver_license_expiry = ?";
        $params[] = trim($_POST['license_expiry']);
    }
    
    // OR/CR information
    if (isset($_POST['orcr_number']) && !empty($_POST['orcr_number'])) {
        $fields[] = "or_cr_number = ?";
        $params[] = trim($_POST['orcr_number']);
    }
    
    if (isset($_POST['orcr_expiry']) && !empty($_POST['orcr_expiry'])) {
        $fields[] = "or_cr_expiry = ?";
        $params[] = trim($_POST['orcr_expiry']);
    }
    
    // Add uploaded files to update
    foreach ($uploaded_files as $field => $file_path) {
        $fields[] = "$field = ?";
        $params[] = $file_path;
    }
    
    // Add user ID to parameters
    $params[] = $logged_in_user_id;
    
    if (!empty($fields)) {
        $query .= implode(", ", $fields) . " WHERE user_id = ?";
        
        $stmt = $db->prepare($query);
        $result = $stmt->execute($params);
        
        if ($result) {
            http_response_code(200);
            echo json_encode(["success" => true, "message" => "Profile updated successfully"]);
        } else {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Error updating profile"]);
        }
    } else if (!empty($uploaded_files)) {
        // If only files were uploaded
        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Documents uploaded successfully"]);
    } else {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "No valid fields to update"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Error updating profile: " . $e->getMessage()]);
}
?>