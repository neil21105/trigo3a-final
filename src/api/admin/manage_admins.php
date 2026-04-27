<?php
// Manage Admins API
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');

include_once '../../config/database.php';
include_once '../../models/Admin.php';
include_once '../../middleware/admin_auth.php';

// Require admin login
requireAdminLogin();

// Require super admin for create/update/delete operations
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET') {
    requireSuperAdmin();
}

// Instantiate DB & connect
$database = new Database();
$db = $database->connect();

// Instantiate admin object
$admin = new Admin($db);

switch ($method) {
    case 'GET':
        // Get all admins
        try {
            $stmt = $admin->getAllAdmins();
            $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode(['admins' => $admins]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error fetching admins: ' . $e->getMessage()]);
        }
        break;
        
    case 'POST':
        // Create new admin
        $data = json_decode(file_get_contents("php://input"));
        
        if (!empty($data->full_name) && !empty($data->email) && !empty($data->password) && !empty($data->role)) {
            // Validate email
            if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                echo json_encode(['message' => 'Invalid email format']);
                exit;
            }
            
            // Check if email already exists
            $admin->email = $data->email;
            if ($admin->emailExists()) {
                http_response_code(400);
                echo json_encode(['message' => 'Email already exists']);
                exit;
            }
            
            // Validate password
            if (!$admin->validatePassword($data->password)) {
                http_response_code(400);
                echo json_encode(['message' => 'Password must be at least 8 characters and contain uppercase, lowercase, and number']);
                exit;
            }
            
            // Set admin properties
            $admin->full_name = $data->full_name;
            $admin->role = $data->role;
            $admin->status = $data->status ?? 'active';
            $admin->password = password_hash($data->password, PASSWORD_DEFAULT);
            
            // Create admin
            if ($admin->register()) {
                // Log the action
                logAdminAction(getAdminId(), 'CREATE_ADMIN', 'admins', $db->lastInsertId(), null, [
                    'full_name' => $data->full_name,
                    'email' => $data->email,
                    'role' => $data->role,
                    'status' => $data->status ?? 'active'
                ]);
                
                http_response_code(201);
                echo json_encode(['message' => 'Admin created successfully']);
            } else {
                http_response_code(500);
                echo json_encode(['message' => 'Error creating admin']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Full name, email, password, and role are required']);
        }
        break;
        
    case 'PUT':
        // Update admin status
        $data = json_decode(file_get_contents("php://input"));
        
        if (!empty($data->id) && !empty($data->status)) {
            if (in_array($data->status, ['active', 'suspended'])) {
                if ($admin->updateStatus($data->id, $data->status)) {
                    // Log the action
                    logAdminAction(getAdminId(), 'UPDATE_ADMIN_STATUS', 'admins', $data->id, null, [
                        'status' => $data->status
                    ]);
                    
                    http_response_code(200);
                    echo json_encode(['message' => 'Admin status updated successfully']);
                } else {
                    http_response_code(500);
                    echo json_encode(['message' => 'Error updating admin status']);
                }
            } else {
                http_response_code(400);
                echo json_encode(['message' => 'Invalid status. Must be active or suspended']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Admin ID and status are required']);
        }
        break;
        
    case 'DELETE':
        // Delete admin - not implemented for security reasons
        http_response_code(405);
        echo json_encode(['message' => 'Delete admin not allowed. Use suspend instead.']);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}
?>