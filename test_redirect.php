<?php
// Test redirect URLs
chdir('src/api');

function getRedirectUrl($role) {
    switch ($role) {
        case 'passenger':
            return '../public/passenger/dashboard.php';
        case 'driver':
            return '../public/driver/driver_home.php';
        case 'chairman':
            return '../public/chairman/chairman_home.php';
        default:
            return '../public/index.php';
    }
}

echo "Testing redirect URLs from src/api directory:\n";
echo "Passenger URL: " . getRedirectUrl('passenger') . "\n";
echo "Driver URL: " . getRedirectUrl('driver') . "\n";
echo "Chairman URL: " . getRedirectUrl('chairman') . "\n";
echo "Default URL: " . getRedirectUrl('unknown') . "\n";

// Check if files exist
echo "\nChecking if files exist:\n";
echo "Passenger home exists: " . (file_exists('../public/passenger/passenger_home.php') ? 'YES' : 'NO') . "\n";
echo "Driver home exists: " . (file_exists('../public/driver/driver_home.php') ? 'YES' : 'NO') . "\n";
echo "Chairman home exists: " . (file_exists('../public/chairman/chairman_home.php') ? 'YES' : 'NO') . "\n";
echo "Index exists: " . (file_exists('../public/index.php') ? 'YES' : 'NO') . "\n";
?>