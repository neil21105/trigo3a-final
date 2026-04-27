<?php
// Google OAuth login verification
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->connect();

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) {
    $input = $_POST;
}

$email = isset($input['email']) ? trim($input['email']) : '';

if (!$email) {
    http_response_code(400);
    echo json_encode(["message" => "Email is required."]);
    exit;
}

// Check if user with this email exists in the database (auto-detect role)
$query = "SELECT id, email, role, full_name FROM users WHERE email = ? LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    echo json_encode(["message" => "No account found with this email. Please register first."]);
    exit;
}

// Start session and clear old data
session_start();
session_destroy();
session_start();

// Set user data with consistent naming
$_SESSION['user_id'] = $user['id'];
$_SESSION['email'] = $user['email'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role'] = $user['role'];

// Return redirect URL based on role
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

// Set HTTP 200 success status
http_response_code(200);
echo json_encode([
    "message" => "Login successful with Google.",
    "redirect_url" => getRedirectUrl($user['role'])
]);
?>