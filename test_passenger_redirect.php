<?php
// Test passenger redirect
session_start();

// Check if user is already logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'passenger') {
    // Simulate a logged-in passenger
    $_SESSION['user_id'] = 1;
    $_SESSION['full_name'] = 'Test Passenger';
    $_SESSION['email'] = 'test@example.com';
    $_SESSION['role'] = 'passenger';
}

// Redirect to passenger home page
header("Location: /TriGO/public/passenger/dashboard.php");
exit();
?>