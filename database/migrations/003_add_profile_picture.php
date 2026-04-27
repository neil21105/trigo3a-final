<?php
// Migration 003: Add profile picture column

return [
    'up' => function($db) {
        // Add profile_picture column to users table
        $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_picture VARCHAR(255) DEFAULT NULL");
        
        echo "Profile picture column added to users table successfully.\n";
    },
    'down' => function($db) {
        $db->exec("ALTER TABLE users DROP COLUMN IF EXISTS profile_picture");
    }
];
?>