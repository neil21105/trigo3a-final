<?php
// Script to run database migrations
echo "Running database migrations...\n";

// Database credentials
$host = "localhost";
$username = "root";
$password = "";
$dbname = "trigo_db";

// Step 1: Create database if it doesn't exist
try {
    echo "\n=== Step 1: Ensuring database exists ===\n";
    $pdo_no_db = new PDO("mysql:host=$host", $username, $password);
    $pdo_no_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo_no_db->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    echo "Database '$dbname' exists.\n";
} catch(PDOException $e) {
    echo "Error creating database: " . $e->getMessage() . "\n";
    exit(1);
}

// Step 2: Connect to the database
try {
    echo "\n=== Step 2: Connecting to database ===\n";
    $db = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("set names utf8");
    echo "Connected to '$dbname' successfully.\n";
} catch(PDOException $e) {
    echo "Error connecting to database: " . $e->getMessage() . "\n";
    exit(1);
}

// Step 3: Get list of migration files
echo "\n=== Step 3: Running migrations ===\n";
$migrationDir = 'database/migrations';
$migrations = glob($migrationDir . '/*.php');

// Sort migrations by filename to ensure they run in order
usort($migrations, function($a, $b) {
    return strcmp(basename($a), basename($b));
});

// Step 4: Run each migration
$failedMigrations = [];
foreach ($migrations as $migrationFile) {
    echo "\n>>> Running migration: " . basename($migrationFile) . "\n";
    
    try {
        // Include the migration file
        $migration = require $migrationFile;
        
        // Handle new-style migrations with 'up' function
        if (is_array($migration) && isset($migration['up']) && is_callable($migration['up'])) {
            $migration['up']($db);
            echo "✓ Migration completed successfully.\n";
        } else if ($migration === true) {
            // Handle old-style migrations that execute directly
            echo "✓ Migration executed successfully.\n";
        } else {
            // Migration didn't return anything or proper structure
            echo "⚠ Warning: Migration didn't return expected format.\n";
        }
    } catch (Exception $e) {
        echo "✗ Error in migration: " . $e->getMessage() . "\n";
        $failedMigrations[] = basename($migrationFile);
    }
}

// Summary
echo "\n" . str_repeat("=", 50) . "\n";
echo "Migration run completed.\n";
if (empty($failedMigrations)) {
    echo "✓ All migrations completed successfully.\n";
} else {
    echo "✗ " . count($failedMigrations) . " migration(s) failed:\n";
    foreach ($failedMigrations as $failed) {
        echo "  - $failed\n";
    }
}
echo str_repeat("=", 50) . "\n";
?>