<?php
// API endpoint to get detailed appeal information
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

    if (!isset($data->appeal_id)) {
        echo json_encode(['success' => false, 'message' => 'Appeal ID is required']);
        exit();
    }

    // Fetch appeal details with driver and complaint information
    $stmt = $db->prepare("
        SELECT 
            da.id as appeal_id,
            da.reason as appeal_reason,
            da.created_at as appeal_date,
            u.id as driver_id,
            u.full_name as driver_full_name,
            u.email as driver_email,
            u.todanumber as driver_todanumber,
            c.id as complaint_id,
            c.category as complaint_category,
            c.description as complaint_description,
            c.created_at as complaint_date
        FROM driver_appeals da
        JOIN users u ON da.driver_id = u.id
        LEFT JOIN complaints c ON da.complaint_id = c.id
        WHERE da.id = ?
    ");
    
    $stmt->execute([$data->appeal_id]);
    $appeal = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$appeal) {
        echo json_encode(['success' => false, 'message' => 'Appeal not found']);
        exit();
    }

    // Format the response
    $response = [
        'success' => true,
        'driver' => [
            'id' => $appeal['driver_id'],
            'full_name' => $appeal['driver_full_name'],
            'email' => $appeal['driver_email'],
            'todanumber' => $appeal['driver_todanumber']
        ],
        'complaint' => [
            'id' => $appeal['complaint_id'],
            'category' => $appeal['complaint_category'],
            'description' => $appeal['complaint_description'],
            'created_at' => $appeal['complaint_date']
        ],
        'appeal' => [
            'id' => $appeal['appeal_id'],
            'reason' => $appeal['appeal_reason'],
            'created_at' => $appeal['appeal_date']
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>