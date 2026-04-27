<?php
// Authentication middleware
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    // Redirect to login page if not logged in
    header("Location: ../../public/login.php");
    exit();
}

// Get user data from session
$logged_in_user_id = $_SESSION['user_id'];
$logged_in_user_name = $_SESSION['full_name'];
$logged_in_user_email = $_SESSION['email'];
$logged_in_user_role = $_SESSION['role'];

// Function to check if user has specific role
function hasRole($requiredRole) {
    global $logged_in_user_role;
    return $logged_in_user_role === $requiredRole;
}

// Function to redirect if user doesn't have required role
function requireRole($requiredRole) {
    if (!hasRole($requiredRole)) {
        // Redirect to appropriate homepage based on user's role
        switch ($_SESSION['role']) {
            case 'passenger':
                header("Location: ../../public/passenger/dashboard.php");
                break;
            case 'driver':
                header("Location: ../../public/driver/driver_home.php");
                break;
            case 'chairman':
                header("Location: ../../public/chairman/chairman_home.php");
                break;
            default:
                header("Location: ../../public/index.php");
                break;
        }
        exit();
    }
}
?>