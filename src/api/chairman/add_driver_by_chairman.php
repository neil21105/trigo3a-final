<?php
// Chairman Add Driver API
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Include database and authentication
include_once '../../config/database.php';
include_once '../../middleware/auth.php';

// Check if user is logged in and is a chairman
if (!isset($logged_in_user_id) || $logged_in_user_role !== 'chairman') {
    http_response_code(401);
    echo json_encode(array("message" => "Unauthorized. Chairman access required."));
    exit;
}

// Instantiate database and connect
$database = new Database();
$db = $database->connect();

// Get the chairman's TODA number
$chairman_stmt = $db->prepare("SELECT todanumber FROM users WHERE id = ?");
$chairman_stmt->execute([$logged_in_user_id]);
$chairman = $chairman_stmt->fetch(PDO::FETCH_ASSOC);

if (!$chairman) {
    http_response_code(400);
    echo json_encode(array("message" => "Chairman not found."));
    exit;
}

$chairman_toda_number = $chairman['todanumber'];

// Get posted data
$data = json_decode(file_get_contents("php://input"));

// Check if all required fields are provided
if (
    !isset($data->full_name) || 
    !isset($data->email) || 
    !isset($data->home_address) ||
    !isset($data->driver_license_number) ||
    !isset($data->driver_license_expiry) ||
    !isset($data->vehicle_make) ||
    !isset($data->vehicle_model) ||
    !isset($data->vehicle_year) ||
    !isset($data->plate_number)
) {
    http_response_code(400);
    echo json_encode(array("message" => "All fields are required."));
    exit;
}

// Sanitize input data
$full_name = htmlspecialchars(strip_tags($data->full_name));
$email = htmlspecialchars(strip_tags($data->email));
$home_address = htmlspecialchars(strip_tags($data->home_address));
$driver_license_number = htmlspecialchars(strip_tags($data->driver_license_number));
$driver_license_expiry = htmlspecialchars(strip_tags($data->driver_license_expiry));
$vehicle_make = htmlspecialchars(strip_tags($data->vehicle_make));
$vehicle_model = htmlspecialchars(strip_tags($data->vehicle_model));
$vehicle_year = htmlspecialchars(strip_tags($data->vehicle_year));
$plate_number = htmlspecialchars(strip_tags($data->plate_number));

try {
    // Begin transaction
    $db->beginTransaction();
    
    // Check if email already exists in users table
    $check_user_stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $check_user_stmt->execute([$email]);
    $existing_user = $check_user_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_user) {
        // User already exists, get the user_id
        $user_id = $existing_user['id'];
        
        // Update the existing user record with driver information if needed
        $update_user_stmt = $db->prepare("UPDATE users SET role = 'driver', todanumber = ?, home_address = ?, status = 'pending' WHERE id = ?");
        $update_user_stmt->execute([$chairman_toda_number, $home_address, $user_id]);
    } else {
        // User doesn't exist, create new user record
        $password_hash = password_hash('default_password', PASSWORD_DEFAULT); // Default password
        
        $user_query = "INSERT INTO users (full_name, email, password, role, todanumber, home_address, status, created_at) VALUES (?, ?, ?, 'driver', ?, ?, 'pending', NOW())";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->execute([
            $full_name,
            $email,
            $password_hash,
            $chairman_toda_number,
            $home_address
        ]);
        
        $user_id = $db->lastInsertId();
    }
    
    // Insert into drivers_record table (this table allows duplicate emails now)
    $record_query = "INSERT INTO drivers_record (chairman_id, full_name, email, home_address, driver_license_number, driver_license_expiry, vehicle_make, vehicle_model, vehicle_year, plate_number, toda_number, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
    $record_stmt = $db->prepare($record_query);
    $record_stmt->execute([
        $logged_in_user_id,
        $full_name,
        $email,
        $home_address,
        $driver_license_number,
        $driver_license_expiry,
        $vehicle_make,
        $vehicle_model,
        $vehicle_year,
        $plate_number,
        $chairman_toda_number
    ]);
    
    // Commit transaction
    $db->commit();
    
    http_response_code(201);
    echo json_encode(array(
        "message" => "Driver added successfully.",
        "driver_id" => $user_id
    ));
    
} catch (Exception $e) {
    // Rollback transaction on error
    $db->rollback();
    
    http_response_code(500);
    echo json_encode(array(
        "message" => "Unable to add driver.",
        "error" => $e->getMessage()
    ));
}
?>