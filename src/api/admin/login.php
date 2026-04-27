<?php
// Admin Login API
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');

include_once '../../config/database.php';
include_once '../../models/Admin.php';

// Instantiate DB & connect
$database = new Database();
$db = $database->connect();

// Instantiate admin object
$admin = new Admin($db);

// Get raw posted data
$data = json_decode(file_get_contents("php://input"));

if (!empty($data->email) && !empty($data->password)) {
    $admin->email = $data->email;
    
    // Get admin by email
    $admin_data = $admin->getAdminByEmail();
    
    if ($admin_data && password_verify($data->password, $admin_data['password'])) {
        if ($admin_data['status'] === 'active') {
            // Check if session is already started
            if (session_status() == PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['admin_id'] = $admin_data['id'];
            $_SESSION['admin_email'] = $admin_data['email'];
            $_SESSION['admin_name'] = $admin_data['full_name'];
            $_SESSION['admin_role'] = $admin_data['role'];
            
            http_response_code(200);
            echo json_encode([
                'message' => 'Login successful',
                'admin_id' => $admin_data['id'],
                'email' => $admin_data['email'],
                'full_name' => $admin_data['full_name'],
                'role' => $admin_data['role']
            ]);
        } else {
            http_response_code(401);
            echo json_encode(['message' => 'Account is suspended. Please contact super admin.']);
        }
    } else {
        http_response_code(401);
        echo json_encode(['message' => 'Invalid email or password']);
    }
} else {
    http_response_code(400);
    echo json_encode(['message' => 'Email and password are required']);
}
?>