<?php
// Migration 009: Add document verification to driver applications

return [
    'up' => function($db) {
        try {
            // Add document_verified column to driver_applications table
            $db->exec("
                ALTER TABLE driver_applications 
                ADD COLUMN IF NOT EXISTS document_verified ENUM('pending', 'verified', 'flagged') DEFAULT 'pending'
            ");
            
            $db->exec("
                ALTER TABLE driver_applications 
                ADD COLUMN IF NOT EXISTS verified_at TIMESTAMP NULL DEFAULT NULL
            ");
            
            $db->exec("
                ALTER TABLE driver_applications 
                ADD COLUMN IF NOT EXISTS verified_by INT NULL
            ");
            
            // Add foreign key constraint
            try {
                $db->exec("
                    ALTER TABLE driver_applications 
                    ADD CONSTRAINT fk_driver_app_verified_by 
                    FOREIGN KEY (verified_by) REFERENCES admins(id) ON DELETE SET NULL
                ");
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate key name') === false) {
                    throw $e;
                }
            }
            
            echo "Document verification columns added to driver_applications table successfully.\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
                echo "Document verification columns already exist in driver_applications table.\n";
            } else {
                throw $e;
            }
        }
    },
    'down' => function($db) {
        try {
            $db->exec("ALTER TABLE driver_applications DROP FOREIGN KEY fk_driver_app_verified_by");
        } catch (Exception $e) {
            // Ignore if constraint doesn't exist
        }
        
        $db->exec("ALTER TABLE driver_applications DROP COLUMN IF EXISTS verified_by");
        $db->exec("ALTER TABLE driver_applications DROP COLUMN IF EXISTS verified_at");
        $db->exec("ALTER TABLE driver_applications DROP COLUMN IF EXISTS document_verified");
    }
];
?>