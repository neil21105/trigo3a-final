<?php
// API endpoint to submit a driver appeal
header('Content-Type: application/json');

include_once 'config/database.php';
include_once 'middleware/auth.php';

try {
    $database = new Database();
    $db = $database->connect();

    // Get the posted data
    $data = json_decode(file_get_contents("php://input"));

    // Validate required fields
    if (!isset($data->driver_id) || !isset($data->reason) || empty($data->reason)) {
        echo json_encode(['success' => false, 'message' => 'Driver ID and reason are required']);
        exit();
    }

    // Validate that the driver exists and is a driver
    $stmt = $db->prepare("SELECT id, role FROM users WHERE id = ? AND role = 'driver'");
    $stmt->execute([$data->driver_id]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$driver) {
        echo json_encode(['success' => false, 'message' => 'Invalid driver']);
        exit();
    }

    // Validate complaint ID if provided
    $complaint_id = null;
    if (isset($data->complaint_id) && !empty($data->complaint_id)) {
        // Check if the complaint belongs to this driver
        $stmt = $db->prepare("SELECT id FROM complaints WHERE id = ? AND user_id = ?");
        $stmt->execute([$data->complaint_id, $data->driver_id]);
        $complaint = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($complaint) {
            $complaint_id = $data->complaint_id;
        }
    }

    // Insert the appeal
    $stmt = $db->prepare("
        INSERT INTO driver_appeals (driver_id, complaint_id, reason, status, created_at) 
        VALUES (?, ?, ?, 'pending', NOW())
    ");
    
    $stmt->execute([$data->driver_id, $complaint_id, $data->reason]);

    $appeal_id = $db->lastInsertId();

    echo json_encode(['success' => true, 'message' => 'Appeal submitted successfully', 'appeal_id' => $appeal_id]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error submitting appeal: ' . $e->getMessage()]);
}
?>