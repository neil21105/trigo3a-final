<?php
// Migration 007: Add status column to users table

return [
    'up' => function($db) {
        try {
            // Add status column to users table
            $db->exec("
                ALTER TABLE users 
                ADD COLUMN IF NOT EXISTS status ENUM('pending', 'active', 'suspended') DEFAULT 'pending'
            ");
            
            echo "Status column added to users table successfully.\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
                echo "Status column already exists in users table.\n";
            } else {
                throw $e;
            }
        }
    },
    'down' => function($db) {
        $db->exec("ALTER TABLE users DROP COLUMN IF EXISTS status");
    }
];
?>