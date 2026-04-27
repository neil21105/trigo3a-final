<?php
// Submit feedback for a booking
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

// Get request body
$input = json_decode(file_get_contents("php://input"), true);
if (!$input) {
    $input = $_POST;
}

// Required fields
$booking_id = isset($input['booking_id']) ? intval($input['booking_id']) : 0;
$passenger_id = isset($input['passenger_id']) ? intval($input['passenger_id']) : 0;
$driver_id = isset($input['driver_id']) ? intval($input['driver_id']) : 0;
$rating = isset($input['rating']) ? intval($input['rating']) : 0;
$comment = isset($input['comment']) ? trim($input['comment']) : '';

// Validate required fields
if (!$booking_id || !$passenger_id || !$driver_id || !$rating) {
    http_response_code(400);
    echo json_encode(["message" => "Missing required fields"]);
    exit;
}

// Validate rating range
if ($rating < 1 || $rating > 5) {
    http_response_code(400);
    echo json_encode(["message" => "Rating must be between 1 and 5"]);
    exit;
}

try {
    // Check if the booking exists and belongs to the passenger
    $checkQuery = "SELECT id, passenger_id, driver_id, status FROM bookings WHERE id = ? AND passenger_id = ? AND driver_id = ? AND status = 'completed'";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$booking_id, $passenger_id, $driver_id]);
    $booking = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        http_response_code(400);
        echo json_encode(["message" => "Invalid booking or booking not completed"]);
        exit;
    }
    
    // Check if feedback already exists for this booking
    $feedbackCheckQuery = "SELECT id FROM feedback WHERE booking_id = ?";
    $feedbackCheckStmt = $db->prepare($feedbackCheckQuery);
    $feedbackCheckStmt->execute([$booking_id]);
    
    if ($feedbackCheckStmt->fetch()) {
        http_response_code(400);
        echo json_encode(["message" => "Feedback already submitted for this booking"]);
        exit;
    }
    
    // Insert feedback
    $insertQuery = "INSERT INTO feedback (booking_id, passenger_id, driver_id, rating, comment) VALUES (?, ?, ?, ?, ?)";
    $insertStmt = $db->prepare($insertQuery);
    $insertStmt->execute([$booking_id, $passenger_id, $driver_id, $rating, $comment]);
    
    $feedback_id = $db->lastInsertId();
    
    http_response_code(201);
    echo json_encode([
        "message" => "Feedback submitted successfully",
        "feedback_id" => $feedback_id
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Error submitting feedback: " . $e->getMessage()]);
}
?>