<?php
// Manage TODAs API
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');

include_once '../../config/database.php';
include_once '../../models/Toda.php';
include_once '../../middleware/admin_auth.php';

// Require admin login
requireAdminLogin();

// Instantiate DB & connect
$database = new Database();
$db = $database->connect();

// Instantiate TODA object
$toda = new Toda($db);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get all TODAs or specific Toda by ID
        try {
            if (isset($_GET['id'])) {
                // Get specific Toda
                $toda_data = $toda->getById($_GET['id']);
                if ($toda_data) {
                    http_response_code(200);
                    echo json_encode($toda_data);
                } else {
                    http_response_code(404);
                    echo json_encode(['message' => 'TODA not found']);
                }
            } else if (isset($_GET['status']) && $_GET['status'] === 'pending') {
                // Get pending TODAs
                $stmt = $toda->getPending();
                $todas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                http_response_code(200);
                echo json_encode(['todas' => $todas]);
            } else {
                // Get all TODAs
                $stmt = $toda->getAll();
                $todas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                http_response_code(200);
                echo json_encode(['todas' => $todas]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error fetching TODAs: ' . $e->getMessage()]);
        }
        break;
        
    case 'POST':
        // Create new Toda
        $data = json_decode(file_get_contents("php://input"));
        
        if (!empty($data->name)) {
            // Set Toda properties
            $toda->name = $data->name;
            $toda->address = $data->address ?? ''; // Store barangay in address field
            $toda->contact_number = $data->contact_number ?? '';
            $toda->email = $data->email ?? '';
            $toda->status = $data->status ?? 'pending';
            
            // Create Toda
            if ($toda->create()) {
                $toda_id = $db->lastInsertId();
                
                // Log the action
                logAdminAction(getAdminId(), 'CREATE_TODA', 'todas', $toda_id, null, [
                    'name' => $data->name,
                    'status' => $data->status ?? 'pending'
                ]);
                
                http_response_code(201);
                echo json_encode(['message' => 'TODA created successfully', 'toda_id' => $toda_id]);
            } else {
                http_response_code(500);
                echo json_encode(['message' => 'Error creating TODA']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'TODA name is required']);
        }
        break;
        
    case 'PUT':
        // Update Toda or update status
        $data = json_decode(file_get_contents("php://input"));
        
        if (!empty($data->id)) {
            if (isset($data->status)) {
                // Update Toda status
                if (in_array($data->status, ['pending', 'approved', 'rejected'])) {
                    // Get current Toda data for logging
                    $current_toda = $toda->getById($data->id);
                    
                    if ($toda->updateStatus($data->id, $data->status)) {
                        // Log the action
                        logAdminAction(getAdminId(), 'UPDATE_TODA_STATUS', 'todas', $data->id, $current_toda, [
                            'status' => $data->status
                        ]);
                        
                        http_response_code(200);
                        echo json_encode(['message' => 'TODA status updated successfully']);
                    } else {
                        http_response_code(500);
                        echo json_encode(['message' => 'Error updating TODA status']);
                    }
                } else {
                    http_response_code(400);
                    echo json_encode(['message' => 'Invalid status. Must be pending, approved, or rejected']);
                }
            } else {
                // Update Toda details
                if (!empty($data->name)) {
                    // Get current Toda data for logging
                    $current_toda = $toda->getById($data->id);
                    
                    // Set Toda properties
                    $toda->name = $data->name;
                    $toda->address = $data->address ?? ''; // Store barangay in address field
                    $toda->contact_number = $data->contact_number ?? '';
                    $toda->email = $data->email ?? '';
                    $toda->status = $data->status ?? $current_toda['status'];
                    
                    if ($toda->update($data->id)) {
                        // Log the action
                        logAdminAction(getAdminId(), 'UPDATE_TODA', 'todas', $data->id, $current_toda, [
                            'name' => $data->name,
                            'address' => $data->address ?? '',
                            'contact_number' => $data->contact_number ?? '',
                            'email' => $data->email ?? '',
                            'status' => $data->status ?? $current_toda['status']
                        ]);
                        
                        http_response_code(200);
                        echo json_encode(['message' => 'TODA updated successfully']);
                    } else {
                        http_response_code(500);
                        echo json_encode(['message' => 'Error updating TODA']);
                    }
                } else {
                    http_response_code(400);
                    echo json_encode(['message' => 'TODA name is required']);
                }
            }
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'TODA ID is required']);
        }
        break;
        
    case 'DELETE':
        // Delete Toda
        $data = json_decode(file_get_contents("php://input"));
        
        if (!empty($data->id)) {
            // Get current Toda data for logging
            $current_toda = $toda->getById($data->id);
            
            if ($toda->delete($data->id)) {
                // Log the action
                logAdminAction(getAdminId(), 'DELETE_TODA', 'todas', $data->id, $current_toda, null);
                
                http_response_code(200);
                echo json_encode(['message' => 'TODA deleted successfully']);
            } else {
                http_response_code(500);
                echo json_encode(['message' => 'Error deleting TODA']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'TODA ID is required']);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}
?>