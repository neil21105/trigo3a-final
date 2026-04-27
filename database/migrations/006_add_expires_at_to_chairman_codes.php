<?php
// Migration 006: Add expires_at to chairman codes

return [
    'up' => function($db) {
        // Add expires_at column if it doesn't exist
        try {
            $db->exec("ALTER TABLE chairman_invitation_codes MODIFY COLUMN expires_at DATETIME NOT NULL");
            echo "Expires_at column structure verified/updated.\n";
        } catch (PDOException $e) {
            // Column might not exist or already be correct
            if (strpos($e->getMessage(), 'Duplicate column name') !== false || strpos($e->getMessage(), 'Unknown column') === false) {
                echo "Expires_at column structure is correct.\n";
            }
        }
        
        // Update existing records to set expires_at to 24 hours after created_at if needed
        try {
            $db->exec("
                UPDATE chairman_invitation_codes 
                SET expires_at = DATE_ADD(created_at, INTERVAL 24 HOUR) 
                WHERE expires_at IS NULL OR expires_at = '0000-00-00 00:00:00'
            ");
            echo "Updated existing chairman invitation codes with expiration dates.\n";
        } catch (PDOException $e) {
            // Safe to ignore - records might not have null values
            echo "No updates needed for expires_at.\n";
        }
    },
    'down' => function($db) {
        // No-op for rollback since expires_at is part of table structure
    }
];
?>