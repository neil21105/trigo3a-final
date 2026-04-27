<?php
// Script to start the WebSocket server
echo "Starting WebSocket server...\n";
echo "Server will be available at ws://localhost:8080\n";
echo "Press Ctrl+C to stop the server\n\n";

// Change to the project directory
chdir(__DIR__);

// Check if vendor/autoload.php exists
if (!file_exists('vendor/autoload.php')) {
    echo "Dependencies not found. Please run 'php install-websocket-deps.php' first.\n";
    exit(1);
}

// Include the autoloader
require 'vendor/autoload.php';

// Include the WebSocket server
require 'src/websocket/server.php';
?>