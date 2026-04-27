<?php
// Migration 005: Create chairman invitation codes table

return [
    'up' => function($db) {
        // Create chairman_invitation_codes table
        $db->exec("
            CREATE TABLE IF NOT EXISTS chairman_invitation_codes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(50) UNIQUE NOT NULL,
                created_by_admin_id INT NOT NULL,
                used_by_user_id INT NULL,
                is_used BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                FOREIGN KEY (created_by_admin_id) REFERENCES admins(id) ON DELETE CASCADE,
                FOREIGN KEY (used_by_user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB
        ");
        
        echo "Chairman invitation codes table created successfully.\n";
    },
    'down' => function($db) {
        $db->exec("DROP TABLE IF EXISTS chairman_invitation_codes");
    }
];
?>