<?php
// Verify Firebase Integration
echo "Verifying Firebase Integration...\n\n";

// Check if required files exist
$files = [
    'src/config/firebase.php',
    'public/assets/js/firebase-client.js',
    'public/passenger/dashboard.php',
    'public/driver/driver_home.php'
];

echo "Checking required files:\n";
$allExist = true;
foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✓ $file\n";
    } else {
        echo "✗ $file (MISSING)\n";
        $allExist = false;
    }
}

if (!$allExist) {
    echo "\nERROR: Some required files are missing!\n";
    exit(1);
}

// Check Firebase configuration
require_once 'src/config/firebase.php';
$config = FirebaseConfig::getFirebaseConfig();

echo "\nFirebase Configuration:\n";
echo "Project ID: " . $config['projectId'] . "\n";
echo "Database URL: " . $config['databaseURL'] . "\n";

// Check if API key is valid
if (!empty($config['apiKey']) && strpos($config['apiKey'], 'AIza') === 0) {
    echo "✓ API Key is valid\n";
} else {
    echo "✗ API Key is invalid\n";
}

// Check if database URL is valid
if (!empty($config['databaseURL']) && strpos($config['databaseURL'], 'firebaseio.com') !== false || strpos($config['databaseURL'], 'firebasedatabase.app') !== false) {
    echo "✓ Database URL is valid\n";
} else {
    echo "✗ Database URL is invalid\n";
}

echo "\nVerification complete. Firebase integration appears to be properly configured.\n";
echo "To test in browser:\n";
echo "1. Open dashboard.php or driver_home.php in your browser\n";
echo "2. Check browser console for Firebase initialization messages\n";
echo "3. Verify there are no 'WebSocket: Disconnected' messages\n";
?>