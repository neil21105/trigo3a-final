<?php
// Script to run the chairman migration
include_once 'src/config/database.php';

try {
    $database = new Database();
    $pdo = $database->connect();
    
    // Run the migration
    $migration = include 'database/migrations/012_add_added_by_chairman_column.php';
    $migration['up']($pdo);
    
    echo "Migration completed successfully!\n";
} catch (Exception $e) {
    echo "Error running migration: " . $e->getMessage() . "\n";
}
?>