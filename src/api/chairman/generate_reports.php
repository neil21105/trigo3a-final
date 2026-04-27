<?php
// Chairman Reports Generation API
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
        // Get report statistics
        try {
            $total_drivers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'driver'")->fetchColumn();
            $total_passengers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'passenger'")->fetchColumn();
            $total_rides = $db->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
            $completed_rides = $db->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();
            
            http_response_code(200);
            echo json_encode(array(
                "total_drivers" => (int)$total_drivers,
                "total_passengers" => (int)$total_passengers,
                "total_rides" => (int)$total_rides,
                "completed_rides" => (int)$completed_rides
            ));
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(array("message" => "Error fetching report statistics: " . $e->getMessage()));
        }
        break;
        
    case 'POST':
        // Generate a new report
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!isset($data->report_type) || !isset($data->date_range) || !isset($data->format)) {
                http_response_code(400);
                echo json_encode(array("message" => "Report type, date range, and format are required."));
                exit;
            }
            
            // In a real implementation, this would generate the actual report
            // For now, we'll just simulate the process
            
            // Generate a report ID
            $report_id = uniqid('report_');
            
            // Determine date range
            $start_date = null;
            $end_date = null;
            
            switch ($data->date_range) {
                case 'today':
                    $start_date = date('Y-m-d');
                    $end_date = date('Y-m-d');
                    break;
                case 'week':
                    $start_date = date('Y-m-d', strtotime('-7 days'));
                    $end_date = date('Y-m-d');
                    break;
                case 'month':
                    $start_date = date('Y-m-01');
                    $end_date = date('Y-m-t');
                    break;
                case 'quarter':
                    $quarter = ceil(date('n') / 3);
                    $start_date = date('Y') . '-' . sprintf('%02d', ($quarter - 1) * 3 + 1) . '-01';
                    $end_date = date('Y-m-t', strtotime($start_date . ' +2 months'));
                    break;
                case 'year':
                    $start_date = date('Y-01-01');
                    $end_date = date('Y-12-31');
                    break;
                case 'custom':
                    if (!isset($data->start_date) || !isset($data->end_date)) {
                        http_response_code(400);
                        echo json_encode(array("message" => "Start date and end date are required for custom range."));
                        exit;
                    }
                    $start_date = $data->start_date;
                    $end_date = $data->end_date;
                    break;
                default:
                    http_response_code(400);
                    echo json_encode(array("message" => "Invalid date range."));
                    exit;
            }
            
            // In a real implementation, this would generate the actual report file
            // For now, we'll just return a success message
            
            http_response_code(200);
            echo json_encode(array(
                "message" => "Report generation started successfully.",
                "report_id" => $report_id,
                "report_type" => $data->report_type,
                "format" => $data->format,
                "date_range" => $data->date_range,
                "start_date" => $start_date,
                "end_date" => $end_date
            ));
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(array("message" => "Error generating report: " . $e->getMessage()));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Method not allowed."));
        break;
}

?>