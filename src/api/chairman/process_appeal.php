<?php
// API endpoint to process driver appeals (approve/reject)
header('Content-Type: application/json');

include_once '../../config/database.php';
include_once '../../middleware/auth.php';

// Require chairman role
requireRole('chairman');

try {
    $database = new Database();
    $db = $database->connect();

    // Get the posted data
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->appeal_id) || !isset($data->action)) {
        echo json_encode(['success' => false, 'message' => 'Appeal ID and action are required']);
        exit();
    }

    // Validate action
    if (!in_array($data->action, ['approve', 'reject'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid action. Must be "approve" or "reject"']);
        exit();
    }

    // Start transaction
    $db->beginTransaction();

    // Fetch appeal details
    $stmt = $db->prepare("SELECT id, driver_id, complaint_id, status FROM driver_appeals WHERE id = ?");
    $stmt->execute([$data->appeal_id]);
    $appeal = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$appeal) {
        echo json_encode(['success' => false, 'message' => 'Appeal not found']);
        exit();
    }

    if ($appeal['status'] !== 'pending') {
        echo json_encode(['success' => false, 'message' => 'Appeal has already been processed']);
        exit();
    }

    if ($data->action === 'approve') {
        // Approve the appeal - dismiss the complaint and update appeal status
        if ($appeal['complaint_id']) {
            $stmt = $db->prepare("UPDATE complaints SET status = 'dismissed' WHERE id = ?");
            $stmt->execute([$appeal['complaint_id']]);
        }
        
        // Update appeal status
        $stmt = $db->prepare("UPDATE driver_appeals SET status = 'approved' WHERE id = ?");
        $stmt->execute([$data->appeal_id]);
        
        $message = 'Appeal approved successfully. The complaint has been dismissed.';
    } else {
        // Reject the appeal - keep the complaint and update appeal status
        // Update appeal status
        $stmt = $db->prepare("UPDATE driver_appeals SET status = 'rejected' WHERE id = ?");
        $stmt->execute([$data->appeal_id]);
        
        $message = 'Appeal rejected successfully. The complaint will be processed normally.';
    }

    // Commit transaction
    $db->commit();

    echo json_encode(['success' => true, 'message' => $message]);

} catch (Exception $e) {
    // Rollback transaction on error
    $db->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error processing appeal: ' . $e->getMessage()]);
}
?>