<?php
// Update ride status
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { $input = $_POST; }

$ride_id = isset($input['ride_id']) ? intval($input['ride_id']) : 0;
$driver_id = isset($input['driver_id']) ? intval($input['driver_id']) : 0;
$status = isset($input['status']) ? trim($input['status']) : '';
$location_lat = isset($input['location_lat']) ? floatval($input['location_lat']) : null;
$location_lng = isset($input['location_lng']) ? floatval($input['location_lng']) : null;

if ($ride_id <= 0 || $driver_id <= 0 || !$status) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid input data."]);
    exit;
}

// Validate status
$valid_statuses = ['pending', 'accepted', 'in_transit', 'completed', 'cancelled'];
if (!in_array($status, $valid_statuses)) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid status value."]);
    exit;
}

try {
    // Check if ride exists and belongs to driver
    $checkQuery = "SELECT id, driver_id, status FROM rides WHERE id = ? LIMIT 1";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$ride_id]);
    $ride = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$ride) {
        http_response_code(404);
        echo json_encode(["message" => "Ride not found."]);
        exit;
    }
    
    // Authorization checks:
    // For accepting a ride: ride must be pending and driver_id should be NULL or 0
    // For completing a ride: driver must own the ride
    // For cancelling a ride: either driver owns the ride or it's a special case
    if ($status === 'accepted') {
        // Allow driver to accept ride if it's currently pending and not assigned to anyone
        if ($ride['status'] !== 'pending') {
            http_response_code(403);
            echo json_encode(["message" => "This ride is not available for acceptance. Status: {$ride['status']}"]);
            exit;
        }
        
        // Check if driver_id is already assigned (handle various NULL representations)
        $driverIdValue = $ride['driver_id'];
        $isAssigned = !($driverIdValue === null || $driverIdValue === '' || $driverIdValue === 0 || $driverIdValue === '0');
        
        if ($isAssigned) {
            http_response_code(403);
            echo json_encode(["message" => "This ride is already assigned to another driver."]);
            exit;
        }
        
        // Driver can accept this ride, proceed
    } else if ($status === 'completed') {
        // Only the assigned driver can complete the ride
        if ($ride['driver_id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(["message" => "You are not authorized to complete this ride."]);
            exit;
        }
    } else if ($status === 'cancelled') {
        // For now, allow cancellation (this might need more specific rules)
    } else {
        // For other status changes, driver must own the ride
        if ($ride['driver_id'] != $driver_id) {
            http_response_code(403);
            echo json_encode(["message" => "You are not authorized to update this ride."]);
            exit;
        }
    }
    
    // Update ride status
    $updateFields = "status = ?";
    $updateParams = [$status];

    // Add timestamp fields based on status
    if ($status === 'accepted') {
        $updateFields .= ", accepted_at = CURRENT_TIMESTAMP, driver_id = ?";
        $updateParams[] = $driver_id;
    } elseif ($status === 'completed') {
        $updateFields .= ", completed_at = CURRENT_TIMESTAMP";
    }

    // Add location if provided
    if ($location_lat !== null && $location_lng !== null) {
        $updateFields .= ", pickup_lat = ?, pickup_lng = ?";
        $updateParams[] = $location_lat;
        $updateParams[] = $location_lng;
    }

    $updateParams[] = $ride_id;

    $updateQuery = "UPDATE rides SET $updateFields WHERE id = ?";
    $updateStmt = $db->prepare($updateQuery);
    $result = $updateStmt->execute($updateParams);
    
    if ($result) {
        echo json_encode([
            "success" => true,
            "message" => "Ride status updated successfully.",
            "ride_id" => $ride_id,
            "status" => $status
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Failed to update ride status."]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Error updating ride status: " . $e->getMessage()]);
}
?>