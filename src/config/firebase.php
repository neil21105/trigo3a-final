<?php
// Firebase Configuration for Real-time Location Tracking
class FirebaseConfig {
    // Firebase Realtime Database URL
    const DATABASE_URL = 'https://trigo-238af-default-rtdb.asia-southeast1.firebasedatabase.app/';
    
    // Firebase API Key (for web client)
    const API_KEY = 'AIzaSyD1xjghUdW2OR3P6x9ouRQkMfGLNlM3JXQ';
    
    // Firebase Project ID
    const PROJECT_ID = 'trigo-238af';
    
    // Firebase Configuration Array
    const CONFIG = [
        'apiKey' => 'AIzaSyD1xjghUdW2OR3P6x9ouRQkMfGLNlM3JXQ',
        'authDomain' => 'trigo-238af.firebaseapp.com',
        'databaseURL' => 'https://trigo-238af-default-rtdb.asia-southeast1.firebasedatabase.app',
        'projectId' => 'trigo-238af',
        'storageBucket' => 'trigo-238af.firebasestorage.app',
        'messagingSenderId' => '742034926924',
        'appId' => '1:742034926924:web:9854b3858b9b1edb6973e9'
    ];
    
    // Get Firebase configuration for JavaScript client
    public static function getFirebaseConfig() {
        return self::CONFIG;
    }
    
    // Get database reference URL
    public static function getDatabaseRef($path = '') {
        return self::DATABASE_URL . $path . '.json';
    }
}
?>