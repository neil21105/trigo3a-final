<?php
require_once '../../src/middleware/auth.php';

// Check if user is logged in and is a passenger
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'passenger') {
    header('Location: ../login.php');
    exit();
}

// Add cache control headers to prevent back button access
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$full_name = $_SESSION['full_name'];
$email = $_SESSION['email'] ?? '';
?>
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Dashboard - TriGO Ride</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <!-- Animate.css for animations -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <style>
        :root {
            --green: #2ecc71;
            --teal: #1abc9c;
            --dark: #2c3e50;
            --muted: #7f8c8d;
            --bg: #eafaf1;
            --card: #ffffff;
            --shadow: 0 10px 20px rgba(0,0,0,0.08);
            --radius: 16px;
            --primary-green: #2ecc71;
            --primary-green-dark: #27ae60;
            --primary-green-light: #58d68d;
            --accent-green: #1abc9c;
            --dark-green: #16a085;
            --light-green: #a8e6cf;
            --background-green: #e8f8f5;
            --text-dark: #2c3e50;
            --text-light: #7f8c8d;
            --white: #ffffff;
            --gray-light: #ecf0f1;
            --gray-medium: #bdc3c7;
            --shadow-dark: rgba(46, 204, 113, 0.3);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        .mobile-menu-btn {
            display: none;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: var(--text-dark);
            line-height: 1.6;
            overflow-x: hidden;
            background: var(--background-green);
            font-size: 0.9rem;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            width: 260px;
            background: linear-gradient(180deg, var(--teal), var(--green));
            padding: 24px 16px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            gap: 16px;
            z-index: 1050;
        }

        .sidebar-header .logo-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #fff;
            flex-direction: column;
            text-align: center;
        }

        .logo-img {
            height: 48px;
            filter: brightness(0) invert(1);
        }

        .logo-text {
            font-size: 16px;
            font-weight: 700;
            color: #fff;
        }

        .logo-go {
            color: #0e8f6f;
        }

        .profile-card {
            background: rgba(255,255,255,0.15);
            border-radius: 12px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            color: #fff;
            text-align: center;
            cursor: pointer;
        }

        .avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: rgba(255,255,255,0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .profile-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .profile-email {
            font-size: 11px;
            word-break: break-all;
            opacity: 0.95;
            line-height: 1.3;
        }

        .sidebar-menu {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin: 0;
            padding: 0;
        }

        .menu-link {
            display: block;
            padding: 9px 12px;
            border-radius: 999px;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            opacity: 0.9;
            background: transparent;
            border: 1px solid rgba(255,255,255,0.25);
            font-size: 0.75rem;
            text-align: center;
            transition: all .2s ease;
        }

        .menu-link:hover {
            opacity: 1;
            background: rgba(255,255,255,0.12);
        }

        .menu-link.active {
            background: #ffffff;
            color: #0e8f6f;
            border-color: transparent;
            box-shadow: var(--shadow);
        }

        /* Main Content Styles */
        .main-content {
            margin-left: 260px;
            padding: 24px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .welcome-banner {
            background: var(--bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 24px;
            margin-bottom: 24px;
            text-align: center;
            border: 1px solid #ddf5e6;
        }

        .banner-title {
            margin: 0;
            color: #1f9e62;
            font-size: 1.1rem;
            font-weight: 800;
        }

        .banner-subtitle {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 0.7rem;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: var(--card);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 20px;
            border: 1px solid #edf7ef;
            display: flex;
            flex-direction: column;
        }

        .map-section, .booking-section {
            background: var(--card);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 20px;
            border: 1px solid #edf7ef;
            display: flex;
            flex-direction: column;
        }

        .card-title {
            margin: 0 0 6px;
            color: #1f9e62;
            font-size: 1rem;
            font-weight: 800;
        }

        .card-subtitle {
            margin: 0 0 12px;
            color: var(--muted);
            font-size: 0.7rem;
        }

        .section-header {
            margin-bottom: 1rem;
        }

        .section-title {
            font-size: 1.2rem;
            color: var(--primary-green-dark);
            margin-bottom: 0.3rem;
        }

        .section-subtitle {
            color: var(--text-light);
            font-size: 0.85rem;
        }

        .map-container {
            position: relative;
            height: 400px;
            border-radius: 8px;
            overflow: hidden;
        }

        #map {
            height: 100%;
            width: 100%;
        }

        .realtime-indicator {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 255, 255, 0.9);
            padding: 8px 12px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            font-size: 14px;
            font-weight: 500;
            z-index: 1000;
        }

        .realtime-indicator.active {
            background: rgba(46, 204, 113, 0.9);
            color: white;
        }

        .indicator-dot {
            width: 12px;
            height: 12px;
            background: #2ecc71;
            border-radius: 50%;
            display: inline-block;
        }

        .realtime-indicator.active .indicator-dot {
            background: white;
            animation: pulse 1s infinite;
        }
        
        .realtime-indicator.warning {
            background: rgba(241, 196, 15, 0.9);
            color: white;
        }
        
        .realtime-indicator.error {
            background: rgba(231, 76, 60, 0.9);
            color: white;
        }
        
        /* Locate user button */
        .locate-user-btn {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(255, 255, 255, 0.9);
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            z-index: 1000;
            animation: pulse 2s infinite;
        }
        
        .locate-user-btn:hover {
            background: rgba(46, 204, 113, 0.9);
            transform: scale(1.1);
        }
        
        .locate-user-btn:active {
            transform: scale(0.95);
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.3rem;
            font-weight: 500;
            color: var(--text-dark);
        }

        .form-control {
            width: 100%;
            padding: 0.6rem;
            border: 1px solid var(--gray-light);
            border-radius: 8px;
            font-size: 0.9rem;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(46, 204, 113, 0.2);
        }

        .form-control[readonly] {
            background-color: #f8f9fa;
            cursor: not-allowed;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.5rem center;
            background-size: 1rem;
            padding-right: 2rem;
        }

        .btn {
            padding: 0.6rem 1.2rem;
            border-radius: 20px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 0.85rem;
            display: inline-block;
        }

        .btn-primary {
            background: var(--primary-green);
            color: var(--white);
        }

        .btn-primary:hover {
            background: var(--primary-green-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn-block {
            display: block;
            width: 100%;
        }

        .booking-card {
            margin-bottom: 1rem;
        }

        .available-drivers-section {
            background: var(--background-green);
            border-radius: 8px;
            padding: 1rem;
        }

        .driver-item {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .driver-item h4 {
            margin-bottom: 0.5rem;
            color: var(--primary-green-dark);
        }

        .driver-item p {
            margin-bottom: 0.3rem;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 20px;
            border-radius: 10px;
            width: 80%;
            max-width: 500px;
        }

        /* Autocomplete styles */
        .autocomplete {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .autocomplete-items {
            position: absolute;
            border: 1px solid #d4d4d4;
            border-bottom: none;
            border-top: none;
            z-index: 99;
            top: 100%;
            left: 0;
            right: 0;
            max-height: 200px;
            overflow-y: auto;
            background-color: #fff;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .autocomplete-items div {
            padding: 10px;
            cursor: pointer;
            background-color: #fff;
            border-bottom: 1px solid #d4d4d4;
        }

        .autocomplete-items div:hover {
            background-color: #e9e9e9;
        }

        .autocomplete-active {
            background-color: #433B6B !important;
            color: #ffffff;
        }

        /* Responsive design */
        @media (max-width: 992px) {
            .hamburger {
                display: block;
            }
            
            .main-content {
                margin-left: 0;
                padding: 12px;
            }
            
            .sidebar {
                position: fixed;
                left: 0;
                top: 0;
                height: 100vh;
                width: 100%;
                max-width: 260px;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                z-index: 1050;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .map-container {
                height: 300px;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                position: fixed;
                left: 0;
                top: 0;
                height: 100vh;
                width: 100%;
                max-width: 260px;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                z-index: 1050;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 12px;
            }
            
            .mobile-menu-btn {
                display: block;
                position: fixed;
                top: 12px;
                left: 12px;
                z-index: 1100;
                background: #fff;
                color: #1f9e62;
                border: 1px solid #dcefe1;
                padding: 8px 10px;
                border-radius: 8px;
                box-shadow: var(--shadow);
                font-weight: 700;
                cursor: pointer;
            }
            
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .map-container {
                height: 300px;
            }
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
            animation: fadeIn 0.3s ease-out;
        }

        .modal-content {
            background: linear-gradient(135deg, #1f9e62 0%, #2ecc71 100%);
            color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            position: relative;
            overflow: hidden;
            animation: slideIn 0.3s ease-out;
        }

        .modal-header {
            background: rgba(0,0,0,0.2);
            padding: 20px;
            text-align: center;
        }

        .modal-header h2 {
            margin: 0;
            font-weight: 600;
        }

        .modal-header p {
            margin: 5px 0 0;
            opacity: 0.9;
        }

        .close-modal {
            position: absolute;
            top: 15px;
            right: 20px;
            cursor: pointer;
            font-size: 28px;
            color: white;
            z-index: 10;
            transition: transform 0.2s ease;
        }

        .close-modal:hover {
            transform: scale(1.1);
        }

        .drivers-list-container {
            padding: 20px;
            max-height: 400px;
            overflow-y: auto;
        }

        .driver-card {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 15px;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            cursor: pointer;
            margin-bottom: 15px;
        }

        .driver-card:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .driver-card:last-child {
            margin-bottom: 0;
        }

        .driver-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .driver-details h3 {
            margin: 0 0 5px 0;
            font-weight: 600;
        }

        .driver-details p {
            margin: 0 0 5px 0;
            font-size: 0.9em;
            opacity: 0.9;
        }

        .driver-stats {
            display: flex;
            align-items: center;
        }

        .driver-stats span {
            margin-right: 10px;
        }

        .driver-fare {
            text-align: right;
        }

        .driver-fare .fare-amount {
            font-size: 1.2em;
            font-weight: 600;
        }

        .driver-fare .eta {
            font-size: 0.9em;
            opacity: 0.9;
        }

        .driver-action {
            margin-top: 10px;
            font-size: 0.8em;
            opacity: 0.8;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideIn {
            from { 
                opacity: 0;
                transform: translateY(-50px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Scrollbar styling */
        .drivers-list-container::-webkit-scrollbar {
            width: 8px;
        }

        .drivers-list-container::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
            border-radius: 4px;
        }

        .drivers-list-container::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 4px;
        }

        .drivers-list-container::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }
        
        /* Location Alert Modal Styles */
        .location-alert-modal {
            max-width: 400px;
            text-align: center;
        }
        
        .location-alert-modal .modal-header {
            background: rgba(0,0,0,0.2);
            padding: 20px;
        }
        
        .location-alert-modal .modal-header h2 {
            margin: 0;
            color: white;
            font-weight: 600;
        }
        
        .modal-body {
            padding: 30px 20px;
            background: white;
            color: #333;
        }
        
        .alert-icon {
            font-size: 3rem;
            margin-bottom: 20px;
        }
        
        #location-alert-message {
            font-size: 1.1rem;
            margin-bottom: 25px;
            line-height: 1.5;
        }
        
        #location-alert-close {
            background: var(--primary-green);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        #location-alert-close:hover {
            background: var(--primary-green-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
    </style>
</head>
<body class="dashboard-page">
    <button class="hamburger" id="sidebarToggle" aria-label="Toggle Menu">☰</button>
    
    <div class="dashboard-container">
        <!-- Left Sidebar Navigation -->
        <nav class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo-container">
                    <img src="../assets/img/whitelogo.png" alt="TriGO Logo" class="logo-img">
                    <span class="logo-text"><span class="logo-go">Tri</span>GO</span>
                </div>
            </div>
            <div class="profile-card" onclick="window.location.href='profile.php'">
                <div class="avatar">
                    <span class="avatar-icon">👤</span>
                </div>
                <div class="profile-email"><?php echo htmlspecialchars($email); ?></div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="menu-link active">Book Tricycle</a></li>
                <li><a href="booking_history.php" class="menu-link">Booking History</a></li>
                <li><a href="feedback.php" class="menu-link">Feedback</a></li>
                <li><a href="../logout.php" class="menu-link">Logout</a></li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="container">
                <section class="welcome-banner">
                    <h1 class="banner-title">Welcome, <?php echo htmlspecialchars($full_name); ?>!</h1>
                    <p class="banner-subtitle">Ready to book your next tricycle ride in Mamburao? Service is available only within Mamburao barangays.</p>
                </section>

                <div class="content-grid">
                    <!-- Map Section -->
                    <div class="card map-section">
                        <div class="section-header">
                            <h2 class="card-title">Interactive Map</h2>
                            <p class="card-subtitle">Click on the map to set your pickup and drop-off locations</p>
                        </div>
                        <div class="map-container">
                            <div id="map"></div>
                            <!-- Real-time status indicator -->
                            <div class="realtime-indicator" id="realtimeIndicator">
                                <span class="indicator-dot"></span>
                                <span class="indicator-text">Real-time Updates Active</span>
                            </div>
                            <!-- User location button -->
                            <button id="locateUserBtn" class="locate-user-btn" title="Find My Location">
                                <span>📍</span>
                            </button>
                            
                            <!-- Tooltip for locate button -->
                            <div id="locateTooltip" style="
                                position: absolute;
                                bottom: 60px;
                                right: 10px;
                                background: rgba(0, 0, 0, 0.8);
                                color: white;
                                padding: 8px 12px;
                                border-radius: 4px;
                                font-size: 12px;
                                white-space: nowrap;
                                display: none;
                                z-index: 1001;
                            ">
                                Click to find your current location
                            </div>
                        </div>
                    </div>
                    <!-- Booking Form Section -->
                    <div class="card booking-section">
                        <div class="section-header">
                            <h2 class="card-title">Book a Tricycle</h2>
                            <p class="card-subtitle">Select your locations and confirm your booking</p>
                        </div>
                        <div class="booking-card">
                            <form id="booking-form" class="booking-form">
                                <div class="form-group">
                                    <label for="pickup">Pickup Location:</label>
                                    <div class="autocomplete">
                                        <input type="text" id="pickup" name="pickup" class="form-control" placeholder="Enter pickup location or click on the map" required>
                                    </div>
                                    <input type="hidden" id="pickup-lat" name="pickup-lat">
                                    <input type="hidden" id="pickup-lng" name="pickup-lng">
                                </div>
                                
                                <div class="form-group">
                                    <label for="dropoff">Drop-off Location:</label>
                                    <div class="autocomplete">
                                        <input type="text" id="dropoff" name="dropoff" class="form-control" placeholder="Enter drop-off location or click on the map" required>
                                    </div>
                                    <input type="hidden" id="dropoff-lat" name="dropoff-lat">
                                    <input type="hidden" id="dropoff-lng" name="dropoff-lng">
                                </div>
                                
                                <!-- Suggested Fare -->
                                <div class="form-group">
                                    <label for="suggested-fare">Suggested Fare (₱):</label>
                                    <input type="text" id="suggested-fare" name="suggested-fare" class="form-control" readonly>
                                </div>
                                
                                <!-- Estimated Time of Arrival -->
                                <div class="form-group">
                                    <label for="eta">Estimated Time of Arrival (minutes):</label>
                                    <input type="text" id="eta" name="eta" class="form-control" readonly>
                                </div>
                                
                                <!-- Number of Passengers -->
                                <div class="form-group">
                                    <label for="passengers">Number of Passengers:</label>
                                    <select id="passengers" name="passengers" class="form-control" required>
                                        <option value="">Select number of passengers</option>
                                        <option value="1">1 Passenger</option>
                                        <option value="2">2 Passengers</option>
                                        <option value="3">3 Passengers</option>
                                        <option value="4">4 Passengers</option>
                                        <option value="5">5 Passengers</option>
                                    </select>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-block" id="find-drivers-btn">Find Available Drivers</button>
                            </form>
                        </div>
                        
                        <!-- Available drivers section -->
                        <div class="available-drivers-section" id="availableDriversSection" style="display: none; margin-top: 20px;">
                            <h3>Available Drivers</h3>
                            <div id="drivers-list-container">
                                <p style="text-align: center; color: #666;">Select pickup and dropoff locations to find available drivers</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Drivers Modal -->
    <div id="drivers-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Available Drivers</h2>
                <p>Select a driver for your ride</p>
            </div>
            <span id="close-modal" class="close-modal">&times;</span>
            <div id="drivers-list" class="drivers-list-container">
                <p style="text-align: center; color: rgba(255,255,255,0.8);">Loading available drivers...</p>
            </div>
        </div>
    </div>

    <script>
        // Initialize the map with a default view
        let map = L.map('map').setView([13.1334, 120.6334], 15);
        
        // Store the default view for reference
        const defaultView = [13.1334, 120.6334];
        
        // Add OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        
        // Sidebar toggle
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.querySelector('.sidebar')?.classList.toggle('active');
        });
        
        document.querySelector('.main-content')?.addEventListener('click', () => {
            const sidebar = document.querySelector('.sidebar');
            if (sidebar?.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });
        
        // Variable to store user location marker
        let userLocationMarker = null;
        // Variable to store watch ID for continuous location tracking
        let watchId = null;
        
        // Function to get user's current location
        function getUserLocation() {
            console.log('Attempting to get user location...');
            
            if (navigator.geolocation) {
                console.log('Geolocation is supported by this browser');
                
                // Show loading indicator
                const indicator = document.getElementById('realtimeIndicator');
                if (indicator) {
                    indicator.classList.add('active');
                    indicator.querySelector('.indicator-text').textContent = 'Getting your current location...';
                }
                
                // Log navigator information
                console.log('Navigator geolocation object:', navigator.geolocation);
                
                // Force fresh location with no caching
                getLocationWithNoCache();
            } else {
                console.error('Geolocation is not supported by this browser.');
                
                // Update indicator
                const indicator = document.getElementById('realtimeIndicator');
                if (indicator) {
                    indicator.classList.remove('active');
                    indicator.querySelector('.indicator-text').textContent = 'Geolocation Not Supported';
                }
                
                alert('Geolocation is not supported by your browser. Please try a modern browser.');
            }
        }
        
        // Function to get location with no caching (forces fresh location)
        function getLocationWithNoCache() {
            // Method: High accuracy with no cached data
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    // Check if this is a fresh location (not cached)
                    const locationAge = Date.now() - position.timestamp;
                    console.log('Location age:', locationAge, 'ms');
                    
                    // If location is older than 30 seconds, it's likely cached
                    if (locationAge > 30000) {
                        console.warn('Location appears to be cached, requesting fresh location...');
                        // Try again with even stricter settings
                        navigator.geolocation.getCurrentPosition(
                            function(freshPosition) {
                                handleLocationSuccess(freshPosition);
                            },
                            function(error) {
                                console.error('Fresh location request failed:', error);
                                handleLocationError(error);
                            },
                            {
                                enableHighAccuracy: true,
                                timeout: 20000,
                                maximumAge: 0 // No caching at all
                            }
                        );
                    } else {
                        handleLocationSuccess(position);
                    }
                },
                function(error) {
                    console.error('Initial location request failed:', error);
                    handleLocationError(error);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0 // No caching at all
                }
            );
        }
        
        // Function to handle successful location detection
        function handleLocationSuccess(position) {
            console.log('Successfully got user location:', position);
            const userLat = position.coords.latitude;
            const userLng = position.coords.longitude;
            const accuracy = position.coords.accuracy;
            
            // Log coordinates
            console.log('User coordinates - Latitude:', userLat, 'Longitude:', userLng, 'Accuracy:', accuracy + 'm');
            
            // Check if coordinates are valid
            if (isNaN(userLat) || isNaN(userLng)) {
            console.error('Invalid coordinates received');
                alert('Received invalid location data. Please try again.');
                return;
            }
            
            // Update indicator
            const indicator = document.getElementById('realtimeIndicator');
            if (indicator) {
                indicator.classList.add('active');
                indicator.querySelector('.indicator-text').textContent = `Location Found (${Math.round(accuracy)}m accuracy)`;
            }
            
            // Remove existing user location marker if any
            if (userLocationMarker) {
                map.removeLayer(userLocationMarker);
            }
            
            // Add user location marker with pulsing effect
            userLocationMarker = L.marker([userLat, userLng], {
                title: 'Your Location',
                icon: L.divIcon({
                    className: 'user-location-marker',
                    html: `
                        <div style="
                            position: relative;
                            width: 20px;
                            height: 20px;
                        ">
                            <div style="
                                position: absolute;
                                top: 0;
                                left: 0;
                                width: 20px;
                                height: 20px;
                                background-color: #433B6B;
                                border-radius: 50%;
                                border: 2px solid white;
                                box-shadow: 0 0 5px rgba(0,0,0,0.5);
                                z-index: 100;
                            "></div>
                            <div style="
                                position: absolute;
                                top: -5px;
                                left: -5px;
                                width: 30px;
                                height: 30px;
                                background-color: rgba(67, 59, 107, 0.3);
                                border-radius: 50%;
                                animation: pulse 2s infinite;
                                z-index: 99;
                            "></div>
                        </div>
                    `,
                    iconSize: [30, 30],
                    iconAnchor: [15, 15]
                })
            }).addTo(map)
              .bindPopup(`Getting your location name...`)
              .openPopup();
              
            // Get the location name and update the popup
            getLocationName(userLat, userLng).then(placeName => {
                if (userLocationMarker) {
                    // For the popup, show a more detailed location name
                    getLocationNameFull(userLat, userLng).then(fullName => {
                        const detailedName = fullName && fullName.length > placeName.length ? fullName : placeName;
                        userLocationMarker.setPopupContent(`
                            <strong>Your Current Location</strong><br>
                            ${detailedName}<br>
                            Accuracy: ${Math.round(accuracy)}m<br>
                            Updated: ${new Date().toLocaleTimeString()}
                        `);
                    }).catch(() => {
                        userLocationMarker.setPopupContent(`
                            <strong>Your Current Location</strong><br>
                            ${placeName}<br>
                            Accuracy: ${Math.round(accuracy)}m<br>
                            Updated: ${new Date().toLocaleTimeString()}
                        `);
                    });
                }
            }).catch(error => {
                console.error('Error getting initial location name:', error);
                if (userLocationMarker) {
                    userLocationMarker.setPopupContent(`
                        <strong>Your Current Location</strong><br>
                        Lat: ${userLat.toFixed(6)}, Lng: ${userLng.toFixed(6)}<br>
                        Accuracy: ${Math.round(accuracy)}m<br>
                        Updated: ${new Date().toLocaleTimeString()}
                    `);
                }
            });
                    
            // Add a trail of previous positions (for visual effect)
            if (!window.locationTrail) {
                window.locationTrail = L.layerGroup().addTo(map);
            }
            
            // Center map on user location
            map.setView([userLat, userLng], 17); // Higher zoom level for better precision
            
            console.log('User location marker added to map at:', userLat, userLng);
            
            // Start watching for location changes after a delay
            setTimeout(startWatchingLocation, 3000);
        }
        
        // Function to handle location errors
        function handleLocationError(error) {
            console.error('Error getting user location:', error);
            
            // Update indicator
            const indicator = document.getElementById('realtimeIndicator');
            if (indicator) {
                indicator.classList.remove('active');
                indicator.classList.add('error');
                indicator.querySelector('.indicator-text').textContent = 'Location Unavailable';
            }
            
            let errorMessage = 'Could not get your location. ';
            
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    errorMessage += 'Location access was denied. Please enable location permissions for this site.';
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMessage += 'Location information is unavailable. Please check your device settings and ensure you have a clear view of the sky if using GPS.';
                    break;
                case error.TIMEOUT:
                    errorMessage += 'The request to get your location timed out. Please try again in an open area with a clear view of the sky.';
                    break;
                case error.UNKNOWN_ERROR:
                    errorMessage += 'An unknown error occurred. Please try again.';
                    break;
            }
            
            // Add technical details for debugging
            errorMessage += '\n\nTechnical details: ' + error.message + ' (Code: ' + error.code + ')';
            
            alert(errorMessage);
        }
        
        // Function to start watching user's location for continuous updates
        function startWatchingLocation() {
            // Clear any existing watch
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }
            
            if (navigator.geolocation && userLocationMarker) {
                console.log('Starting to watch user location...');
                
                // Update indicator to show we're tracking
                const indicator = document.getElementById('realtimeIndicator');
                if (indicator) {
                    indicator.classList.add('active');
                    indicator.querySelector('.indicator-text').textContent = 'Real-time Tracking Active';
                }
                
                // Use watchPosition with better error handling and no caching
                watchId = navigator.geolocation.watchPosition(
                    function(position) {
                        const userLat = position.coords.latitude;
                        const userLng = position.coords.longitude;
                        const accuracy = position.coords.accuracy;
                        const timestamp = new Date(position.timestamp);
                        
                        // Log updated coordinates
                        console.log('User location updated - Latitude:', userLat, 'Longitude:', userLng, 'Accuracy:', accuracy + 'm');
                        
                        // Check if coordinates are valid
                        if (isNaN(userLat) || isNaN(userLng)) {
                            console.error('Invalid coordinates received in watchPosition');
                            return;
                        }
                        
                        // Check if this is a fresh location (not cached)
                        const locationAge = Date.now() - position.timestamp;
                        if (locationAge > 30000) {
                            console.warn('Watched location appears to be cached, skipping update');
                            return;
                        }
                        
                        // Update marker position
                        userLocationMarker.setLatLng([userLat, userLng]);
                        
                        // Get location name and update popup content
                        getLocationName(userLat, userLng).then(placeName => {
                            // For the popup, show a more detailed location name
                            getLocationNameFull(userLat, userLng).then(fullName => {
                                const detailedName = fullName && fullName.length > placeName.length ? fullName : placeName;
                                // Update popup content with place name, accuracy, and update time
                                userLocationMarker.setPopupContent(`
                                    <strong>Your Current Location</strong><br>
                                    ${detailedName}<br>
                                    Accuracy: ${Math.round(accuracy)}m<br>
                                    Updated: ${timestamp.toLocaleTimeString()}
                                `);
                            }).catch(() => {
                                // Fallback to basic place name
                                userLocationMarker.setPopupContent(`
                                    <strong>Your Current Location</strong><br>
                                    ${placeName}<br>
                                    Accuracy: ${Math.round(accuracy)}m<br>
                                    Updated: ${timestamp.toLocaleTimeString()}
                                `);
                            });
                        }).catch(error => {
                            console.error('Error getting location name:', error);
                            // Fallback to coordinates only
                            userLocationMarker.setPopupContent(`
                                <strong>Your Current Location</strong><br>
                                Lat: ${userLat.toFixed(6)}, Lng: ${userLng.toFixed(6)}<br>
                                Accuracy: ${Math.round(accuracy)}m<br>
                                Updated: ${timestamp.toLocaleTimeString()}
                            `);
                        });
                        
                        // Add a small animation effect to show the update
                        if (userLocationMarker.getElement()) {
                            userLocationMarker.getElement().style.transform = 'scale(1.2)';
                            setTimeout(() => {
                                if (userLocationMarker.getElement()) {
                                    userLocationMarker.getElement().style.transform = 'scale(1)';
                                }
                            }, 300);
                        }
                        
                        // Add trail marker (every 3 updates to avoid clutter)
                        if (window.locationUpdateCount === undefined) {
                            window.locationUpdateCount = 0;
                        }
                        window.locationUpdateCount++;
                        
                        if (window.locationUpdateCount % 3 === 0) {
                            const trailMarker = L.circleMarker([userLat, userLng], {
                                radius: 3,
                                fillColor: '#433B6B',
                                color: '#fff',
                                weight: 1,
                                opacity: 0.7,
                                fillOpacity: 0.5
                            }).addTo(window.locationTrail);
                            
                            // Remove old trail markers (keep only last 30)
                            if (window.locationTrail.getLayers().length > 30) {
                                const firstLayer = window.locationTrail.getLayers()[0];
                                window.locationTrail.removeLayer(firstLayer);
                            }
                        }
                        
                        // Update indicator with accuracy and place name
                        const indicator = document.getElementById('realtimeIndicator');
                        if (indicator) {
                            getLocationName(userLat, userLng).then(placeName => {
                                // For real-time tracking, show a more complete but concise place name
                                let displayPlaceName = placeName;
                                
                                // If it's the generic "Unknown Location" or similar, show coordinates
                                if (placeName === 'Unknown Location' || placeName === 'Location Name Unavailable') {
                                    displayPlaceName = `(${userLat.toFixed(4)}, ${userLng.toFixed(4)})`;
                                } 
                                // If it's a short name, try to get more context
                                else if (placeName.length < 15) {
                                    // Try to get a more descriptive name from the full address
                                    getLocationNameFull(userLat, userLng).then(fullName => {
                                        if (fullName && fullName !== placeName && fullName.length > placeName.length && fullName.length < 50) {
                                            const parts = fullName.split(',');
                                            if (parts.length > 1) {
                                                // Show something like "Central Park, New York"
                                                displayPlaceName = `${parts[0]}, ${parts[1].trim()}`;
                                            } else {
                                                displayPlaceName = fullName;
                                            }
                                        }
                                        indicator.querySelector('.indicator-text').textContent = `${displayPlaceName} (${Math.round(accuracy)}m)`;
                                    }).catch(() => {
                                        indicator.querySelector('.indicator-text').textContent = `${placeName} (${Math.round(accuracy)}m)`;
                                    });
                                } else {
                                    indicator.querySelector('.indicator-text').textContent = `${placeName} (${Math.round(accuracy)}m)`;
                                }
                            }).catch(error => {
                                console.error('Error getting location name for indicator:', error);
                                // Fallback to coordinates
                                indicator.querySelector('.indicator-text').textContent = `(${userLat.toFixed(4)}, ${userLng.toFixed(4)}) (${Math.round(accuracy)}m)`;
                            });
                        }
                        
                        // Show a brief notification when location updates significantly
                        if (window.lastLat && window.lastLng) {
                            const distance = calculateDistance(window.lastLat, window.lastLng, userLat, userLng);
                            if (distance > 5) { // More than 5 meters
                                showLocationUpdateNotification(distance);
                            }
                        }
                        window.lastLat = userLat;
                        window.lastLng = userLng;
                        
                        console.log('User location updated:', userLat, userLng);
                    },
                    function(error) {
                        console.error('Error watching user location:', error);
                        
                        // Update indicator to show error
                        const indicator = document.getElementById('realtimeIndicator');
                        if (indicator) {
                            indicator.classList.remove('active');
                            indicator.classList.add('error');
                            indicator.querySelector('.indicator-text').textContent = 'Tracking Error';
                        }
                        
                        // Try to restart tracking after a delay
                        setTimeout(() => {
                            console.log('Attempting to restart location tracking...');
                            if (isTracking) {
                                startWatchingLocation();
                            }
                        }, 5000);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 8000,
                        maximumAge: 2000 // Even shorter maximum age for more frequent updates
                    }
                );
            } else {
                console.warn('Cannot start watching location: geolocation or marker not available');
                
                // Update indicator to show warning
                const indicator = document.getElementById('realtimeIndicator');
                if (indicator) {
                    indicator.classList.remove('active');
                    indicator.classList.add('warning');
                    indicator.querySelector('.indicator-text').textContent = 'Tracking Unavailable';
                }
            }
        }
        
        // Function to stop watching user's location
        function stopWatchingLocation() {
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
                
                // Update indicator
                const indicator = document.getElementById('realtimeIndicator');
                if (indicator) {
                    indicator.classList.remove('active');
                    indicator.querySelector('.indicator-text').textContent = 'Tracking Stopped';
                }
                
                console.log('Stopped watching user location');
            }
        }
        
        // Function to refresh location with high accuracy
        function refreshLocation() {
            console.log('Refreshing location with high accuracy...');
            
            // Update indicator
            const indicator = document.getElementById('realtimeIndicator');
            if (indicator) {
                indicator.classList.add('active');
                indicator.querySelector('.indicator-text').textContent = 'Getting your current location...';
            }
            
            // Clear existing watch
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }
            
            // Get fresh location with no caching
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    // Check if this is a fresh location (not cached)
                    const locationAge = Date.now() - position.timestamp;
                    console.log('Refreshed location age:', locationAge, 'ms');
                    
                    // If location is older than 30 seconds, it's likely cached
                    if (locationAge > 30000) {
                        console.warn('Refreshed location appears to be cached, requesting fresh location...');
                        // Try again with even stricter settings
                        navigator.geolocation.getCurrentPosition(
                            function(freshPosition) {
                                handleLocationSuccess(freshPosition);
                                
                                // Restart tracking
                                if (isTracking) {
                                    setTimeout(startWatchingLocation, 2000);
                                }
                            },
                            function(error) {
                                console.error('Fresh location request failed:', error);
                                handleLocationError(error);
                            },
                            {
                                enableHighAccuracy: true,
                                timeout: 20000,
                                maximumAge: 0 // No caching at all
                            }
                        );
                    } else {
                        handleLocationSuccess(position);
                        
                        // Restart tracking
                        if (isTracking) {
                            setTimeout(startWatchingLocation, 2000);
                        }
                    }
                },
                function(error) {
                    console.error('Error refreshing location:', error);
                    handleLocationError(error);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0 // No caching at all
                }
            );
        }
        
        // Function to clear location trail
        function clearLocationTrail() {
            if (window.locationTrail) {
                window.locationTrail.clearLayers();
            }
            window.locationUpdateCount = 0;
        }
        
        // Function to draw route between pickup and dropoff points using OSRM
        function drawRoute(pickupLat, pickupLng, dropoffLat, dropoffLng) {
            // Remove existing route if any
            if (routePolyline) {
                map.removeLayer(routePolyline);
            }
            
            // Use OpenStreetMap Routing API to get real road route
            const url = `https://router.project-osrm.org/route/v1/driving/${pickupLng},${pickupLat};${dropoffLng},${dropoffLat}?overview=full&geometries=geojson`;
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.routes && data.routes.length > 0) {
                        const route = data.routes[0];
                        const coordinates = route.geometry.coordinates.map(coord => [coord[1], coord[0]]);
                        
                        // Create polyline with styling
                        routePolyline = L.polyline(coordinates, {
                            color: '#2ecc71',
                            weight: 5,
                            opacity: 0.7,
                            dashArray: '10, 10'
                        }).addTo(map);
                        
                        // Fit map to show both points and the route
                        const bounds = L.latLngBounds(coordinates);
                        map.fitBounds(bounds, { padding: [50, 50] });
                    } else {
                        // Fallback to straight line if routing fails
                        console.warn('OSRM routing failed, using straight line');
                        const latlngs = [
                            [pickupLat, pickupLng],
                            [dropoffLat, dropoffLng]
                        ];
                        
                        routePolyline = L.polyline(latlngs, {
                            color: '#2ecc71',
                            weight: 5,
                            opacity: 0.7,
                            dashArray: '10, 10'
                        }).addTo(map);
                        
                        const bounds = L.latLngBounds(latlngs);
                        map.fitBounds(bounds, { padding: [50, 50] });
                    }
                })
                .catch(error => {
                    console.error('Error getting route:', error);
                    // Fallback to straight line if API fails
                    const latlngs = [
                        [pickupLat, pickupLng],
                        [dropoffLat, dropoffLng]
                    ];
                    
                    routePolyline = L.polyline(latlngs, {
                        color: '#2ecc71',
                        weight: 5,
                        opacity: 0.7,
                        dashArray: '10, 10'
                    }).addTo(map);
                    
                    const bounds = L.latLngBounds(latlngs);
                    map.fitBounds(bounds, { padding: [50, 50] });
                });
        }
        
        // Function to clear the route from the map
        function clearRoute() {
            if (routePolyline) {
                map.removeLayer(routePolyline);
                routePolyline = null;
            }
        }
        
        // Function to calculate distance between two points (in meters)
        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371e3; // Earth radius in meters
            const φ1 = lat1 * Math.PI/180;
            const φ2 = lat2 * Math.PI/180;
            const Δφ = (lat2-lat1) * Math.PI/180;
            const Δλ = (lon2-lon1) * Math.PI/180;
            
            const a = Math.sin(Δφ/2) * Math.sin(Δφ/2) +
                    Math.cos(φ1) * Math.cos(φ2) *
                    Math.sin(Δλ/2) * Math.sin(Δλ/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            
            return R * c;
        }
        
        // Function to show location update notification
        function showLocationUpdateNotification(distance) {
            // Create a temporary notification element
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: rgba(46, 204, 113, 0.9);
                color: white;
                padding: 12px 20px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 10000;
                font-size: 14px;
                font-weight: 500;
            `;
            notification.textContent = `Moved ${Math.round(distance)}m`;
            
            document.body.appendChild(notification);
            
            // Remove notification after delay
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 3000);
        }
        
        // Call getUserLocation when the page loads
        getUserLocation();
        
        // Add event listener for locate user button
        const locateUserBtn = document.getElementById('locateUserBtn');
        const locateTooltip = document.getElementById('locateTooltip');
        
        locateUserBtn.addEventListener('click', function() {
            // Add visual feedback when button is clicked
            const btn = this;
            const originalContent = btn.innerHTML;
            btn.innerHTML = '🔍';
            btn.style.backgroundColor = 'rgba(46, 204, 113, 0.9)';
            
            // Reset button after a delay
            setTimeout(() => {
                btn.innerHTML = originalContent;
                btn.style.backgroundColor = '';
            }, 1000);
            
            // Refresh location with high accuracy
            refreshLocation();
        });
        
        // Show tooltip on hover
        locateUserBtn.addEventListener('mouseenter', function() {
            if (locateTooltip) {
                locateTooltip.style.display = 'block';
            }
        });
        
        locateUserBtn.addEventListener('mouseleave', function() {
            if (locateTooltip) {
                // Only hide if it's not the initial tooltip
                setTimeout(function() {
                    if (!locateTooltip.textContent.includes('Click to find your current location')) {
                        locateTooltip.style.display = 'none';
                    }
                }, 1000);
            }
        });
        
        // Update the indicator text to show that location tracking is available
        // This will be called after the initial location request
        setTimeout(function() {
            const indicator = document.getElementById('realtimeIndicator');
            if (indicator && !indicator.querySelector('.indicator-text').textContent.includes('Active')) {
                indicator.classList.add('active');
                indicator.querySelector('.indicator-text').textContent = 'Location Tracking Available - Click 📍 to Find Your Location';
            }
            
            // Show tooltip for locate button
            const tooltip = document.getElementById('locateTooltip');
            if (tooltip) {
                tooltip.style.display = 'block';
                
                // Hide tooltip after 5 seconds
                setTimeout(function() {
                    tooltip.style.display = 'none';
                }, 5000);
            }
        }, 2000);
        
        // Handle form submission
        document.getElementById('booking-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const pickupLat = document.getElementById('pickup-lat').value;
            const pickupLng = document.getElementById('pickup-lng').value;
            const dropoffLat = document.getElementById('dropoff-lat').value;
            const dropoffLng = document.getElementById('dropoff-lng').value;
            const passengers = document.getElementById('passengers').value;
            const fare = document.getElementById('suggested-fare').value;
            const eta = document.getElementById('eta').value;
            
            if (!pickupLat || !pickupLng || !dropoffLat || !dropoffLng) {
                alert('Please set both pickup and drop-off locations on the map or by typing.');
                return;
            }
            
            if (!passengers) {
                alert('Please select the number of passengers.');
                return;
            }
            
            // Update button text and disable during search
            const findDriversBtn = document.getElementById('find-drivers-btn');
            const originalBtnText = findDriversBtn.textContent;
            findDriversBtn.textContent = 'Finding Drivers...';
            findDriversBtn.disabled = true;
            
            // Show the drivers modal
            showDriversModal(pickupLat, pickupLng, dropoffLat, dropoffLng, passengers, fare, eta);
            
            // Reset button after a short delay (for better UX)
            setTimeout(() => {
                findDriversBtn.textContent = originalBtnText;
                findDriversBtn.disabled = false;
            }, 1000);
        });
        
        // Add landmarks with click handlers
        const landmarks = [
            {
                name: "Mamburao Public Market",
                lat: 13.1345,
                lng: 120.6321
            },
            {
                name: "Provincial Capitol",
                lat: 13.1321,
                lng: 120.6345
            },
            {
                name: "Mamburao Central School",
                lat: 13.1356,
                lng: 120.6367
            },
            {
                name: "Mamburao Hospital",
                lat: 13.1312,
                lng: 120.6305
            },
            {
                name: "San Jose Port",
                lat: 13.1298,
                lng: 120.6289
            }
        ];
        
        // Add markers for landmarks
        landmarks.forEach(landmark => {
            const marker = L.marker([landmark.lat, landmark.lng]).addTo(map)
                .bindPopup(landmark.name);
                
            // Add click handler to set location when landmark is clicked
            marker.on('click', function() {
                setLocation(landmark);
            });
        });
        
        // Variables to store markers
        let pickupMarker = null;
        let dropoffMarker = null;
        let pickupLocationName = '';
        let dropoffLocationName = '';
        
        // Variable to store the route polyline
        let routePolyline = null;
        
        // Store driver markers for real-time updates
        let driverMarkers = {};
        
        // Function to check if coordinates are within Mamburao area (all 15 barangays)
        function isWithinMamburao(lat, lng) {
            // More restrictive bounds to ensure only Mamburao locations are allowed
            return lat >= 13.10 && lat <= 13.25 && lng >= 120.55 && lng <= 120.70;
        }
        
        // Function to update driver location on the map
        function updateDriverLocation(driverId, lat, lng) {
            if (isWithinMamburao(lat, lng)) {
                if (driverMarkers[driverId]) {
                    driverMarkers[driverId].setLatLng([lat, lng]);
                } else {
                    driverMarkers[driverId] = L.marker([lat, lng]).addTo(map)
                        .bindPopup('Driver ' + driverId);
                }
            } else {
                if (driverMarkers[driverId]) {
                    map.removeLayer(driverMarkers[driverId]);
                    delete driverMarkers[driverId];
                }
            }
        }
        
        // Function to fetch and update driver locations
        function fetchDriverLocations() {
            // Placeholder function - in a real implementation, this would fetch from the server
            console.log('Fetching driver locations...');
            // Simulate driver data for testing
            /*const drivers = [
                { id: 1, lat: 13.15, lng: 120.60 },
                { id: 2, lat: 13.20, lng: 120.65 }
            ];
            drivers.forEach(driver => {
                updateDriverLocation(driver.id, driver.lat, driver.lng);
            });*/
        }
        
        // Fetch driver locations every 10 seconds
        setInterval(fetchDriverLocations, 10000);
        
        // Initialize the map
        function initMap() {
            // Map is already initialized in the global scope
            fetchDriverLocations();
        }
        
        // Function to calculate fare and ETA based on distance
        function calculateFareAndETA(pickupLat, pickupLng, dropoffLat, dropoffLng) {
            // Calculate distance using Haversine formula
            const R = 6371e3; // Earth radius in meters
            const φ1 = pickupLat * Math.PI/180;
            const φ2 = dropoffLat * Math.PI/180;
            const Δφ = (dropoffLat-pickupLat) * Math.PI/180;
            const Δλ = (dropoffLng-pickupLng) * Math.PI/180;
            
            const a = Math.sin(Δφ/2) * Math.sin(Δφ/2) +
                    Math.cos(φ1) * Math.cos(φ2) *
                    Math.sin(Δλ/2) * Math.sin(Δλ/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            
            const distance = R * c; // Distance in meters
            const distanceKm = distance / 1000; // Convert to kilometers
            
            // Calculate fare: base fare of 15 pesos + 5 pesos per km
            const baseFare = 15;
            const perKmRate = 5;
            const fare = baseFare + (distanceKm * perKmRate);
            
            // Calculate ETA: assume 20 km/h average speed (3.33 m/s)
            const speed = 3.33; // meters per second
            const etaSeconds = distance / speed;
            const etaMinutes = Math.ceil(etaSeconds / 60);
            
            // Update the fare and ETA fields
            document.getElementById('suggested-fare').value = fare.toFixed(2);
            document.getElementById('eta').value = etaMinutes;
        }
        
        // Function to draw route between pickup and dropoff points using OSRM
        function drawRoute(pickupLat, pickupLng, dropoffLat, dropoffLng) {
            // Remove existing route if any
            if (routePolyline) {
                map.removeLayer(routePolyline);
            }
            
            // Use OpenStreetMap Routing API to get real road route
            const url = `https://router.project-osrm.org/route/v1/driving/${pickupLng},${pickupLat};${dropoffLng},${dropoffLat}?overview=full&geometries=geojson`;
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.routes && data.routes.length > 0) {
                        const route = data.routes[0];
                        const coordinates = route.geometry.coordinates.map(coord => [coord[1], coord[0]]);
                        
                        // Create polyline with styling
                        routePolyline = L.polyline(coordinates, {
                            color: '#2ecc71',
                            weight: 5,
                            opacity: 0.7,
                            dashArray: '10, 10'
                        }).addTo(map);
                        
                        // Fit map to show both points and the route
                        const bounds = L.latLngBounds(coordinates);
                        map.fitBounds(bounds, { padding: [50, 50] });
                    } else {
                        // Fallback to straight line if routing fails
                        console.warn('OSRM routing failed, using straight line');
                        const latlngs = [
                            [pickupLat, pickupLng],
                            [dropoffLat, dropoffLng]
                        ];
                        
                        routePolyline = L.polyline(latlngs, {
                            color: '#2ecc71',
                            weight: 5,
                            opacity: 0.7,
                            dashArray: '10, 10'
                        }).addTo(map);
                        
                        const bounds = L.latLngBounds(latlngs);
                        map.fitBounds(bounds, { padding: [50, 50] });
                    }
                })
                .catch(error => {
                    console.error('Error getting route:', error);
                    // Fallback to straight line if API fails
                    const latlngs = [
                        [pickupLat, pickupLng],
                        [dropoffLat, dropoffLng]
                    ];
                    
                    routePolyline = L.polyline(latlngs, {
                        color: '#2ecc71',
                        weight: 5,
                        opacity: 0.7,
                        dashArray: '10, 10'
                    }).addTo(map);
                    
                    const bounds = L.latLngBounds(latlngs);
                    map.fitBounds(bounds, { padding: [50, 50] });
                });
        }
        
        // Function to set location (either from landmark click or map click)
        function setLocation(locationData) {
            // Check if location is within Mamburao area (all 15 barangays)
            if (!isWithinMamburao(locationData.lat, locationData.lng)) {
                showLocationAlert();
                return;
            }
            
            // If neither pickup nor dropoff is set, set pickup
            if (!document.getElementById('pickup-lat').value) {
                setPickupLocation(locationData);
            }
            // If pickup is set but dropoff is not, set dropoff
            else if (!document.getElementById('dropoff-lat').value) {
                setDropoffLocation(locationData);
            }
            
            // Check if both pickup and dropoff are set to calculate fare and ETA
            const pickupLat = document.getElementById('pickup-lat').value;
            const pickupLng = document.getElementById('pickup-lng').value;
            const dropoffLat = document.getElementById('dropoff-lat').value;
            const dropoffLng = document.getElementById('dropoff-lng').value;
            
            if (pickupLat && pickupLng && dropoffLat && dropoffLng) {
                calculateFareAndETA(
                    parseFloat(pickupLat), 
                    parseFloat(pickupLng), 
                    parseFloat(dropoffLat), 
                    parseFloat(dropoffLng)
                );
            }
        }
        
        // Function to set pickup location
        function setPickupLocation(locationData) {
            // Check if location is within Mamburao area (all 15 barangays)
            if (!isWithinMamburao(locationData.lat, locationData.lng)) {
                showLocationAlert();
                return;
            }
            
            // Remove existing pickup marker if any
            if (pickupMarker) {
                map.removeLayer(pickupMarker);
            }
            
            // Add new pickup marker
            pickupMarker = L.marker([locationData.lat, locationData.lng], {
                title: 'Pickup Location'
            }).addTo(map)
              .bindPopup('Pickup: ' + locationData.name)
              .openPopup();
            
            // Update form fields
            pickupLocationName = locationData.name;
            document.getElementById('pickup').value = locationData.name;
            document.getElementById('pickup-lat').value = locationData.lat;
            document.getElementById('pickup-lng').value = locationData.lng;
            
            // Center map on the pickup location
            map.setView([locationData.lat, locationData.lng], 15);
            
            // Check if both pickup and dropoff are set to draw route
            const routeDropoffLat = document.getElementById('dropoff-lat').value;
            const routeDropoffLng = document.getElementById('dropoff-lng').value;
            if (routeDropoffLat && routeDropoffLng) {
                drawRoute(locationData.lat, locationData.lng, parseFloat(routeDropoffLat), parseFloat(routeDropoffLng));
            }
            
            // Check if both pickup and dropoff are set to calculate fare and ETA
            const pickupLat = document.getElementById('pickup-lat').value;
            const pickupLng = document.getElementById('pickup-lng').value;
            const dropoffLat = document.getElementById('dropoff-lat').value;
            const dropoffLng = document.getElementById('dropoff-lng').value;
            
            if (pickupLat && pickupLng && dropoffLat && dropoffLng) {
                calculateFareAndETA(
                    parseFloat(pickupLat), 
                    parseFloat(pickupLng), 
                    parseFloat(dropoffLat), 
                    parseFloat(dropoffLng)
                );
            }
        }
        
        // Function to set dropoff location
        function setDropoffLocation(locationData) {
            // Check if location is within Mamburao area (all 15 barangays)
            if (!isWithinMamburao(locationData.lat, locationData.lng)) {
                showLocationAlert();
                return;
            }
            
            // Remove existing dropoff marker if any
            if (dropoffMarker) {
                map.removeLayer(dropoffMarker);
            }
            
            // Add new dropoff marker
            dropoffMarker = L.marker([locationData.lat, locationData.lng], {
                title: 'Drop-off Location'
            }).addTo(map)
              .bindPopup('Drop-off: ' + locationData.name)
              .openPopup();
            
            // Update form fields
            dropoffLocationName = locationData.name;
            document.getElementById('dropoff').value = locationData.name;
            document.getElementById('dropoff-lat').value = locationData.lat;
            document.getElementById('dropoff-lng').value = locationData.lng;
            
            // Show available drivers section
            document.getElementById('availableDriversSection').style.display = 'block';
            
            // Draw route between pickup and dropoff points
            const routePickupLat = document.getElementById('pickup-lat').value;
            const routePickupLng = document.getElementById('pickup-lng').value;
            if (routePickupLat && routePickupLng) {
                drawRoute(parseFloat(routePickupLat), parseFloat(routePickupLng), locationData.lat, locationData.lng);
            }
            
            // Fetch and display available drivers
            // Use the existing variables that are already defined
            if (routePickupLat && routePickupLng && locationData.lat && locationData.lng) {
                // Calculate fare and ETA first
                calculateFareAndETA(parseFloat(routePickupLat), parseFloat(routePickupLng), locationData.lat, locationData.lng);
                
                // Then fetch drivers
                const fare = document.getElementById('suggested-fare').value;
                const eta = document.getElementById('eta').value;
                const passengers = document.getElementById('passengers').value || 1;
                
                fetchNearbyDrivers(parseFloat(routePickupLat), parseFloat(routePickupLng), locationData.lat, locationData.lng, passengers, fare, eta);
            }
            
            // Check if both pickup and dropoff are set to calculate fare and ETA
            const pickupLat = document.getElementById('pickup-lat').value;
            const pickupLng = document.getElementById('pickup-lng').value;
            const dropoffLat = document.getElementById('dropoff-lat').value;
            const dropoffLng = document.getElementById('dropoff-lng').value;
            
            if (pickupLat && pickupLng && dropoffLat && dropoffLng) {
                calculateFareAndETA(
                    parseFloat(pickupLat), 
                    parseFloat(pickupLng), 
                    parseFloat(dropoffLat), 
                    parseFloat(dropoffLng)
                );
            }
        }
        
        // Handle map clicks (for non-landmark locations)
        map.on('click', function(e) {
            console.log('Map clicked at coordinates:', e.latlng.lat, e.latlng.lng);
            
            // Check if clicked location is within Mamburao area (all 15 barangays)
            if (!isWithinMamburao(e.latlng.lat, e.latlng.lng)) {
                showLocationAlert();
                return;
            }
            
            // Show loading message while fetching place name
            const loadingMarker = L.marker([e.latlng.lat, e.latlng.lng]).addTo(map)
                .bindPopup('Getting location name...')
                .openPopup();
            
            // Get place name using reverse geocoding
            getLocationName(e.latlng.lat, e.latlng.lng)
                .then(placeName => {
                    console.log('Geocoding result:', placeName);
                    // Remove loading marker
                    map.removeLayer(loadingMarker);
                    
                    // Use the place name or fallback to coordinates
                    const locationName = placeName || `Location (${e.latlng.lat.toFixed(4)}, ${e.latlng.lng.toFixed(4)})`;
                    
                    const locationData = {
                        name: locationName,
                        lat: e.latlng.lat,
                        lng: e.latlng.lng
                    };
                    
                    setLocation(locationData);
                })
                .catch(error => {
                    console.error('Error getting location name:', error);
                    // Remove loading marker
                    map.removeLayer(loadingMarker);
                    
                    // Fallback to coordinates
                    const locationName = `Location (${e.latlng.lat.toFixed(4)}, ${e.latlng.lng.toFixed(4)})`;
                    
                    const locationData = {
                        name: locationName,
                        lat: e.latlng.lat,
                        lng: e.latlng.lng
                    };
                    
                    setLocation(locationData);
                });
        });
        
        // Function to get place name from coordinates using our server-side proxy
        function getLocationName(lat, lng) {
            return new Promise((resolve, reject) => {
                // Using our server-side geocoding proxy to avoid CORS issues
                // Use absolute path to ensure it works from any subdirectory
                const url = `../../src/api/geocode.php`;
                
                // Send POST request with JSON data
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        lat: lat,
                        lng: lng
                    })
                })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success && data.address) {
                            resolve(data.address);
                        } else {
                            resolve('Unknown Location');
                        }
                    })
                    .catch(error => {
                        console.error('Geocoding error:', error);
                        resolve('Location Name Unavailable');
                    });
            });
        }
        
        // Function to get full place name from coordinates (for more detailed location info)
        function getLocationNameFull(lat, lng) {
            return new Promise((resolve, reject) => {
                // Using our server-side geocoding proxy to avoid CORS issues
                // Use absolute path to ensure it works from any subdirectory
                const url = `../../src/api/geocode.php`;
                
                // Send POST request with JSON data
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        lat: lat,
                        lng: lng
                    })
                })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success && data.address) {
                            resolve(data.address);
                        } else {
                            resolve(null);
                        }
                    })
                    .catch(error => {
                        console.error('Geocoding error (full name):', error);
                        reject(error);
                    });
            });
        }
        
        // Function to geocode a location using our server-side proxy
        function geocodeLocation(address) {
            return new Promise((resolve, reject) => {
                // Using our server-side geocoding proxy to avoid CORS issues
                const url = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}&limit=1`;
                
                fetch(url)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data && data.length > 0 && data[0].lat && data[0].lon) {
                            resolve({
                                lat: parseFloat(data[0].lat),
                                lng: parseFloat(data[0].lon)
                            });
                        } else {
                            resolve(null);
                        }
                    })
                    .catch(error => {
                        console.error('Geocoding error:', error);
                        reject(error);
                    });
            });
        }
        
        // Function to get nearby drivers (deprecated - using fetchNearbyDrivers instead)
        function getNearbyDrivers() {
            console.warn('getNearbyDrivers is deprecated. Use fetchNearbyDrivers instead.');
            return Promise.resolve([]);
        }
        
        // Add event listeners for location input fields
        document.getElementById('pickup').addEventListener('input', function() {
            handleLocationInputWithAutocomplete('pickup');
        });
        
        // Function to show drivers modal
        function showDriversModal(pickupLat, pickupLng, dropoffLat, dropoffLng, passengers, fare, eta) {
            const modal = document.getElementById('drivers-modal');
            const driversList = document.getElementById('drivers-list');
            const closeModal = document.getElementById('close-modal');
            
            // Show loading state with more detailed message
            driversList.innerHTML = `
                <div style="text-align: center; padding: 20px;">
                    <div style="margin-bottom: 15px;">🔄</div>
                    <p style="color: rgba(255,255,255,0.8); font-size: 16px; margin: 0;">Finding all available drivers...</p>
                    <p style="color: rgba(255,255,255,0.6); font-size: 14px; margin: 5px 0 0 0;">Connecting you with approved drivers</p>
                </div>`;
            
            // Show the modal
            modal.style.display = 'block';
            
            // Close modal when close button is clicked
            closeModal.onclick = function() {
                modal.style.display = 'none';
            };
            
            // Close modal when clicking outside
            window.onclick = function(event) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            };
            
            // Fetch available drivers
            fetchNearbyDrivers(pickupLat, pickupLng, dropoffLat, dropoffLng, passengers, fare, eta);
        }
        
        // Function to fetch nearby drivers
        function fetchNearbyDrivers(pickupLat, pickupLng, dropoffLat, dropoffLng, passengers, fare, eta) {
            const driversList = document.getElementById('drivers-list');
            
            // Show loading message
            driversList.innerHTML = `
                <div style="text-align: center; padding: 20px;">
                    <div style="margin-bottom: 15px;">🔄</div>
                    <p style="color: rgba(255,255,255,0.8); font-size: 16px; margin: 0;">Finding all available drivers...</p>
                    <p style="color: rgba(255,255,255,0.6); font-size: 14px; margin: 5px 0 0 0;">Searching all approved drivers</p>
                </div>`;
            
            // Fetch drivers from the server
            fetch('../../src/api/get_drivers.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    pickup_lat: pickupLat,
                    pickup_lng: pickupLng,
                    dropoff_lat: dropoffLat,
                    dropoff_lng: dropoffLng
                })
            })
            .then(response => {
                // Check if response is JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    throw new Error('Server returned invalid response format');
                }
                return response.json();
            })
            .then(data => {
                if (data.success && data.drivers && data.drivers.length > 0) {
                    displayDriversList(data.drivers, pickupLat, pickupLng, dropoffLat, dropoffLng, passengers, fare, eta);
                } else {
                    const message = data.message || 'No drivers available at the moment. Please try again later.';
                    driversList.innerHTML = `
                        <div style="text-align: center; padding: 20px;">
                            <div style="margin-bottom: 15px;">⚠️</div>
                            <p style="color: rgba(255,255,255,0.8); font-size: 16px; margin: 0;">${message}</p>
                            <p style="color: rgba(255,255,255,0.6); font-size: 14px; margin: 5px 0 0 0;">Please try again in a few minutes</p>
                        </div>`;
                }
            })
            .catch(error => {
                console.error('Error fetching drivers:', error);
                driversList.innerHTML = `
                    <div style="text-align: center; padding: 20px;">
                        <div style="margin-bottom: 15px;">❌</div>
                        <p style="color: rgba(255,255,255,0.8); font-size: 16px; margin: 0;">Connection error occurred</p>
                        <p style="color: rgba(255,255,255,0.6); font-size: 14px; margin: 5px 0 0 0;">Please check your internet connection and try again</p>
                    </div>`;
            });
        }
        
        // Function to display drivers list
        function displayDriversList(drivers, pickupLat, pickupLng, dropoffLat, dropoffLng, passengers, fare, eta) {
            const driversList = document.getElementById('drivers-list');
            
            if (!drivers || drivers.length === 0) {
                driversList.innerHTML = `
                    <div style="text-align: center; padding: 20px;">
                        <div style="margin-bottom: 15px;">🚗</div>
                        <p style="color: rgba(255,255,255,0.8); font-size: 16px; margin: 0;">No drivers available at the moment</p>
                        <p style="color: rgba(255,255,255,0.6); font-size: 14px; margin: 5px 0 0 0;">Please try again later or adjust your location</p>
                    </div>`;
                return;
            }
            
            let driversHTML = '<div>';
            
            drivers.forEach(driver => {
                driversHTML += `
                    <div class="driver-card" 
                         onclick="selectDriver(${driver.user_id}, '${driver.full_name}', ${pickupLat}, ${pickupLng}, ${dropoffLat}, ${dropoffLng}, ${passengers}, ${fare}, ${eta})">
                        <div class="driver-info">
                            <div class="driver-details">
                                <h3>${driver.full_name}</h3>
                                <p>${driver.vehicle}</p>
                                <div class="driver-stats">
                                    <span>★ ${driver.rating || 'N/A'}</span>
                                    <span>${driver.distance} away</span>
                                </div>
                            </div>
                            <div class="driver-fare">
                                <div class="fare-amount">₱${parseFloat(fare).toFixed(2)}</div>
                                <div class="eta">ETA: ${driver.eta}</div>
                            </div>
                        </div>
                        <div class="driver-action">
                            Tap to select this driver
                        </div>
                    </div>
                `;
            });
            
            driversHTML += '</div>';
            driversList.innerHTML = driversHTML;
        }
        
        // Function to select a driver
        function selectDriver(driverId, driverName, pickupLat, pickupLng, dropoffLat, dropoffLng, passengers, fare, eta) {
            if (confirm(`Confirm booking with ${driverName}?`)) {
                // Close the modal
                document.getElementById('drivers-modal').style.display = 'none';
                
                // Submit the booking
                submitBookingWithDriver(driverId, pickupLat, pickupLng, dropoffLat, dropoffLng, passengers, fare, eta);
            }
        }
        
        // Function to submit booking with selected driver
        function submitBookingWithDriver(driverId, pickupLat, pickupLng, dropoffLat, dropoffLng, passengers, fare, eta) {
            // Show loading indicator
            const submitBtn = document.querySelector('#booking-form .btn-primary');
            const originalBtnText = submitBtn.textContent;
            submitBtn.textContent = 'Booking...';
            submitBtn.disabled = true;
            
            // Get location names
            const pickup = pickupLocationName || `(${pickupLat}, ${pickupLng})`;
            const dropoff = dropoffLocationName || `(${dropoffLat}, ${dropoffLng})`;
            
            // Prepare form data
            const formData = new FormData();
            formData.append('passenger_id', <?php echo $_SESSION['user_id']; ?>);
            formData.append('driver_id', driverId);
            formData.append('pickup_location', pickup);
            formData.append('dropoff_location', dropoff);
            formData.append('pickup_lat', pickupLat);
            formData.append('pickup_lng', pickupLng);
            formData.append('dropoff_lat', dropoffLat);
            formData.append('dropoff_lng', dropoffLng);
            formData.append('passengers', passengers);
            formData.append('fare', fare);
            formData.append('eta', eta);
            
            // Send booking request
            fetch('../../src/api/book_ride.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.message && data.message.includes('successfully')) {
                    alert(`Booking confirmed with driver! ${data.message}`);
                    // Reset form
                    document.getElementById('booking-form').reset();
                    document.getElementById('pickup-lat').value = '';
                    document.getElementById('pickup-lng').value = '';
                    document.getElementById('dropoff-lat').value = '';
                    document.getElementById('dropoff-lng').value = '';
                    document.getElementById('suggested-fare').value = '';
                    document.getElementById('eta').value = '';
                    document.getElementById('passengers').selectedIndex = 0;
                    
                    // Remove markers
                    if (pickupMarker) {
                        map.removeLayer(pickupMarker);
                        pickupMarker = null;
                    }
                    if (dropoffMarker) {
                        map.removeLayer(dropoffMarker);
                        dropoffMarker = null;
                    }
                    
                    // Hide available drivers section
                    document.getElementById('availableDriversSection').style.display = 'none';
                } else {
                    alert('Booking failed: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Booking error:', error);
                alert('An error occurred while booking. Please try again.');
            })
            .finally(() => {
                // Reset button
                submitBtn.textContent = originalBtnText;
                submitBtn.disabled = false;
            });
        }
        
        // Function to submit booking
        function submitBooking(pickup, dropoff, passengers, fare, eta) {
            // Show loading indicator
            const submitBtn = document.querySelector('#booking-form .btn-primary');
            const originalBtnText = submitBtn.textContent;
            submitBtn.textContent = 'Booking...';
            submitBtn.disabled = true;
            
            // Prepare form data
            const formData = new FormData();
            formData.append('passenger_id', <?php echo $_SESSION['user_id']; ?>);
            formData.append('pickup_location', pickup);
            formData.append('dropoff_location', dropoff);
            formData.append('pickup_lat', document.getElementById('pickup-lat').value);
            formData.append('pickup_lng', document.getElementById('pickup-lng').value);
            formData.append('dropoff_lat', document.getElementById('dropoff-lat').value);
            formData.append('dropoff_lng', document.getElementById('dropoff-lng').value);
            formData.append('passengers', passengers);
            formData.append('fare', fare);
            formData.append('eta', eta);
            
            // Send booking request
            fetch('../../src/api/book_ride.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.message && data.message.includes('successfully')) {
                    alert('Booking request sent successfully! Please wait for driver confirmation.');
                    // Reset form
                    document.getElementById('booking-form').reset();
                    document.getElementById('pickup-lat').value = '';
                    document.getElementById('pickup-lng').value = '';
                    document.getElementById('dropoff-lat').value = '';
                    document.getElementById('dropoff-lng').value = '';
                    document.getElementById('suggested-fare').value = '';
                    document.getElementById('eta').value = '';
                    document.getElementById('passengers').selectedIndex = 0;
                    
                    // Remove markers
                    if (pickupMarker) {
                        map.removeLayer(pickupMarker);
                        pickupMarker = null;
                    }
                    if (dropoffMarker) {
                        map.removeLayer(dropoffMarker);
                        dropoffMarker = null;
                    }
                    
                    // Clear route
                    clearRoute();
                    
                    // Hide available drivers section
                    document.getElementById('availableDriversSection').style.display = 'none';
                } else {
                    alert('Booking failed: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Booking error:', error);
                alert('An error occurred while booking. Please try again.');
            })
            .finally(() => {
                // Reset button
                submitBtn.textContent = originalBtnText;
                submitBtn.disabled = false;
            });
        }
        
        document.getElementById('pickup').addEventListener('change', function() {
            handleLocationInputChange('pickup');
        });
        
        document.getElementById('dropoff').addEventListener('input', function() {
            handleLocationInputWithAutocomplete('dropoff');
        });
        
        document.getElementById('dropoff').addEventListener('change', function() {
            handleLocationInputChange('dropoff');
        });
        
        // Function to handle location input change (when user selects from autocomplete)
        function handleLocationInputChange(fieldType) {
            const locationInput = document.getElementById(fieldType).value;
            if (!locationInput.trim()) return;
            
            // Show loading message
            const loadingMessage = fieldType === 'pickup' ? 'Getting pickup location...' : 'Getting drop-off location...';
            const originalButtonText = document.querySelector('.btn-primary').textContent;
            document.querySelector('.btn-primary').textContent = loadingMessage;
            
            // Geocode the location using our server-side proxy
            geocodeLocation(locationInput)
                .then(result => {
                    // Restore button text
                    document.querySelector('.btn-primary').textContent = originalButtonText;
                    
                    if (result) {
                        const locationData = {
                            name: locationInput,
                            lat: result.lat,
                            lng: result.lng
                        };
                        
                        // Set the location on the map
                        if (fieldType === 'pickup') {
                            setPickupLocation(locationData);
                        } else {
                            setDropoffLocation(locationData);
                        }
                    } else {
                        alert('Could not find the location. Please try another address or click on the map.');
                    }
                })
                .catch(error => {
                    // Restore button text
                    document.querySelector('.btn-primary').textContent = originalButtonText;
                    console.error('Geocoding error:', error);
                    alert('Error finding location. Please try another address or click on the map.');
                });
        }
        
        // Function to handle location input with autocomplete
        function handleLocationInputWithAutocomplete(fieldType) {
            const input = document.getElementById(fieldType);
            const val = input.value;
            
            // Close any already open lists of autocompleted values
            closeAllLists();
            
            if (!val) { return false; }
            // Show suggestions immediately, even with 1 character
            if (val.length < 1) { return false; }
            
            let currentFocus = -1;
            
            // Create a DIV element that will contain the items (values):
            const autocompleteList = document.createElement("DIV");
            autocompleteList.setAttribute("id", fieldType + "-autocomplete-list");
            autocompleteList.setAttribute("class", "autocomplete-items");
            input.parentNode.appendChild(autocompleteList);
            
            // Show loading message
            const loadingItem = document.createElement("DIV");
            loadingItem.innerHTML = "Searching...";
            autocompleteList.appendChild(loadingItem);
            
            // Get autocomplete suggestions
            getSuggestions(val)
                .then(suggestions => {
                    // Clear the list
                    autocompleteList.innerHTML = "";
                    
                    if (suggestions.length === 0) {
                        const noResultsItem = document.createElement("DIV");
                        noResultsItem.innerHTML = "No results found";
                        autocompleteList.appendChild(noResultsItem);
                        return;
                    }
                    
                    // For each suggestion, create a DIV element:
                    suggestions.forEach(suggestion => {
                        const suggestionItem = document.createElement("DIV");
                        suggestionItem.innerHTML = "<strong>" + suggestion.name + "</strong>";
                        suggestionItem.innerHTML += "<br>" + (suggestion.address || "");
                        
                        // Add a hidden input field that will hold the selected suggestion value and coordinates
                        suggestionItem.innerHTML += "<input type='hidden' value='" + suggestion.name + "' data-lat='" + suggestion.latitude + "' data-lng='" + suggestion.longitude + "'>";
                        
                        // Execute a function when someone clicks on the item value (DIV element):
                        suggestionItem.addEventListener("click", function(e) {
                            const hiddenInput = this.getElementsByTagName("input")[0];
                            // Insert the value for the autocomplete text field:
                            input.value = hiddenInput.value;
                            
                            // Close the list of autocompleted values,
                            closeAllLists();
                            
                            // Set the location directly on the map using the coordinates
                            const locationData = {
                                name: hiddenInput.value,
                                lat: parseFloat(hiddenInput.getAttribute('data-lat')),
                                lng: parseFloat(hiddenInput.getAttribute('data-lng'))
                            };
                            
                            if (fieldType === 'pickup') {
                                setPickupLocation(locationData);
                            } else {
                                setDropoffLocation(locationData);
                            }
                        });
                        
                        autocompleteList.appendChild(suggestionItem);
                    });
                })
                .catch(error => {
                    console.error('Autocomplete error:', error);
                    autocompleteList.innerHTML = "";
                    const errorItem = document.createElement("DIV");
                    errorItem.innerHTML = "Error loading suggestions";
                    autocompleteList.appendChild(errorItem);
                });
        }
        
        // Function to get suggestions from the server
        function getSuggestions(query) {
            return new Promise((resolve, reject) => {
                // Using our server-side geocoding proxy to avoid CORS issues
                const url = `/GOMORIDEE/api.php/autocomplete?query=${encodeURIComponent(query)}`;
                
                fetch(url)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success && data.suggestions) {
                            resolve(data.suggestions);
                        } else {
                            resolve([]);
                        }
                    })
                    .catch(error => {
                        console.error('Autocomplete error:', error);
                        reject(error);
                    });
            });
        }
        
        // Function to close all autocomplete lists in the document,
        // except the one passed as an argument:
        function closeAllLists(elmnt) {
            // Get all autocomplete items:
            const autocompleteItems = document.getElementsByClassName("autocomplete-items");
            
            // Remove each autocomplete item:
            for (let i = 0; i < autocompleteItems.length; i++) {
                if (elmnt != autocompleteItems[i] && elmnt != autocompleteItems[i].parentNode) {
                    autocompleteItems[i].parentNode.removeChild(autocompleteItems[i]);
                }
            }
        }
        
        // Execute a function when someone clicks in the document:
        document.addEventListener("click", function (e) {
            closeAllLists(e.target);
        });
        
        // Sidebar toggle
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.querySelector('.sidebar')?.classList.toggle('active');
        });
        
        document.querySelector('.main-content')?.addEventListener('click', () => {
            const sidebar = document.querySelector('.sidebar');
            if (sidebar?.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });
        
        // Add keyboard navigation for autocomplete
        document.addEventListener("keydown", function (e) {
            let activeItems = document.getElementsByClassName("autocomplete-items");
            if (activeItems.length === 0) return;
            
            let activeItem = document.querySelector(".autocomplete-active");
            let items = activeItems[0].getElementsByTagName("div");
            
            if (e.keyCode == 40) {
                // Arrow DOWN key
                currentFocus++;
                addActive(items);
            } else if (e.keyCode == 38) {
                // Arrow UP key
                currentFocus--;
                addActive(items);
            } else if (e.keyCode == 13) {
                // ENTER key
                e.preventDefault();
                if (currentFocus > -1 && items) {
                    items[currentFocus].click();
                }
            }
        });
        
        function addActive(items) {
            if (!items) return false;
            
            // Remove the "autocomplete-active" class from all items:
            removeActive(items);
            
            if (currentFocus >= items.length) currentFocus = 0;
            if (currentFocus < 0) currentFocus = (items.length - 1);
            
            // Add class "autocomplete-active":
            items[currentFocus].classList.add("autocomplete-active");
        }
        
        function removeActive(items) {
            for (let i = 0; i < items.length; i++) {
                items[i].classList.remove("autocomplete-active");
            }
        }
        
        // Function to set manual user location
        function setManualUserLocation(lat, lng) {
            // Check if location is within Mamburao area (all 15 barangays)
            if (!isWithinMamburao(lat, lng)) {
                showLocationAlert();
                return;
            }
            
            // Remove existing user location marker if any
            if (userLocationMarker) {
                map.removeLayer(userLocationMarker);
            }
            
            // Add user location marker with pulsing effect
            userLocationMarker = L.marker([lat, lng], {
                title: 'Your Location',
                icon: L.divIcon({
                    className: 'user-location-marker',
                    html: `
                        <div style="
                            position: relative;
                            width: 20px;
                            height: 20px;
                        ">
                            <div style="
                                position: absolute;
                                top: 0;
                                left: 0;
                                width: 20px;
                                height: 20px;
                                background-color: #433B6B;
                                border-radius: 50%;
                                border: 2px solid white;
                                box-shadow: 0 0 5px rgba(0,0,0,0.5);
                                z-index: 100;
                            "></div>
                            <div style="
                                position: absolute;
                                top: -5px;
                                left: -5px;
                                width: 30px;
                                height: 30px;
                                background-color: rgba(67, 59, 107, 0.3);
                                border-radius: 50%;
                                animation: pulse 2s infinite;
                                z-index: 99;
                            "></div>
                        </div>
                    `,
                    iconSize: [30, 30],
                    iconAnchor: [15, 15]
                })
            }).addTo(map)
              .bindPopup('Your Current Location')
              .openPopup();
            
            // Center map on user location
            map.setView([lat, lng], 15);
            
            // Update indicator
            const indicator = document.getElementById('realtimeIndicator');
            if (indicator) {
                indicator.classList.add('active');
                indicator.querySelector('.indicator-text').textContent = 'Manual Location Set';
            }
            
            console.log('Manual user location set:', lat, lng);
            
            // Start watching for location changes
            setTimeout(startWatchingLocation, 2000);
        }
    </script>
    
    <!-- Location Alert Modal -->
    <div id="location-alert-modal" class="modal">
        <div class="modal-content location-alert-modal">
            <div class="modal-header">
                <h2>Location Alert</h2>
            </div>
            <div class="modal-body">
                <div class="alert-icon">⚠️</div>
                <p id="location-alert-message">Location is non-serviceable. Please choose a location within Mamburao.</p>
                <button id="location-alert-close" class="btn btn-primary">OK</button>
            </div>
        </div>
    </div>
    
    <script>
        // Location Alert Modal Functions
        function showLocationAlert() {
            const modal = document.getElementById('location-alert-modal');
            modal.style.display = 'block';
        }
        
        function hideLocationAlert() {
            const modal = document.getElementById('location-alert-modal');
            modal.style.display = 'none';
        }
        
        // Close modal when close button is clicked
        document.getElementById('location-alert-close').addEventListener('click', hideLocationAlert);
        
        // Close modal when clicking outside
        document.getElementById('location-alert-modal').addEventListener('click', function(event) {
            if (event.target === this) {
                hideLocationAlert();
            }
        });
    </script>
</body>
</html>