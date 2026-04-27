<?php
// Required headers
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Include database and user model
include_once '../config/database.php';
include_once '../models/User.php';

// Instantiate database and connect
$database = new Database();
$db = $database->connect();

// Instantiate user object
$user = new User($db);

// Get posted data
$rawInput = file_get_contents("php://input");
$data = json_decode($rawInput);

// Fallback to form-encoded POST if JSON is missing
if (!$data) {
    $data = (object) [
        'email' => isset($_POST['email']) ? $_POST['email'] : null,
        'password' => isset($_POST['password']) ? $_POST['password'] : null,
        'role' => isset($_POST['role']) ? $_POST['role'] : null,
    ];
}

// Normalize/trim inputs
$data->email = isset($data->email) ? trim($data->email) : null;
$data->password = isset($data->password) ? trim($data->password) : null;
$data->role = isset($data->role) ? trim($data->role) : null;

// Check if email and password are provided
if (!empty($data->email) && !empty($data->password) && !empty($data->role)) {
    // Set user property values
    $user->email = $data->email;
    $user->role = $data->role;
    
    // Check if user exists and verify password
    if ($user->emailExists()) {
        // Get user data
        $user_data = $user->getUserByEmail();
        
        // Verify password
        if (password_verify($data->password, $user_data['password'])) {
            // Check if role matches
            if ($user_data['role'] === $data->role) {
                // Start session and clear old data for security
                session_start();
                session_destroy();
                session_start();
                
                // Store user data with consistent naming
                $_SESSION['user_id'] = $user_data['id'];
                $_SESSION['full_name'] = $user_data['full_name'];
                $_SESSION['email'] = $user_data['email'];
                $_SESSION['role'] = $user_data['role'];
                
                http_response_code(200);
                echo json_encode(array(
                    "message" => "Login successful.",
                    "user" => array(
                        "id" => $user_data['id'],
                        "full_name" => $user_data['full_name'],
                        "email" => $user_data['email'],
                        "role" => $user_data['role']
                    ),
                    "redirect_url" => getRedirectUrl($user_data['role'])
                ));
            } else {
                http_response_code(400);
                echo json_encode(array("message" => "Role mismatch. Please select the correct role."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Invalid email or password."));
        }
    } else {
        http_response_code(400);
        echo json_encode(array("message" => "Invalid email or password."));
    }
} else {
    // Incomplete data
    http_response_code(400);
    echo json_encode(array("message" => "Unable to login. Please provide email, password, and role."));
}

// Function to determine redirect URL based on user role
function getRedirectUrl($role) {
    switch ($role) {
        case 'passenger':
            return '../public/passenger/dashboard.php';
        case 'driver':
            return '../public/driver/driver_home.php';
        case 'chairman':
            return '../public/chairman/chairman_home.php';
        default:
            return '../public/index.php';
    }
}
?>