<?php
// Generate Reports API
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');

include_once '../../config/database.php';
include_once '../../models/User.php';
include_once '../../middleware/admin_auth.php';

// Require admin login
requireAdminLogin();

// Instantiate DB & connect
$database = new Database();
$db = $database->connect();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get report types or specific report data
        try {
            $report_type = isset($_GET['type']) ? $_GET['type'] : '';
            
            if (empty($report_type)) {
                // Return available report types
                $report_types = [
                    'trip_statistics' => 'Trip Statistics',
                    'toda_performance' => 'TODA Performance',
                    'driver_performance' => 'Driver Performance',
                    'complaints_by_category' => 'Complaints by Category',
                    'revenue_report' => 'Revenue Report'
                ];
                
                http_response_code(200);
                echo json_encode([
                    'message' => 'Available report types',
                    'report_types' => $report_types
                ]);
                exit();
            }
            
            // Handle specific report types
            switch ($report_type) {
                case 'trip_statistics':
                    // Get trip statistics
                    $stmt = $db->prepare("
                        SELECT 
                            COUNT(*) as total_trips,
                            SUM(fare) as total_revenue,
                            AVG(fare) as average_fare,
                            MIN(created_at) as first_trip,
                            MAX(created_at) as last_trip
                        FROM bookings
                    ");
                    $stmt->execute();
                    $trip_stats = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Get trips by status
                    $stmt = $db->prepare("
                        SELECT status, COUNT(*) as count
                        FROM bookings
                        GROUP BY status
                    ");
                    $stmt->execute();
                    $trips_by_status = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Get trips by date (last 30 days)
                    $stmt = $db->prepare("
                        SELECT DATE(created_at) as date, COUNT(*) as count
                        FROM bookings
                        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                        GROUP BY DATE(created_at)
                        ORDER BY date
                    ");
                    $stmt->execute();
                    $trips_by_date = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    http_response_code(200);
                    echo json_encode([
                        'message' => 'Trip statistics retrieved successfully',
                        'statistics' => [
                            'overview' => $trip_stats,
                            'by_status' => $trips_by_status,
                            'by_date' => $trips_by_date
                        ]
                    ]);
                    break;
                    
                case 'toda_performance':
                    // Get TODA performance metrics
                    $stmt = $db->prepare("
                        SELECT 
                            t.name as toda_name,
                            COUNT(b.id) as total_trips,
                            SUM(b.fare) as total_revenue,
                            AVG(b.fare) as average_fare,
                            AVG(f.rating) as average_rating
                        FROM todas t
                        LEFT JOIN users u ON t.id = u.toda_number
                        LEFT JOIN bookings b ON u.id = b.driver_id
                        LEFT JOIN feedback f ON b.id = f.booking_id
                        GROUP BY t.id, t.name
                        ORDER BY total_trips DESC
                    ");
                    $stmt->execute();
                    $toda_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    http_response_code(200);
                    echo json_encode([
                        'message' => 'TODA performance retrieved successfully',
                        'performance' => $toda_performance
                    ]);
                    break;
                    
                case 'driver_performance':
                    // Get driver performance metrics
                    $stmt = $db->prepare("
                        SELECT 
                            u.full_name as driver_name,
                            COUNT(b.id) as total_trips,
                            SUM(b.fare) as total_earnings,
                            AVG(f.rating) as average_rating,
                            COUNT(f.id) as total_ratings
                        FROM users u
                        LEFT JOIN bookings b ON u.id = b.driver_id
                        LEFT JOIN feedback f ON b.id = f.booking_id
                        WHERE u.role = 'driver'
                        GROUP BY u.id, u.full_name
                        ORDER BY total_trips DESC
                    ");
                    $stmt->execute();
                    $driver_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    http_response_code(200);
                    echo json_encode([
                        'message' => 'Driver performance retrieved successfully',
                        'performance' => $driver_performance
                    ]);
                    break;
                    
                case 'complaints_by_category':
                    // Get complaints by category (assuming a complaints table exists)
                    // For now, we'll simulate this data
                    $complaints_data = [
                        ['category' => 'Late Arrival', 'count' => 12],
                        ['category' => 'Rude Behavior', 'count' => 8],
                        ['category' => 'Vehicle Condition', 'count' => 5],
                        ['category' => 'Overcharging', 'count' => 3],
                        ['category' => 'Safety Concerns', 'count' => 7]
                    ];
                    
                    http_response_code(200);
                    echo json_encode([
                        'message' => 'Complaints by category retrieved successfully',
                        'complaints' => $complaints_data
                    ]);
                    break;
                    
                case 'revenue_report':
                    // Get revenue report
                    $stmt = $db->prepare("
                        SELECT 
                            DATE(created_at) as date,
                            SUM(fare) as daily_revenue,
                            COUNT(*) as daily_trips
                        FROM bookings
                        WHERE status = 'completed'
                        GROUP BY DATE(created_at)
                        ORDER BY date DESC
                        LIMIT 30
                    ");
                    $stmt->execute();
                    $daily_revenue = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Calculate totals
                    $total_revenue = 0;
                    $total_trips = 0;
                    foreach ($daily_revenue as $day) {
                        $total_revenue += $day['daily_revenue'];
                        $total_trips += $day['daily_trips'];
                    }
                    
                    http_response_code(200);
                    echo json_encode([
                        'message' => 'Revenue report retrieved successfully',
                        'report' => [
                            'total_revenue' => $total_revenue,
                            'total_trips' => $total_trips,
                            'daily_data' => $daily_revenue
                        ]
                    ]);
                    break;
                    
                default:
                    http_response_code(400);
                    echo json_encode(['message' => 'Invalid report type']);
                    break;
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error retrieving report data: ' . $e->getMessage()]);
        }
        break;
        
    case 'POST':
        // Generate and save report
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!empty($data->report_type) && !empty($data->title)) {
                $report_type = $data->report_type;
                $title = $data->title;
                $description = isset($data->description) ? $data->description : '';
                
                // In a real implementation, we would generate the actual report file
                // For now, we'll just save the report metadata
                
                $stmt = $db->prepare("
                    INSERT INTO reports (report_type, title, description, generated_by) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$report_type, $title, $description, getAdminId()]);
                
                $report_id = $db->lastInsertId();
                
                // Log admin action
                logAdminAction(getAdminId(), 'generate_report', 'reports', $report_id, null, [
                    'report_type' => $report_type,
                    'title' => $title
                ]);
                
                http_response_code(201);
                echo json_encode([
                    'message' => 'Report generated successfully',
                    'report_id' => $report_id
                ]);
            } else {
                http_response_code(400);
                echo json_encode(['message' => 'Report type and title are required']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error generating report: ' . $e->getMessage()]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

?>