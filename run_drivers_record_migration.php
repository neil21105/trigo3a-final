<?php
// Script to run the drivers_record table migration
echo "Running drivers_record table migration...\n";

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "trigo_db";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create the drivers_record table directly
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS drivers_record (
            id INT AUTO_INCREMENT PRIMARY KEY,
            chairman_id INT NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            home_address TEXT,
            driver_license_number VARCHAR(50),
            driver_license_expiry DATE,
            vehicle_make VARCHAR(100),
            vehicle_model VARCHAR(100),
            vehicle_year INT,
            plate_number VARCHAR(20),
            toda_number VARCHAR(50) NOT NULL,
            status ENUM('pending', 'active', 'suspended') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (chairman_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_chairman_id (chairman_id),
            INDEX idx_toda_number (toda_number),
            INDEX idx_status (status)
        )
    ");
    
    echo "\nMigration completed successfully!\n";
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>