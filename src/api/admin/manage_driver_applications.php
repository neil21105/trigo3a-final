<?php
// Manage Driver Applications API
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');

include_once '../../config/database.php';
include_once '../../models/DriverApplication.php';
include_once '../../models/User.php';
include_once '../../middleware/admin_auth.php';

// Require admin login
requireAdminLogin();

// Instantiate DB & connect
$database = new Database();
$db = $database->connect();

// Instantiate driver application object
$driverApp = new DriverApplication($db);
$user = new User($db);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get driver applications with filters
        try {
            $status = isset($_GET['status']) ? $_GET['status'] : '';
            $toda_id = isset($_GET['toda_id']) ? $_GET['toda_id'] : '';
            
            $query = 'SELECT da.*, u.full_name, u.email, u.toda_number, t.name as toda_name FROM driver_applications da 
                      JOIN users u ON da.user_id = u.id 
                      LEFT JOIN todas t ON da.toda_id = t.id 
                      WHERE 1=1';
            
            $params = [];
            
            if (!empty($status)) {
                $query .= ' AND da.status = ?';
                $params[] = $status;
            }
            
            if (!empty($toda_id)) {
                $query .= ' AND da.toda_id = ?';
                $params[] = $toda_id;
            }
            
            $query .= ' ORDER BY da.submitted_at DESC';
            
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                'message' => 'Driver applications retrieved successfully',
                'applications' => $applications
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error retrieving driver applications: ' . $e->getMessage()]);
        }
        break;
        
    case 'POST':
        // Review driver application
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!empty($data->application_id) && !empty($data->action)) {
                $application_id = $data->application_id;
                $action = $data->action; // approve, reject
                $remarks = isset($data->remarks) ? $data->remarks : '';
                
                // Get current application data
                $stmt = $db->prepare('SELECT * FROM driver_applications WHERE id = ?');
                $stmt->execute([$application_id]);
                $application_data = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$application_data) {
                    http_response_code(404);
                    echo json_encode(['message' => 'Driver application not found']);
                    exit();
                }
                
                $status_map = [
                    'approve' => 'approved',
                    'reject' => 'rejected'
                ];
                
                if (isset($status_map[$action])) {
                    $new_status = $status_map[$action];
                    
                    // Update driver application status
                    $stmt = $db->prepare('UPDATE driver_applications SET status = ?, remarks = ?, reviewed_at = NOW(), reviewed_by = ? WHERE id = ?');
                    $stmt->execute([$new_status, $remarks, getAdminId(), $application_id]);
                    
                    // If approved, also update user role to active driver
                    if ($new_status === 'approved') {
                        $stmt = $db->prepare('UPDATE users SET status = ? WHERE id = ?');
                        $stmt->execute(['active', $application_data['user_id']]);
                    }
                    
                    // Log admin action
                    logAdminAction(getAdminId(), 'review_driver_application', 'driver_applications', $application_id, null, [
                        'status' => $new_status,
                        'remarks' => $remarks
                    ]);
                    
                    http_response_code(200);
                    echo json_encode([
                        'message' => 'Driver application reviewed successfully',
                        'status' => $new_status
                    ]);
                } else {
                    http_response_code(400);
                    echo json_encode(['message' => 'Invalid action']);
                }
            } else {
                http_response_code(400);
                echo json_encode(['message' => 'Application ID and action are required']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error reviewing driver application: ' . $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        // Update driver application (e.g., suspend/activate driver)
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!empty($data->application_id) && !empty($data->action)) {
                $application_id = $data->application_id;
                $action = $data->action; // suspend, activate
                
                // Get current application data
                $stmt = $db->prepare('SELECT * FROM driver_applications WHERE id = ?');
                $stmt->execute([$application_id]);
                $application_data = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$application_data) {
                    http_response_code(404);
                    echo json_encode(['message' => 'Driver application not found']);
                    exit();
                }
                
                $status_map = [
                    'suspend' => 'suspended',
                    'activate' => 'approved'
                ];
                
                if (isset($status_map[$action])) {
                    $new_status = $status_map[$action];
                    
                    // Update driver application status
                    $stmt = $db->prepare('UPDATE driver_applications SET status = ?, reviewed_at = NOW(), reviewed_by = ? WHERE id = ?');
                    $stmt->execute([$new_status, getAdminId(), $application_id]);
                    
                    // Also update user status
                    $stmt = $db->prepare('UPDATE users SET status = ? WHERE id = ?');
                    $user_status = ($new_status === 'suspended') ? 'suspended' : 'active';
                    $stmt->execute([$user_status, $application_data['user_id']]);
                    
                    // Log admin action
                    logAdminAction(getAdminId(), 'update_driver_status', 'driver_applications', $application_id, null, ['status' => $new_status]);
                    
                    http_response_code(200);
                    echo json_encode([
                        'message' => 'Driver status updated successfully',
                        'status' => $new_status
                    ]);
                } else {
                    http_response_code(400);
                    echo json_encode(['message' => 'Invalid action']);
                }
            } else {
                http_response_code(400);
                echo json_encode(['message' => 'Application ID and action are required']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error updating driver status: ' . $e->getMessage()]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

?>