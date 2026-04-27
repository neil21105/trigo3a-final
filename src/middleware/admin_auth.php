<?php
// Admin Authentication Middleware
function isAdminLoggedIn() {
    // Check if session is already started
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: ../../public/login.php');
        exit();
    }
}

function getAdminId() {
    if (isAdminLoggedIn()) {
        return $_SESSION['admin_id'];
    }
    return null;
}

function getAdminRole() {
    if (isAdminLoggedIn()) {
        return $_SESSION['admin_role'];
    }
    return null;
}

function isAdmin() {
    return getAdminRole() === 'admin' || getAdminRole() === 'super_admin';
}

function isSuperAdmin() {
    return getAdminRole() === 'super_admin';
}

function requireSuperAdmin() {
    if (!isSuperAdmin()) {
        http_response_code(403);
        echo json_encode(['message' => 'Access denied. Super admin required.']);
        exit();
    }
}

function getAdminIpAddress() {
    // Get real IP address
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

function getAdminUserAgent() {
    return isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
}

function logAdminAction($admin_id, $action, $table_name = null, $record_id = null, $old_values = null, $new_values = null) {
    // Include the database connection and AuditLog model
    include_once '../config/database.php';
    include_once '../models/AuditLog.php';
    
    try {
        $database = new Database();
        $db = $database->connect();
        
        $auditLog = new AuditLog($db);
        $auditLog->admin_id = $admin_id;
        $auditLog->action = $action;
        $auditLog->table_name = $table_name;
        $auditLog->record_id = $record_id;
        $auditLog->old_values = $old_values ? json_encode($old_values) : null;
        $auditLog->new_values = $new_values ? json_encode($new_values) : null;
        $auditLog->ip_address = getAdminIpAddress();
        $auditLog->user_agent = getAdminUserAgent();
        
        $auditLog->create();
    } catch (Exception $e) {
        // Log error silently
        error_log("Failed to log admin action: " . $e->getMessage());
    }
}
?>