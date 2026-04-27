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
        'full_name' => isset($_POST['full_name']) ? $_POST['full_name'] : null,
        'email' => isset($_POST['email']) ? $_POST['email'] : null,
        'password' => isset($_POST['password']) ? $_POST['password'] : null,
        'role' => isset($_POST['role']) ? $_POST['role'] : null,
        'toda_number' => isset($_POST['toda_number']) ? $_POST['toda_number'] : null,
        'home_address' => isset($_POST['home_address']) ? $_POST['home_address'] : null,
        'passenger_home_address' => isset($_POST['passenger_home_address']) ? $_POST['passenger_home_address'] : null,
        'invitation_code' => isset($_POST['invitation_code']) ? $_POST['invitation_code'] : null,
    ];
}

// Normalize/trim inputs
$data->full_name = isset($data->full_name) ? trim($data->full_name) : null;
$data->email = isset($data->email) ? trim($data->email) : null;
$data->password = isset($data->password) ? trim($data->password) : null;
$data->role = isset($data->role) ? trim($data->role) : null;
$data->toda_number = isset($data->toda_number) ? trim($data->toda_number) : null;
$data->home_address = isset($data->home_address) ? trim($data->home_address) : null;
$data->passenger_home_address = isset($data->passenger_home_address) ? trim($data->passenger_home_address) : null;
$data->invitation_code = isset($data->invitation_code) ? trim($data->invitation_code) : null;

// For passengers, TODA number is not required
$isPassenger = !empty($data->role) && $data->role === 'passenger';

if (
    !empty($data->full_name) &&
    !empty($data->email) &&
    !empty($data->password) &&
    !empty($data->role) &&
    ($isPassenger || !empty($data->toda_number)) // TODA number not required for passengers
) {
    // Set user property values
    $user->full_name = $data->full_name;
    $user->email = $data->email;
    $user->role = $data->role;
    $user->toda_number = $isPassenger ? null : $data->toda_number; // Set to null for passengers
    
    // Set default status
    if ($user->role == 'driver') {
        $user->status = 'pending'; // Drivers need approval
    } else {
        $user->status = 'active'; // Other roles are active by default
    }

    // Validate password
    if (!$user->validatePassword($data->password)) {
        http_response_code(400);
        echo json_encode(array("message" => "Password must be at least 6 characters and contain both letters and special characters."));
        return;
    }

    // Hash password
    $user->password = password_hash($data->password, PASSWORD_DEFAULT);

    // Validate role-specific fields
    if ($user->role == 'passenger') {
        if (empty($data->passenger_home_address)) {
            http_response_code(400);
            echo json_encode(array("message" => "Please select your barangay."));
            return;
        }
        $user->passenger_home_address = $data->passenger_home_address;
        $user->passenger_profile_picture = isset($data->passenger_profile_picture) ? $data->passenger_profile_picture : null;
    } else if ($user->role == 'driver') {
        if (empty($data->home_address)) {
            http_response_code(400);
            echo json_encode(array("message" => "Please select your barangay."));
            return;
        }

        $user->home_address = $data->home_address;
        // For valid_id_upload, we'll handle file upload separately
        $user->valid_id_upload = isset($data->valid_id_upload) ? $data->valid_id_upload : null;
    } else if ($user->role == 'chairman') {
        if (empty($data->invitation_code)) {
            http_response_code(400);
            echo json_encode(array("message" => "Invitation code is required for chairman."));
            return;
        }
        
        // Validate invitation code - check if it's valid, not used, and not expired
        $query = "SELECT id FROM chairman_invitation_codes WHERE code = :code AND is_used = 0 AND expires_at > NOW() LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':code', $data->invitation_code);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            // Check if the code exists but is either used or expired
            $checkQuery = "SELECT is_used, expires_at FROM chairman_invitation_codes WHERE code = :code LIMIT 1";
            $checkStmt = $db->prepare($checkQuery);
            $checkStmt->bindParam(':code', $data->invitation_code);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() > 0) {
                $codeData = $checkStmt->fetch(PDO::FETCH_ASSOC);
                if ($codeData['is_used'] == 1) {
                    http_response_code(400);
                    echo json_encode(array("message" => "Invitation code has already been used."));
                    return;
                } else {
                    http_response_code(400);
                    echo json_encode(array("message" => "Invitation code has expired."));
                    return;
                }
            } else {
                http_response_code(400);
                echo json_encode(array("message" => "Invalid invitation code."));
                return;
            }
        }
        
        $user->invitation_code = $data->invitation_code;
    }

    // Check if email already exists
    if ($user->emailExists()) {
        http_response_code(400);
        echo json_encode(array("message" => "Email already exists."));
        return;
    }

    // Create the user
    if ($user->register()) {
        // If this is a chairman registration, mark the invitation code as used
        if ($user->role == 'chairman') {
            // First, get the user ID of the newly created user
            $newUserQuery = "SELECT id FROM users WHERE email = :email LIMIT 1";
            $newUserStmt = $db->prepare($newUserQuery);
            $newUserStmt->bindParam(':email', $user->email);
            $newUserStmt->execute();
            $newUserRow = $newUserStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($newUserRow) {
                $newUserId = $newUserRow['id'];
                
                // Update the invitation code record
                $updateQuery = "UPDATE chairman_invitation_codes SET is_used = 1, used_by_user_id = :user_id, used_at = NOW() WHERE code = :code";
                $updateStmt = $db->prepare($updateQuery);
                $updateStmt->bindParam(':user_id', $newUserId);
                $updateStmt->bindParam(':code', $user->invitation_code);
                $updateStmt->execute();
            }
        }
        
        // Send verification email
        $user->sendVerificationEmail();
        http_response_code(201);
        echo json_encode(array("message" => "User registered successfully. A verification link has been sent to your email."));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to register user."));
    }
} else {
    // Incomplete data
    http_response_code(400);
    echo json_encode(array("message" => "Unable to register user. Data is incomplete."));
}
?>