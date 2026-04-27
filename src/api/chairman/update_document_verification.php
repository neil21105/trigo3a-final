<?php
// API endpoint to update document verification status for a driver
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

    if (!isset($data->driver_id) || !isset($data->status)) {
        echo json_encode(['success' => false, 'message' => 'Driver ID and status are required']);
        exit();
    }

    // Validate status
    if (!in_array($data->status, ['verified', 'flagged'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid status. Must be "verified" or "flagged"']);
        exit();
    }

    // Check if driver exists and has a driver application
    $stmt = $db->prepare("
        SELECT da.id 
        FROM users u 
        LEFT JOIN driver_applications da ON u.id = da.user_id 
        WHERE u.id = ? AND u.role = 'driver'
    ");
    $stmt->execute([$data->driver_id]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$application || !$application['id']) {
        echo json_encode(['success' => false, 'message' => 'Driver application not found']);
        exit();
    }

    // Update document verification status
    // Note: We're not setting verified_by due to foreign key constraint issues
    // The chairman who verified will be identified by the session
    $stmt = $db->prepare("
        UPDATE driver_applications 
        SET document_verified = ?, verified_at = NOW()
        WHERE id = ?
    ");
    
    $stmt->execute([$data->status, $application['id']]);

    $message = $data->status === 'verified' 
        ? 'Driver documents verified successfully' 
        : 'Driver documents flagged for review';

    echo json_encode(['success' => true, 'message' => $message]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error updating document verification: ' . $e->getMessage()]);
}
?>