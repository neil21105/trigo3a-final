<?php
// Script to run the admin module database migration
echo "Running Admin Module Database Migration...\n";

// Include the migration file
include 'database/migrations/004_create_admin_tables.php';

echo "\nMigration completed successfully!\n";
echo "Default admin user created:\n";
echo "Email: admin@trigo.com\n";
echo "Password: Admin123!\n";
echo "Please change the password after first login.\n";
?>