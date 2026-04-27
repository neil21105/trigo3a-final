<?php
// Handle file uploads for driver's license and passenger profile pictures
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Directory where uploaded files will be stored
$uploadDir = '../../uploads/';

// Create upload directory if it doesn't exist
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Check if file was uploaded
if (isset($_FILES['valid_id']) || isset($_FILES['passenger_profile_picture'])) {
    // Determine which file was uploaded
    if (isset($_FILES['valid_id'])) {
        $file = $_FILES['valid_id'];
        $fileType = 'driver_license';
    } else {
        $file = $_FILES['passenger_profile_picture'];
        $fileType = 'profile_picture';
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(array("message" => "File upload error."));
        return;
    }
    
    // Validate file type (only allow images)
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) {
        http_response_code(400);
        echo json_encode(array("message" => "Invalid file type. Only JPEG, PNG, and GIF files are allowed."));
        return;
    }
    
    // Validate file size (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(array("message" => "File size too large. Maximum file size is 5MB."));
        return;
    }
    
    // Generate unique filename
    $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newFilename = $fileType . '_' . uniqid() . '.' . $fileExtension;
    $uploadPath = $uploadDir . $newFilename;
    
    // Move uploaded file to destination
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        http_response_code(200);
        echo json_encode(array(
            "message" => "File uploaded successfully.",
            "filename" => $newFilename,
            "path" => $uploadPath
        ));
    } else {
        http_response_code(500);
        echo json_encode(array("message" => "Failed to move uploaded file."));
    }
} else {
    http_response_code(400);
    echo json_encode(array("message" => "No file provided."));
}
?>