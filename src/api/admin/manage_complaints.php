<?php
// Manage Complaints API
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');

include_once '../../config/database.php';
include_once '../../models/User.php';
include_once '../../middleware/admin_auth.php';

// Require admin login
requireAdminLogin();

// Instantiate DB & connect
$database = new Database();
$db = $database->connect();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get complaints with filters
        try {
            $status = isset($_GET['status']) ? $_GET['status'] : '';
            $category = isset($_GET['category']) ? $_GET['category'] : '';
            $user_id = isset($_GET['user_id']) ? $_GET['user_id'] : '';
            
            $query = 'SELECT c.*, u.full_name as user_name, b.id as booking_id FROM complaints c LEFT JOIN users u ON c.user_id = u.id LEFT JOIN bookings b ON c.booking_id = b.id WHERE 1=1';
            
            $params = [];
            
            if (!empty($status)) {
                $query .= ' AND c.status = ?';
                $params[] = $status;
            }
            
            if (!empty($category)) {
                $query .= ' AND c.category = ?';
                $params[] = $category;
            }
            
            if (!empty($user_id)) {
                $query .= ' AND c.user_id = ?';
                $params[] = $user_id;
            }
            
            $query .= ' ORDER BY c.created_at DESC';
            
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                'message' => 'Complaints retrieved successfully',
                'complaints' => $complaints
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error retrieving complaints: ' . $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        // Update complaint status
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!empty($data->complaint_id) && !empty($data->status)) {
                $complaint_id = $data->complaint_id;
                $status = $data->status; // pending, resolved, dismissed
                $remarks = isset($data->remarks) ? $data->remarks : '';
                
                // Validate status
                $valid_statuses = ['pending', 'resolved', 'dismissed'];
                if (!in_array($status, $valid_statuses)) {
                    http_response_code(400);
                    echo json_encode(['message' => 'Invalid status']);
                    exit();
                }
                
                // Update complaint status
                $stmt = $db->prepare('UPDATE complaints SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
                $result = $stmt->execute([$status, $complaint_id]);
                
                if ($result) {
                    // Log admin action
                    logAdminAction(getAdminId(), 'update_complaint_status', 'complaints', $complaint_id, null, [
                        'status' => $status,
                        'remarks' => $remarks
                    ]);
                    
                    http_response_code(200);
                    echo json_encode([
                        'message' => 'Complaint status updated successfully',
                        'status' => $status
                    ]);
                } else {
                    http_response_code(500);
                    echo json_encode(['message' => 'Error updating complaint status']);
                }
            } else {
                http_response_code(400);
                echo json_encode(['message' => 'Complaint ID and status are required']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error updating complaint status: ' . $e->getMessage()]);
        }
        break;
        
    case 'DELETE':
        // Delete complaint
        try {
            $complaint_id = isset($_GET['id']) ? $_GET['id'] : '';
            
            if (!empty($complaint_id)) {
                $stmt = $db->prepare('DELETE FROM complaints WHERE id = ?');
                $result = $stmt->execute([$complaint_id]);
                
                if ($result) {
                    // Log admin action
                    logAdminAction(getAdminId(), 'delete_complaint', 'complaints', $complaint_id);
                    
                    http_response_code(200);
                    echo json_encode(['message' => 'Complaint deleted successfully']);
                } else {
                    http_response_code(500);
                    echo json_encode(['message' => 'Error deleting complaint']);
                }
            } else {
                http_response_code(400);
                echo json_encode(['message' => 'Complaint ID is required']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error deleting complaint: ' . $e->getMessage()]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

?>