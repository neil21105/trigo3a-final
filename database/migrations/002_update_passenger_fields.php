<?php
// Migration 002: Update passenger fields

return [
    'up' => function($db) {
        // Add columns for passenger fields if they don't exist
        $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS passenger_home_address VARCHAR(255)");
        $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS passenger_profile_picture VARCHAR(255)");
        
        echo "Passenger fields added to users table successfully.\n";
    },
    'down' => function($db) {
        $db->exec("ALTER TABLE users DROP COLUMN IF EXISTS passenger_home_address");
        $db->exec("ALTER TABLE users DROP COLUMN IF EXISTS passenger_profile_picture");
    }
];
?>