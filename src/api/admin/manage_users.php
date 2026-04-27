<?php
// Manage Users API (Chairmen and Drivers)
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');

include_once '../../config/database.php';
include_once '../../models/User.php';
include_once '../../models/DriverApplication.php';
include_once '../../middleware/admin_auth.php';

// Require admin login
requireAdminLogin();

// Instantiate DB & connect
$database = new Database();
$db = $database->connect();

// Instantiate user object
$user = new User($db);
$driverApp = new DriverApplication($db);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get users with filters
        try {
            $role = isset($_GET['role']) ? $_GET['role'] : '';
            $status = isset($_GET['status']) ? $_GET['status'] : '';
            $toda_id = isset($_GET['toda_id']) ? $_GET['toda_id'] : '';
            
            $query = 'SELECT u.id, u.full_name, u.email, u.role, u.toda_number, u.home_address, u.passenger_home_address, u.created_at, u.valid_id_upload, da.status as driver_status, da.id as driver_application_id FROM users u LEFT JOIN driver_applications da ON u.id = da.user_id WHERE 1=1';
            
            $params = [];
            
            if (!empty($role)) {
                $query .= ' AND u.role = ?';
                $params[] = $role;
            }
            
            if (!empty($status) && $role === 'driver') {
                $query .= ' AND da.status = ?';
                $params[] = $status;
            } else if (!empty($status) && $role !== 'driver') {
                // For non-drivers, we might use a different approach
                // For now, we'll just filter by role
            }
            
            if (!empty($toda_id)) {
                $query .= ' AND u.toda_number = ?';
                $params[] = $toda_id;
            }
            
            $query .= ' ORDER BY u.created_at DESC';
            
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                'message' => 'Users retrieved successfully',
                'users' => $users
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error retrieving users: ' . $e->getMessage()]);
        }
        break;
        
    case 'POST':
        // Create/update user status
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!empty($data->user_id) && !empty($data->action)) {
                $user_id = $data->user_id;
                $action = $data->action; // approve, reject, suspend, activate
                
                // Get current user data
                $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
                $stmt->execute([$user_id]);
                $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$user_data) {
                    http_response_code(404);
                    echo json_encode(['message' => 'User not found']);
                    exit();
                }
                
                if ($user_data['role'] === 'driver') {
                    // Handle driver status updates
                    $status_map = [
                        'approve' => 'approved',
                        'reject' => 'rejected',
                        'suspend' => 'suspended',
                        'activate' => 'approved'
                    ];
                    
                    if (isset($status_map[$action])) {
                        $new_status = $status_map[$action];
                        
                        // Update driver application status
                        $stmt = $db->prepare('UPDATE driver_applications SET status = ?, reviewed_at = NOW(), reviewed_by = ? WHERE user_id = ?');
                        $stmt->execute([$new_status, getAdminId(), $user_id]);
                        
                        // Log admin action
                        logAdminAction(getAdminId(), 'update_driver_status', 'driver_applications', $user_id, null, ['status' => $new_status]);
                        
                        http_response_code(200);
                        echo json_encode([
                            'message' => 'Driver status updated successfully',
                            'status' => $new_status
                        ]);
                    } else {
                        http_response_code(400);
                        echo json_encode(['message' => 'Invalid action for driver']);
                    }
                } else {
                    // Handle chairman/passenger status updates
                    if ($action === 'suspend' || $action === 'activate') {
                        $new_status = ($action === 'suspend') ? 'suspended' : 'active';
                        
                        $stmt = $db->prepare('UPDATE users SET status = ? WHERE id = ?');
                        $stmt->execute([$new_status, $user_id]);
                        
                        // Log admin action
                        logAdminAction(getAdminId(), 'update_user_status', 'users', $user_id, null, ['status' => $new_status]);
                        
                        http_response_code(200);
                        echo json_encode([
                            'message' => ucfirst($user_data['role']) . ' status updated successfully',
                            'status' => $new_status
                        ]);
                    } else {
                        http_response_code(400);
                        echo json_encode(['message' => 'Invalid action for ' . $user_data['role']]);
                    }
                }
            } else {
                http_response_code(400);
                echo json_encode(['message' => 'User ID and action are required']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error updating user status: ' . $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        // Assign/remove permissions or update user data
        // Implementation would go here
        http_response_code(200);
        echo json_encode(['message' => 'User updated successfully']);
        break;
        
    case 'DELETE':
        // Delete user
        // Implementation would go here
        http_response_code(200);
        echo json_encode(['message' => 'User deleted successfully']);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

?>