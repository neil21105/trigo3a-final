<?php
// Migration 001: Create core tables for TriGO

return [
    'up' => function($db) {
        // Create users table
        $db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                full_name VARCHAR(255) NOT NULL,
                email VARCHAR(255) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                role ENUM('driver', 'passenger', 'chairman') NOT NULL,
                todanumber VARCHAR(50) NOT NULL,
                home_address TEXT,
                valid_id_upload VARCHAR(255),
                invitation_code VARCHAR(50),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Create bookings table
        $db->exec("
            CREATE TABLE IF NOT EXISTS bookings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                passenger_id INT NOT NULL,
                driver_id INT,
                pickup_location VARCHAR(255) NOT NULL,
                dropoff_location VARCHAR(255) NOT NULL,
                pickup_latitude DOUBLE,
                pickup_longitude DOUBLE,
                dropoff_latitude DOUBLE,
                dropoff_longitude DOUBLE,
                status ENUM('pending', 'accepted', 'in_transit', 'completed', 'cancelled') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (passenger_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB
        ");
        
        // Create rides table
        $db->exec("
            CREATE TABLE IF NOT EXISTS rides (
                id INT AUTO_INCREMENT PRIMARY KEY,
                booking_id INT NOT NULL,
                driver_id INT NOT NULL,
                passenger_id INT NOT NULL,
                status ENUM('requested', 'accepted', 'in_progress', 'completed', 'cancelled') DEFAULT 'requested',
                pickup_location VARCHAR(255),
                dropoff_location VARCHAR(255),
                distance DECIMAL(8,2),
                duration INT,
                fare DECIMAL(10,2),
                payment_method ENUM('cash', 'card', 'online') DEFAULT 'cash',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
                FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (passenger_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");
        
        echo "Core tables created successfully.\n";
    },
    'down' => function($db) {
        $db->exec("DROP TABLE IF EXISTS rides");
        $db->exec("DROP TABLE IF EXISTS bookings");
        $db->exec("DROP TABLE IF EXISTS users");
    }
];
?>