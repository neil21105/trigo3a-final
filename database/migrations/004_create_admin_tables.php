<?php
// Migration 004: Create admin module tables

return [
    'up' => function($db) {
        // Create admins table
        $db->exec("
            CREATE TABLE IF NOT EXISTS admins (
                id INT AUTO_INCREMENT PRIMARY KEY,
                full_name VARCHAR(255) NOT NULL,
                email VARCHAR(255) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                role ENUM('super_admin', 'admin') DEFAULT 'admin',
                status ENUM('active', 'suspended') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
        
        // Create todas table
        $db->exec("
            CREATE TABLE IF NOT EXISTS todas (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                address TEXT,
                contact_number VARCHAR(20),
                email VARCHAR(255),
                status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
        
        // Create toda_routes table
        $db->exec("
            CREATE TABLE IF NOT EXISTS toda_routes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                toda_id INT NOT NULL,
                route_name VARCHAR(255) NOT NULL,
                start_point VARCHAR(255),
                end_point VARCHAR(255),
                distance DECIMAL(5,2),
                fare_base DECIMAL(10,2) DEFAULT 0.00,
                fare_per_km DECIMAL(10,2) DEFAULT 0.00,
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (toda_id) REFERENCES todas(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");
        
        // Create driver_applications table
        $db->exec("
            CREATE TABLE IF NOT EXISTS driver_applications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                toda_id INT,
                driver_license_number VARCHAR(50),
                driver_license_expiry DATE,
                driver_license_front VARCHAR(255),
                driver_license_back VARCHAR(255),
                or_cr_number VARCHAR(50),
                or_cr_expiry DATE,
                or_cr_document VARCHAR(255),
                vehicle_make VARCHAR(100),
                vehicle_model VARCHAR(100),
                vehicle_year INT,
                vehicle_color VARCHAR(50),
                plate_number VARCHAR(20),
                vehicle_photo_front VARCHAR(255),
                vehicle_photo_back VARCHAR(255),
                vehicle_photo_left VARCHAR(255),
                vehicle_photo_right VARCHAR(255),
                status ENUM('pending', 'approved', 'rejected', 'suspended') DEFAULT 'pending',
                remarks TEXT,
                submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                reviewed_at TIMESTAMP NULL,
                reviewed_by INT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (toda_id) REFERENCES todas(id) ON DELETE SET NULL,
                FOREIGN KEY (reviewed_by) REFERENCES admins(id) ON DELETE SET NULL
            ) ENGINE=InnoDB
        ");
        
        // Create audit_logs table
        $db->exec("
            CREATE TABLE IF NOT EXISTS audit_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                admin_id INT NOT NULL,
                action VARCHAR(255) NOT NULL,
                table_name VARCHAR(100),
                record_id INT,
                old_values TEXT,
                new_values TEXT,
                ip_address VARCHAR(45),
                user_agent TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");
        
        // Create system_settings table
        $db->exec("
            CREATE TABLE IF NOT EXISTS system_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) UNIQUE NOT NULL,
                setting_value TEXT,
                description VARCHAR(255),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
        
        // Create reports table
        $db->exec("
            CREATE TABLE IF NOT EXISTS reports (
                id INT AUTO_INCREMENT PRIMARY KEY,
                report_type VARCHAR(100) NOT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT,
                file_path VARCHAR(255),
                generated_by INT NOT NULL,
                generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (generated_by) REFERENCES admins(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");
        
        // Create complaints table (bookings table now exists, so foreign key is safe)
        $db->exec("
            CREATE TABLE IF NOT EXISTS complaints (
                id INT AUTO_INCREMENT PRIMARY KEY,
                booking_id INT,
                user_id INT NOT NULL,
                category ENUM('late_arrival', 'rude_behavior', 'vehicle_condition', 'overcharging', 'safety_concerns', 'other') DEFAULT 'other',
                description TEXT,
                status ENUM('pending', 'resolved', 'dismissed') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");
        
        // Insert default admin user if not exists
        $stmt = $db->prepare("SELECT COUNT(*) FROM admins WHERE email = 'admin@trigo.com'");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $password_hash = password_hash('Admin123!', PASSWORD_DEFAULT);
            $db->exec("INSERT INTO admins (full_name, email, password, role) VALUES ('Super Admin', 'admin@trigo.com', '$password_hash', 'super_admin')");
        }
        
        // Insert default system settings
        $settings = [
            ['base_fare', '15.00', 'Base fare for all trips'],
            ['fare_per_km', '10.00', 'Fare per kilometer after base distance'],
            ['max_booking_distance', '5.00', 'Maximum distance in km for booking'],
            ['service_area_barangays', 'balansay,fatima,payompon,poblacion1,poblacion2,poblacion3,poblacion4,poblacion5,poblacion6,poblacion7,poblacion8,sanjose,santacruz,tayamaan', 'Barangays where TriGO services are available']
        ];
        
        foreach ($settings as $setting) {
            $stmt = $db->prepare("INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES (?, ?, ?)");
            $stmt->execute($setting);
        }
        
        echo "Admin module tables created successfully.\n";
    },
    'down' => function($db) {
        $db->exec("DROP TABLE IF EXISTS complaints");
        $db->exec("DROP TABLE IF EXISTS reports");
        $db->exec("DROP TABLE IF EXISTS system_settings");
        $db->exec("DROP TABLE IF EXISTS audit_logs");
        $db->exec("DROP TABLE IF EXISTS driver_applications");
        $db->exec("DROP TABLE IF EXISTS toda_routes");
        $db->exec("DROP TABLE IF EXISTS todas");
        $db->exec("DROP TABLE IF EXISTS admins");
    }
];
?>