<?php
// Migration 008: Create driver appeals table

return [
    'up' => function($db) {
        // Create driver_appeals table
        $db->exec("
            CREATE TABLE IF NOT EXISTS driver_appeals (
                id INT AUTO_INCREMENT PRIMARY KEY,
                driver_id INT NOT NULL,
                complaint_id INT,
                reason TEXT NOT NULL,
                status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE SET NULL
            ) ENGINE=InnoDB
        ");
        
        echo "Driver appeals table created successfully.\n";
    },
    'down' => function($db) {
        $db->exec("DROP TABLE IF EXISTS driver_appeals");
    }
];
?>