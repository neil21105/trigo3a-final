<?php
// Script to install WebSocket dependencies
echo "Installing WebSocket dependencies...\n";

// Check if composer is installed
exec('composer --version', $output, $returnCode);
if ($returnCode !== 0) {
    echo "Composer is not installed. Please install Composer first.\n";
    echo "Download it from https://getcomposer.org/\n";
    exit(1);
}

// Install dependencies
echo "Running composer install...\n";
exec('composer install', $output, $returnCode);

if ($returnCode === 0) {
    echo "Dependencies installed successfully!\n";
    echo "To start the WebSocket server, run: php src/websocket/server.php\n";
} else {
    echo "Failed to install dependencies.\n";
    echo "Please check the error messages above.\n";
    exit(1);
}
?>