<?php
// Migration 010: Add ride status columns

return [
    'up' => function($db) {
        try {
            // Add columns to rides table
            $db->exec("
                ALTER TABLE rides 
                ADD COLUMN IF NOT EXISTS accepted_at TIMESTAMP NULL DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS completed_at TIMESTAMP NULL DEFAULT NULL,
                ADD INDEX IF NOT EXISTS idx_status_updated (status, updated_at),
                ADD INDEX IF NOT EXISTS idx_driver_status (driver_id, status)
            ");
            
            echo "Ride status columns and indexes added successfully.\n";
        } catch (PDOException $e) {
            // Ignore if table doesn't exist yet - it will be created in migration 001
            if (strpos($e->getMessage(), 'exists') !== false) {
                echo "Rides table doesn't exist yet, skipping migration.\n";
            } else {
                throw $e;
            }
        }
    },
    'down' => function($db) {
        try {
            $db->exec("ALTER TABLE rides DROP INDEX idx_driver_status");
            $db->exec("ALTER TABLE rides DROP INDEX idx_status_updated");
            $db->exec("ALTER TABLE rides DROP COLUMN completed_at");
            $db->exec("ALTER TABLE rides DROP COLUMN accepted_at");
        } catch (Exception $e) {
            // Safe to ignore
        }
    }
];
?>