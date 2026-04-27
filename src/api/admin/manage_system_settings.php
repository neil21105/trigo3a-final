<?php
// Manage System Settings API
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');

include_once '../../config/database.php';
include_once '../../models/SystemSetting.php';
include_once '../../middleware/admin_auth.php';

// Require admin login
requireAdminLogin();

// Instantiate DB & connect
$database = new Database();
$db = $database->connect();

// Instantiate system setting object
$systemSetting = new SystemSetting($db);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get all system settings
        try {
            $stmt = $systemSetting->getAll();
            $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                'message' => 'System settings retrieved successfully',
                'settings' => $settings
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error retrieving system settings: ' . $e->getMessage()]);
        }
        break;
        
    case 'POST':
        // Create new system setting
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!empty($data->setting_key) && isset($data->setting_value)) {
                $systemSetting->setting_key = $data->setting_key;
                $systemSetting->setting_value = $data->setting_value;
                $systemSetting->description = isset($data->description) ? $data->description : '';
                
                // Check if setting already exists
                $existing_setting = $systemSetting->getByKey($systemSetting->setting_key);
                
                if ($existing_setting) {
                    // Update existing setting
                    $stmt = $db->prepare('UPDATE system_settings SET setting_value = ?, description = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = ?');
                    $result = $stmt->execute([
                        $systemSetting->setting_value,
                        $systemSetting->description,
                        $systemSetting->setting_key
                    ]);
                    
                    if ($result) {
                        // Log admin action
                        logAdminAction(getAdminId(), 'update_system_setting', 'system_settings', null, null, [
                            'setting_key' => $systemSetting->setting_key,
                            'setting_value' => $systemSetting->setting_value
                        ]);
                        
                        http_response_code(200);
                        echo json_encode([
                            'message' => 'System setting updated successfully',
                            'setting_key' => $systemSetting->setting_key
                        ]);
                    } else {
                        http_response_code(500);
                        echo json_encode(['message' => 'Error updating system setting']);
                    }
                } else {
                    // Create new setting
                    if ($systemSetting->create()) {
                        // Log admin action
                        logAdminAction(getAdminId(), 'create_system_setting', 'system_settings', null, null, [
                            'setting_key' => $systemSetting->setting_key,
                            'setting_value' => $systemSetting->setting_value
                        ]);
                        
                        http_response_code(201);
                        echo json_encode([
                            'message' => 'System setting created successfully',
                            'setting_key' => $systemSetting->setting_key
                        ]);
                    } else {
                        http_response_code(500);
                        echo json_encode(['message' => 'Error creating system setting']);
                    }
                }
            } else {
                http_response_code(400);
                echo json_encode(['message' => 'Setting key and value are required']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error managing system settings: ' . $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        // Bulk update system settings
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!empty($data->settings) && is_array($data->settings)) {
                $updated_settings = [];
                
                foreach ($data->settings as $setting) {
                    if (!empty($setting->setting_key) && isset($setting->setting_value)) {
                        $stmt = $db->prepare('UPDATE system_settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = ?');
                        $result = $stmt->execute([$setting->setting_value, $setting->setting_key]);
                        
                        if ($result) {
                            $updated_settings[] = $setting->setting_key;
                        }
                    }
                }
                
                // Log admin action
                logAdminAction(getAdminId(), 'bulk_update_system_settings', 'system_settings', null, null, [
                    'updated_settings' => $updated_settings
                ]);
                
                http_response_code(200);
                echo json_encode([
                    'message' => 'System settings updated successfully',
                    'updated_settings' => $updated_settings
                ]);
            } else {
                http_response_code(400);
                echo json_encode(['message' => 'Settings array is required']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['message' => 'Error updating system settings: ' . $e->getMessage()]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

?>