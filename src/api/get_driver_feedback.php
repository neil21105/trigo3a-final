<?php
// Get feedback for a specific driver
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->connect();
    
    // Get driver ID from query parameter
    $driver_id = isset($_GET['driver_id']) ? intval($_GET['driver_id']) : null;
    
    if (!$driver_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Driver ID required']);
        exit;
    }
    
    // Fetch feedback for this driver
    $query = "SELECT 
                f.rating,
                f.comment,
                f.created_at,
                u.full_name as passenger_name
              FROM feedback f
              JOIN users u ON f.passenger_id = u.id
              WHERE f.driver_id = ?
              ORDER BY f.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$driver_id]);
    $feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate average rating
    $total_rating = 0;
    $count = count($feedbacks);
    
    foreach ($feedbacks as $feedback) {
        $total_rating += $feedback['rating'];
    }
    
    $average_rating = $count > 0 ? round($total_rating / $count, 1) : 0;
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'average_rating' => $average_rating,
        'total_reviews' => $count,
        'feedbacks' => $feedbacks
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>