<?php
// Migration 011: Create locations table for real-time tracking

return [
    'up' => function($db) {
        $db->exec("
            CREATE TABLE IF NOT EXISTS locations (
                user_id INT NOT NULL,
                role ENUM('driver','passenger','chairman') NOT NULL,
                lat DOUBLE NOT NULL,
                lng DOUBLE NOT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (user_id),
                INDEX idx_role (role),
                INDEX idx_coordinates (lat, lng)
            ) ENGINE=InnoDB
        ");
        
        echo "Locations table created successfully.\n";
    },
    'down' => function($db) {
        // We don't want to drop this table as it's critical for the application
        echo "Skipping rollback for locations table as it's critical for the application.\n";
    }
];
?>