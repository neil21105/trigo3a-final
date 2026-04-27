<?php
// Test real-time map functionality
session_start();

// Check if user is already logged in as a passenger
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'passenger') {
    // Simulate a logged-in passenger for testing
    $_SESSION['user_id'] = 1;
    $_SESSION['full_name'] = 'Test Passenger';
    $_SESSION['email'] = 'test@example.com';
    $_SESSION['role'] = 'passenger';
}

// Redirect to passenger home page to test the real-time map
header("Location: /TriGO/public/passenger/dashboard.php");
exit();
?>