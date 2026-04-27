<?php
// Migration 012: Add added_by_chairman column to users table
// This column will track whether a driver was manually added by a chairman

return [
    'up' => function($db) {
        // Add the added_by_chairman column to track drivers added by chairman
        $db->exec("ALTER TABLE users ADD COLUMN added_by_chairman BOOLEAN DEFAULT FALSE");
        
        // Add an index for better query performance
        $db->exec("ALTER TABLE users ADD INDEX idx_added_by_chairman (added_by_chairman)");
        
        echo "Added added_by_chairman column to users table.\n";
    },
    'down' => function($db) {
        // Remove the added_by_chairman column
        $db->exec("ALTER TABLE users DROP COLUMN added_by_chairman");
        
        echo "Removed added_by_chairman column from users table.\n";
    }
];
?>