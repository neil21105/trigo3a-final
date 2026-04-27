<?php
// Check if admins table exists and has data
include_once '../../src/config/database.php';

try {
    $database = new Database();
    $db = $database->connect();
    
    // Check if admins table exists
    $stmt = $db->prepare("SHOW TABLES LIKE 'admins'");
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "Admins table exists<br>";
        
        // Count admins
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM admins");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "Total admins: " . $result['count'] . "<br>";
        
        if ($result['count'] > 0) {
            // Show all admins
            $stmt = $db->prepare("SELECT id, full_name, email, role, status FROM admins");
            $stmt->execute();
            
            echo "<h3>Admin List:</h3>";
            echo "<table border='1'>";
            echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr>";
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . $row['full_name'] . "</td>";
                echo "<td>" . $row['email'] . "</td>";
                echo "<td>" . $row['role'] . "</td>";
                echo "<td>" . $row['status'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "No admins found in the table<br>";
        }
    } else {
        echo "Admins table does not exist<br>";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}

echo "<br><a href='login.php'>Go to Login</a>";
?>