<?php
// Test script to create a sample user
include_once 'src/config/database.php';

try {
    $database = new Database();
    $pdo = $database->connect();
    
    // Insert a test user with a unique email
    $query = "INSERT INTO users (full_name, email, password, role, todanumber) 
              VALUES (?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($query);
    // Using a simple password hash for testing
    $password = password_hash('password123', PASSWORD_DEFAULT);
    // Use a timestamp to make the email unique
    $email = 'test_' . time() . '@example.com';
    $result = $stmt->execute(['Test Passenger', $email, $password, 'passenger', 'TODA123']);
    
    if ($result) {
        $user_id = $pdo->lastInsertId();
        echo "<h2 style='color: green;'>✓ Test user created successfully!</h2>";
        echo "<p>User ID: " . $user_id . "</p>";
        echo "<p>Email: " . htmlspecialchars($email) . "</p>";
        
        // Now create a test booking for this user
        $bookingQuery = "INSERT INTO bookings (passenger_id, pickup_location, dropoff_location, pickup_latitude, pickup_longitude, dropoff_latitude, dropoff_longitude, status, fare) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $bookingStmt = $pdo->prepare($bookingQuery);
        $bookingResult = $bookingStmt->execute([$user_id, 'R.V Store', 'Mamburao Public Market', 13.2233, 120.5960, 13.2244, 120.5971, 'completed', 50.00]);
        
        if ($bookingResult) {
            echo "<h2 style='color: green;'>✓ Test booking created successfully!</h2>";
            echo "<p>Booking ID: " . $pdo->lastInsertId() . "</p>";
        } else {
            echo "<h2 style='color: red;'>✗ Failed to create test booking</h2>";
        }
    } else {
        echo "<h2 style='color: red;'>✗ Failed to create test user</h2>";
    }
} catch (Exception $e) {
    echo "<h2 style='color: red;'>✗ Error creating test user:</h2>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}
?>