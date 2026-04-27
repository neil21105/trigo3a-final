<?php
// Chairman Fare Matrix Management API
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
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

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get current fare settings
        try {
            $stmt = $db->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('base_fare', 'fare_per_km', 'max_booking_distance')");
            $stmt->execute();
            $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            http_response_code(200);
            echo json_encode(array(
                "base_fare" => $settings['base_fare'] ?? '15.00',
                "fare_per_km" => $settings['fare_per_km'] ?? '10.00',
                "max_booking_distance" => $settings['max_booking_distance'] ?? '5.00'
            ));
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(array("message" => "Error fetching fare settings: " . $e->getMessage()));
        }
        break;
        
    case 'PUT':
        // Update fare settings
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!isset($data->base_fare) || !isset($data->fare_per_km) || !isset($data->max_booking_distance)) {
                http_response_code(400);
                echo json_encode(array("message" => "Base fare, fare per km, and max booking distance are required."));
                exit;
            }
            
            // Validate data
            if (!is_numeric($data->base_fare) || !is_numeric($data->fare_per_km) || !is_numeric($data->max_booking_distance)) {
                http_response_code(400);
                echo json_encode(array("message" => "All fare values must be numeric."));
                exit;
            }
            
            // Update settings
            $settings = [
                ['base_fare', $data->base_fare],
                ['fare_per_km', $data->fare_per_km],
                ['max_booking_distance', $data->max_booking_distance]
            ];
            
            foreach ($settings as $setting) {
                $stmt = $db->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$setting[0], $setting[1], $setting[1]]);
            }
            
            http_response_code(200);
            echo json_encode(array("message" => "Fare settings updated successfully."));
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(array("message" => "Error updating fare settings: " . $e->getMessage()));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Method not allowed."));
        break;
}

?>