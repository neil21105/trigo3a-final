<?php
// Driver Homepage
include_once '../../src/middleware/auth.php';

// Ensure only drivers can access this page
requireRole('driver');

// Include database connection
include_once '../../src/config/database.php';

// Fetch user details including profile picture and vehicle information
try {
    $database = new Database();
    $pdo = $database->connect();
        
    // Fetch user profile picture
    $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->execute([$logged_in_user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
    // Fetch driver application details (vehicle information)
    $stmt = $pdo->prepare("SELECT toda_id, plate_number, vehicle_make, vehicle_model, status FROM driver_applications WHERE user_id = ?");
    $stmt->execute([$logged_in_user_id]);
    $driver_application = $stmt->fetch(PDO::FETCH_ASSOC);
        
    // If no application exists, set defaults
    if (!$driver_application) {
        $driver_application = [
            'toda_id' => '',
            'plate_number' => '',
            'vehicle_make' => '',
            'vehicle_model' => '',
            'status' => 'pending'
        ];
    }
} catch (Exception $e) {
    $user = null;
    $driver_application = [
        'toda_id' => '',
        'plate_number' => '',
        'vehicle_make' => '',
        'vehicle_model' => '',
        'status' => 'pending'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Dashboard - TriGO</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css" />
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
    <!-- Add Firebase client script -->
    <script src="../assets/js/firebase-client.js"></script>
</head>
<body class="dashboard-body">
    <button class="hamburger" id="sidebarToggle" aria-label="Toggle Menu">☰</button>
    
    <div class="dashboard-container">
        <!-- Navigation -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <div class="logo-container">
                    <img src="../assets/img/whitelogo.png" alt="TriGO Logo" class="logo-img">
                    <span class="logo-text"><span class="logo-go">Tri</span>GO</span>
                </div>
            </div>
            <div class="profile-card" onclick="window.location.href='profile.php'">
                <div class="avatar">
                    <?php if (!empty($user['profile_picture'])): ?>
                        <img src="../../public/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture" class="profile-img">
                    <?php else: ?>
                        <span class="avatar-icon">👤</span>
                    <?php endif; ?>
                </div>
                <div class="profile-email"><?php echo htmlspecialchars($logged_in_user_email); ?></div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="driver_home.php" class="menu-link active">Home</a></li>
                <li><a href="bookings.php" class="menu-link">History</a></li>
                <li><a href="feedback.php" class="menu-link">Feedback</a></li>
                <li><a href="appeals.php" class="menu-link">Appeals</a></li>
                <li><a href="profile.php" class="menu-link">Profile</a></li>
                <li><a href="../logout.php" class="menu-link">Logout</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="dashboard-main">
            <div class="container">
                <!-- Welcome Message -->
                <section class="welcome-banner">
                    <h1 class="banner-title">Hello, <?php echo htmlspecialchars($logged_in_user_name); ?>!</h1>
                    <p class="banner-subtitle">Ready to accept your next tricycle request?</p>
                </section>

                <div class="content-grid">
                    <section class="card interactive-map">
                        <h2 class="card-title">Your Location</h2>
                        <p class="card-subtitle">Location tracking and active status</p>
                        <div class="map-wrapper">
                            <div class="tracking-pill" id="trackingStatus">Real-time Tracking Active</div>
                            <div id="map"></div>
                        </div>
                        <div class="status-indicator">
                            <span class="status-dot online"></span>
                            <span class="status-text">Online</span>
                        </div>
                    </section>

                    <section class="card requests-card">
                        <h2 class="card-title">Ride Requests</h2>
                        <div class="request-container" id="requestsContainer">
                            <div class="request-item">
                                <div class="request-info">
                                    <div class="passenger-name">No ride requests</div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Vehicle Info & History -->
                <div class="dashboard-grid">
                    <section class="vehicle-section">
                        <div class="card">
                            <h2 class="card-title">Vehicle Information</h2>
                            <div class="vehicle-info">
                                <p><strong>TODA Number:</strong> <?php echo !empty($driver_application['toda_id']) ? htmlspecialchars($driver_application['toda_id']) : 'Not assigned'; ?></p>
                                <p><strong>Plate Number:</strong> <?php echo !empty($driver_application['plate_number']) ? htmlspecialchars($driver_application['plate_number']) : 'Not provided'; ?></p>
                                <p><strong>Model:</strong> <?php echo (!empty($driver_application['vehicle_make']) || !empty($driver_application['vehicle_model'])) ? htmlspecialchars(($driver_application['vehicle_make'] ?? '') . ' ' . ($driver_application['vehicle_model'] ?? '')) : 'Not specified'; ?></p>
                                <p><strong>Status:</strong> <span class="status-<?php echo $driver_application['status'] === 'approved' ? 'approved' : 'pending'; ?>"><?php echo ucfirst(htmlspecialchars($driver_application['status'])); ?></span></p>
                            </div>
                        </div>
                    </section>

                    <section class="history-section">
                        <div class="card">
                            <h2 class="card-title">Recent Activity</h2>
                            <div class="activity-item">
                                <div class="activity-info">
                                    <span class="activity-date">Nov 15, 2023</span>
                                    <span class="activity-route">Market → Home</span>
                                </div>
                                <div class="activity-price">₱50.00</div>
                            </div>
                            <div class="activity-item">
                                <div class="activity-info">
                                    <span class="activity-date">Nov 15, 2023</span>
                                    <span class="activity-route">School → Market</span>
                                </div>
                                <div class="activity-price">₱40.00</div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>

        <style>
            :root{--green:#2ecc71;--teal:#1abc9c;--dark:#2c3e50;--muted:#7f8c8d;--bg:#eafaf1;--card:#fff;--shadow:0 10px 20px rgba(0,0,0,0.08);--radius:16px;}
            
            .dashboard-body{font-family:'Poppins',sans-serif;margin:0;min-height:100vh;background:#f4fbf7;}
            .sidebar{position:fixed;left:0;top:0;bottom:0;width:260px;background:linear-gradient(180deg,var(--teal),var(--green));padding:24px 16px;box-shadow:0 0 20px rgba(0,0,0,0.1);display:flex;flex-direction:column;gap:16px;z-index:1050;}
            .sidebar-header .logo-container{display:flex;align-items:center;justify-content:center;gap:8px;color:#fff;flex-direction:column;text-align:center;}
            .logo-img{height:32px;filter:brightness(0) invert(1);}.logo-text{font-size:18px;font-weight:700;color:#fff;}.logo-go{color:#0e8f6f;}
            .profile-card{background:rgba(255,255,255,0.15);border-radius:12px;padding:14px;display:flex;flex-direction:column;align-items:center;gap:8px;color:#fff;text-align:center;cursor: pointer;}
            .avatar{width:56px;height:56px;border-radius:50%;background:rgba(255,255,255,0.3);display:flex;align-items:center;justify-content:center;font-size:24px;overflow: hidden;flex-shrink: 0;}
            .profile-img{width:100%;height:100%;object-fit:cover;display: block;}
            .profile-email{font-size:11px;word-break:break-all;opacity:0.95;line-height:1.3;}
            .sidebar-menu{list-style:none;display:flex;flex-direction:column;gap:8px;margin:0;padding:0;}
            .menu-link{display:block;padding:9px 12px;border-radius:999px;color:#fff;text-decoration:none;font-weight:600;opacity:0.9;background:transparent;border:1px solid rgba(255,255,255,0.25);font-size:0.75rem;text-align:center;transition:all .2s ease;}
            .menu-link:hover{opacity:1;background:rgba(255,255,255,0.12);}.menu-link.active{background:#ffffff;color:#0e8f6f;border-color:transparent;box-shadow:var(--shadow);}
            .dashboard-main{margin-left:260px;padding:24px;}.container{max-width:1200px;margin:0 auto;}
            .welcome-banner{background:var(--bg);border-radius:var(--radius);box-shadow:var(--shadow);padding:24px;margin-bottom:24px;text-align:center;border:1px solid #ddf5e6;}
            .banner-title{margin:0;color:#1f9e62;font-size:1.1rem;font-weight:800;}.banner-subtitle{margin:6px 0 0;color:var(--muted);font-size:0.7rem;}
            .content-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;}
            .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;border:1px solid #edf7ef;}
            .card-title{margin:0 0 6px;color:#1f9e62;font-size:1rem;font-weight:800;}.card-subtitle{margin:0 0 12px;color:var(--muted);font-size:0.7rem;}
            .map-wrapper{position:relative;margin-bottom:10px;}
            .tracking-pill{position:absolute;top:12px;left:12px;background:#27ae60;color:#fff;padding:10px 14px;border-radius:999px;font-weight:700;font-size:13px;box-shadow:var(--shadow);z-index: 1000;}
            .tracking-pill.inactive{background:#e74c3c;}
            #map{height:360px;border-radius:12px;background:#e3e9ef url('https://maps.gstatic.com/tactile/pane/default.png') center/cover no-repeat;border:1px solid #dde6ee;}
            .status-indicator{display:flex;align-items:center;gap:8px;margin-top:8px;}
            .status-dot{width:12px;height:12px;border-radius:50%;background:var(--green);} .status-text{font-weight:700;color:var(--dark);}        
            
            /* Updated ride request styles */
            .request-item{padding:16px;border:1px solid #ecf0f1;border-radius:12px;margin-bottom:12px;background:#fff;}
            .passenger-details{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;}
            .passenger-name{font-weight:700;color:var(--dark);font-size:1rem;}
            .request-id{font-size:0.8rem;color:var(--muted);}
            .request-route{margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid #eee;}
            .location-pair{display:flex;margin-bottom:6px;}
            .location-label{font-weight:600;width:70px;color:var(--dark);font-size:0.85rem;}
            .location-label.pickup{color:#27ae60;}
            .location-label.dropoff{color:#e74c3c;}
            .location-name{flex:1;font-size:0.85rem;color:var(--muted);}
            .request-details{display:grid;grid-template-columns:repeat(3, 1fr);gap:8px;margin-bottom:16px;}
            .detail-item{display:flex;flex-direction:column;}
            .detail-label{font-size:0.7rem;color:var(--muted);margin-bottom:2px;}
            .detail-value{font-size:0.85rem;font-weight:600;color:var(--dark);}
            .request-actions{display:flex;gap:8px;}
            .btn{padding:10px 12px;border:none;border-radius:10px;font-family:'Poppins',sans-serif;font-weight:700;cursor:pointer;transition:all .2s ease;text-align:center;font-size:0.75rem;flex:1;}
            .btn-accept{background:var(--green);color:#fff;} 
            .btn-decline{background:#e74c3c;color:#fff;}
            .btn-secondary{background:#95a5a6;color:#fff;}
            .btn-accept:hover{background:#27ae60;}
            .btn-decline:hover{background:#c0392b;}
            .btn-secondary:hover{background:#7f8c8d;}
            
            .vehicle-info p{margin:8px 0;font-size:0.8rem;color:var(--dark);}
            .status-approved{color:var(--green);font-weight:700;}
            .activity-item{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #eee;}
            .activity-item:last-child{border-bottom:none;}
            .activity-info{flex:1;}
            .activity-date{display:block;font-size:0.7rem;color:var(--muted);margin-bottom:4px;}
            .activity-route{display:block;font-weight:600;color:var(--dark);font-size:0.8rem;}
            .activity-price{font-weight:700;color:var(--green);font-size:0.9rem;}
            .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100;cursor:pointer;}
            
            /* Modal Styles */
            .modal-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.7);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 2000;
            }
            
            .modal-content {
                background: white;
                border-radius: 12px;
                max-width: 500px;
                width: 90%;
                max-height: 90vh;
                overflow-y: auto;
            }
            
            .modal-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 20px;
                border-bottom: 1px solid #eee;
            }
            
            .modal-header h3 {
                margin: 0;
                color: var(--dark);
            }
            
            .modal-close {
                font-size: 24px;
                cursor: pointer;
                color: #999;
            }
            
            .modal-body {
                padding: 20px;
            }
            
            .modal-footer {
                padding: 20px;
                border-top: 1px solid #eee;
                display: flex;
                gap: 10px;
                justify-content: flex-end;
            }
            
            .ride-detail-section {
                margin-bottom: 20px;
            }
            
            .ride-detail-section h4 {
                margin: 0 0 15px 0;
                color: var(--dark);
                border-bottom: 1px solid #eee;
                padding-bottom: 8px;
            }
            
            .passenger-info {
                display: flex;
                align-items: center;
                gap: 15px;
            }
            
            .passenger-avatar {
                width: 60px;
                height: 60px;
                border-radius: 50%;
                object-fit: cover;
                border: 3px solid #ddd;
            }
            
            .passenger-avatar-default {
                width: 60px;
                height: 60px;
                border-radius: 50%;
                background: #ddd;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 24px;
                border: 3px solid #ddd;
            }
            
            .passenger-details .passenger-name {
                font-size: 1.2rem;
                margin: 0;
            }
            
            .route-details {
                display: flex;
                flex-direction: column;
                gap: 15px;
            }
            
            .location-item {
                display: flex;
                flex-direction: column;
            }
            
            .location-label {
                font-weight: 600;
                font-size: 0.9rem;
                margin-bottom: 5px;
            }
            
            .location-label.pickup {
                color: #27ae60;
            }
            
            .location-label.dropoff {
                color: #e74c3c;
            }
            
            .location-address {
                background: #f8f9fa;
                padding: 10px;
                border-radius: 8px;
                border-left: 3px solid #27ae60;
            }
            
            .location-address:last-child {
                border-left-color: #e74c3c;
            }
            
            .ride-info-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            
            .info-item {
                display: flex;
                flex-direction: column;
            }
            
            .info-label {
                font-size: 0.8rem;
                color: var(--muted);
                margin-bottom: 5px;
            }
            
            .info-value {
                font-weight: 600;
                color: var(--dark);
            }
            
            .status-pending {
                color: #f39c12;
                background: #fef9e7;
                padding: 3px 8px;
                border-radius: 4px;
                font-size: 0.8rem;
            }
            
            .status-accepted {
                color: #27ae60;
                background: #eafaf1;
                padding: 3px 8px;
                border-radius: 4px;
                font-size: 0.8rem;
            }
            
            .status-completed {
                color: #2980b9;
                background: #ebf5fb;
                padding: 3px 8px;
                border-radius: 4px;
                font-size: 0.8rem;
            }
            
            @media(max-width:992px){
                .hamburger{display:block;}
                .dashboard-main{margin-left:0;padding:12px;}
                .sidebar{position:fixed;left:0;top:0;height:100vh;width:100%;max-width:260px;transform:translateX(-100%);transition:transform 0.3s ease;z-index:1050;}
                .sidebar.active{transform:translateX(0);}
                .content-grid{grid-template-columns:1fr;}
                .request-details{grid-template-columns:1fr;}
                .ride-info-grid{grid-template-columns:1fr;}
            }
        </style>
        <style>
            .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100}
            @media(max-width:992px){.hamburger{display:block} .dashboard-main{margin-left:0} .sidebar{transform:translateX(0);transition:transform .25s ease} .sidebar.collapsed{transform:translateX(-100%)} }
        </style>
        <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
        <script>
        // Global variables
        const USER_ID = <?php echo json_encode($logged_in_user_id); ?>;
        const ROLE = <?php echo json_encode($logged_in_user_role); ?>;
        let map = null;
        let userMarker = null;
        let passengerMarkers = {};
        let firebaseClient = null;
        let locationWatchId = null;
        let trackingActive = true;
        
        document.addEventListener('DOMContentLoaded', () => {
            // Initialize Firebase client only if it's available
            if (typeof FirebaseLocationClient !== 'undefined') {
                firebaseClient = new FirebaseLocationClient(USER_ID, ROLE);
                
                // Initialize Firebase
                firebaseClient.initialize().then(() => {
                    console.log('Firebase initialized successfully for driver');
                    updateTrackingStatus(true);
                }).catch(error => {
                    console.error('Error initializing Firebase for driver:', error);
                    updateTrackingStatus(false);
                });
                
                // Set up Firebase event handlers
                firebaseClient.onConnectionStatusChange = function(connected) {
                    console.log('Firebase connection status changed:', connected ? 'Connected' : 'Disconnected');
                    updateTrackingStatus(connected);
                };
            } else {
                console.warn('FirebaseLocationClient not available, continuing without Firebase');
                updateTrackingStatus(false);
            }
            
            // Initialize map
            initMap();
            
            // Start location tracking
            startLocationTracking();
            
            // Set up periodic updates
            setInterval(() => {
                if (trackingActive) {
                    updateLocationAndRequests();
                }
            }, 5000); // Update every 5 seconds
            
            // Check for notifications
            setInterval(() => {
                checkNotifications();
            }, 10000); // Check notifications every 10 seconds
        });
        
        function initMap() {
            const mapContainer = document.getElementById('map');
            if (!mapContainer) {
                console.error('Map container not found');
                return;
            }
            
            // Check if Leaflet is loaded
            if (typeof L === 'undefined') {
                console.error('Leaflet library not loaded');
                mapContainer.innerHTML = '<div style="color: red; text-align: center; padding: 20px;">Map library failed to load. Please refresh the page.</div>';
                return;
            }
            
            // Mamburao coordinates (center of Mamburao, Occidental Mindoro)
            const MAMBURAO_CENTER = [13.2233, 120.5960];
            const MAMBURAO_BOUNDS = [
                [13.15, 120.50], // Southwest corner
                [13.30, 120.70]  // Northeast corner
            ];
            
            // Initialize map centered on Mamburao
            map = L.map(mapContainer, {
                center: MAMBURAO_CENTER,
                zoom: 14,
                maxBounds: MAMBURAO_BOUNDS,
                maxBoundsViscosity: 1.0
            });
            
            // Add OpenStreetMap tiles
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                maxZoom: 18
            }).addTo(map);
            
            // Add a rectangle to show the serviceable area
            L.rectangle(MAMBURAO_BOUNDS, {
                color: "#27ae60",
                weight: 2,
                fillOpacity: 0.1
            }).addTo(map).bindPopup("Serviceable Area: Mamburao, Occidental Mindoro");
            
            // Add a marker for Mamburao center
            L.marker(MAMBURAO_CENTER).addTo(map)
                .bindPopup("Mamburao Town Center")
                .openPopup();
                
            // Restrict map view to Mamburao area
            map.setMaxBounds(MAMBURAO_BOUNDS);
            map.on('drag', function() {
                map.panInsideBounds(MAMBURAO_BOUNDS, { animate: false });
            });
            
            console.log('Map initialized successfully');
        }
        
        // Helper function to check if coordinates are within Mamburao bounds
        function isWithinMamburao(lat, lng) {
            return lat >= 13.05 && lat <= 13.40 && lng >= 120.40 && lng <= 120.80;
        }
        
        // Improved function to get address from coordinates using our server-side API
        async function getAddressFromCoordinates(lat, lng) {
            try {
                // Use our server-side geocoding API to avoid CORS issues and rate limiting
                const response = await fetch('../../src/api/geocode.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        lat: lat,
                        lng: lng
                    })
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                
                if (data.success && data.address) {
                    return data.address;
                }
                
                // Fallback to coordinates if no address found
                return `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            } catch (error) {
                console.error('Error getting address:', error);
                // Return coordinates as fallback
                return `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            }
        }

        function startLocationTracking() {
            if (navigator.geolocation) {
                // Get initial position
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        // Check if location is within Mamburao bounds
                        if (isWithinMamburao(lat, lng)) {
                            updateUserLocation(lat, lng);
                            getRideRequests(lat, lng);
                        } else {
                            // Fallback to Mamburao center if outside bounds
                            console.log('Location outside Mamburao, using Mamburao center');
                            updateUserLocation(13.2233, 120.5960);
                            getRideRequests(13.2233, 120.5960);
                        }
                    },
                    (error) => {
                        console.error('Error getting initial location:', error);
                        // Fallback to Mamburao center
                        updateUserLocation(13.2233, 120.5960);
                        getRideRequests(13.2233, 120.5960);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 60000
                    }
                );
                
                // Watch position for continuous updates
                locationWatchId = navigator.geolocation.watchPosition(
                    (position) => {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        // Check if location is within Mamburao bounds
                        if (isWithinMamburao(lat, lng)) {
                            updateUserLocation(lat, lng);
                            getRideRequests(lat, lng);
                        } else {
                            // Continue using last known valid location within Mamburao
                            console.log('Location outside Mamburao bounds, keeping current location');
                        }
                    },
                    (error) => {
                        console.error('Watch position error:', error);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 60000
                    }
                );
            } else {
                // Fallback if geolocation is not supported
                console.warn('Geolocation not supported');
                updateUserLocation(13.2233, 120.5960);
                getRideRequests(13.2233, 120.5960);
            }
        }
        
        function updateUserLocation(lat, lng) {
            if (!map) return;
            
            // Check if location is within Mamburao bounds
            if (!isWithinMamburao(lat, lng)) {
                console.log('Attempted to update location outside Mamburao bounds');
                // Use Mamburao center instead
                lat = 13.2233;
                lng = 120.5960;
            }
            
            // Update user marker
            if (userMarker) {
                userMarker.setLatLng([lat, lng]);
                // Update popup with current address
                getAddressFromCoordinates(lat, lng).then(address => {
                    userMarker.setPopupContent(`<b>Your Current Location</b><br>${address}`);
                });
            } else {
                // Check if user has a profile picture
                const profilePicture = <?php echo json_encode(!empty($user['profile_picture']) ? '../../public/' . $user['profile_picture'] : null); ?>;
                
                if (profilePicture) {
                    // Create marker with profile picture
                    userMarker = L.marker([lat, lng], {
                        title: 'Your Location',
                        icon: L.divIcon({
                            className: 'driver-profile-marker',
                            html: `<div style="width: 40px; height: 40px; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 10px rgba(0,0,0,0.5); overflow: hidden; background: white;">
                                     <img src="${profilePicture}" style="width: 100%; height: 100%; object-fit: cover;" alt="Profile">
                                   </div>`,
                            iconSize: [46, 46],
                            iconAnchor: [23, 23]
                        })
                    }).addTo(map);
                } else {
                    // Create default marker
                    userMarker = L.marker([lat, lng], {
                        title: 'Your Location',
                        icon: L.divIcon({
                            className: 'driver-location-marker',
                            html: '<div style="background-color: #3498db; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 10px rgba(0,0,0,0.5); opacity: 0.7;"></div>',
                            iconSize: [26, 26],
                            iconAnchor: [13, 13]
                        })
                    }).addTo(map);
                }
                
                // Add popup with address information
                getAddressFromCoordinates(lat, lng).then(address => {
                    userMarker.bindPopup(`<b>Your Current Location</b><br>${address}`).openPopup();
                });
            }
            
            // Center map on user location (only on first load or significant movement)
            if (!map.getCenter() || map.getZoom() < 15) {
                map.setView([lat, lng], 16);
            }
            
            // Update location in database and via Firebase
            pushLocation(lat, lng);
            if (firebaseClient && firebaseClient.isConnected) {
                firebaseClient.updateLocation(lat, lng);
            }
        }
        
        function pushLocation(lat, lng) {
            fetch('../../src/api/update_location.php', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/json' }, 
                body: JSON.stringify({ user_id: USER_ID, role: ROLE, lat, lng }) 
            }).catch((error) => {
                console.error('Error updating location in database:', error);
            });
        }
        
        function updateLocationAndRequests() {
            if (userMarker) {
                const latLng = userMarker.getLatLng();
                pushLocation(latLng.lat, latLng.lng);
                getRideRequests(latLng.lat, latLng.lng);
            } else {
                // Fallback to default location
                getRideRequests(13.2233, 120.5960);
            }
        }
        
        // Get ride requests
        function getRideRequests(lat, lng) {
            fetch('../../src/api/get_ride_requests.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    driver_id: USER_ID,
                    lat: lat,
                    lng: lng,
                    radius_km: 5.0
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.rides && data.rides.length > 0) {
                    // Update ride requests display
                    displayRideRequests(data.rides);
                    
                    // Add passenger markers to map with profile pictures
                    data.rides.forEach(ride => {
                        const passengerId = ride.passenger_id;
                        if (!passengerMarkers[passengerId]) {
                            // First, get passenger profile information
                            fetch('../../src/api/get_user_profile.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json'
                                },
                                body: JSON.stringify({
                                    user_id: passengerId
                                })
                            })
                            .then(response => response.json())
                            .then(profileData => {
                                // Get address for pickup location
                                getAddressFromCoordinates(ride.pickup_lat, ride.pickup_lng).then(address => {
                                    // Create marker with profile picture or default
                                    let markerHtml = '<div style="background-color: #e74c3c; color: white; width: 30px; height: 30px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: bold; border: 2px solid white; box-shadow: 0 0 5px rgba(0,0,0,0.5);">P</div>';
                                    
                                    if (profileData.success && profileData.user && profileData.user.profile_picture) {
                                        markerHtml = `<div style="width: 40px; height: 40px; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 10px rgba(0,0,0,0.5); overflow: hidden; background: white;">
                                                        <img src="${profileData.user.profile_picture}" style="width: 100%; height: 100%; object-fit: cover;" alt="Passenger">
                                                      </div>`;
                                    }
                                    
                                    const passengerMarker = L.marker([ride.pickup_lat, ride.pickup_lng], {
                                        title: 'Passenger Pickup - Ride #' + ride.id,
                                        icon: L.divIcon({
                                            className: 'passenger-marker',
                                            html: markerHtml,
                                            iconSize: profileData.success && profileData.user && profileData.user.profile_picture ? [46, 46] : [30, 30],
                                            iconAnchor: profileData.success && profileData.user && profileData.user.profile_picture ? [23, 23] : [15, 30]
                                        })
                                    }).addTo(map);
                                    
                                    // Add popup with address information
                                    passengerMarker.bindPopup(`
                                        <b>Passenger Pickup Point</b><br>
                                        Ride #${ride.id}<br>
                                        ${address}<br>
                                        <small>Distance: ${ride.estimated_distance} km</small>
                                    `);
                                    
                                    passengerMarkers[passengerId] = passengerMarker;
                                });
                            })
                            .catch(err => {
                                console.error('Error fetching passenger profile:', err);
                                // Fallback to default marker
                                getAddressFromCoordinates(ride.pickup_lat, ride.pickup_lng).then(address => {
                                    const passengerMarker = L.marker([ride.pickup_lat, ride.pickup_lng], {
                                        title: 'Passenger Pickup - Ride #' + ride.id,
                                        icon: L.divIcon({
                                            className: 'passenger-marker',
                                            html: '<div style="background-color: #e74c3c; color: white; width: 30px; height: 30px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: bold; border: 2px solid white; box-shadow: 0 0 5px rgba(0,0,0,0.5);">P</div>',
                                            iconSize: [30, 30],
                                            iconAnchor: [15, 30]
                                        })
                                    }).addTo(map);
                                    
                                    // Add popup with address information
                                    passengerMarker.bindPopup(`
                                        <b>Passenger Pickup Point</b><br>
                                        Ride #${ride.id}<br>
                                        ${address}<br>
                                        <small>Distance: ${ride.estimated_distance} km</small>
                                    `);
                                    
                                    passengerMarkers[passengerId] = passengerMarker;
                                });
                            });
                        }
                    });
                } else {
                    // Clear ride requests display
                    clearRideRequests();
                }
            })
            .catch(err => {
                console.error('Error fetching ride requests:', err);
            });
        }
        
        // Display ride requests in the UI
        function displayRideRequests(rides) {
            const requestsContainer = document.getElementById('requestsContainer');
            if (!requestsContainer) return;
            
            // Clear existing requests
            requestsContainer.innerHTML = '';
            
            // Add new requests
            if (rides.length > 0) {
                rides.forEach(ride => {
                    const requestItem = document.createElement('div');
                    requestItem.className = 'request-item';
                    
                    // Format the request time
                    const requestTime = new Date(ride.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                    const requestDate = new Date(ride.created_at).toLocaleDateString([], {month: 'short', day: 'numeric'});
                    
                    // Check if ride is already accepted by this driver
                    if (ride.driver_id == USER_ID && ride.status === 'accepted') {
                        // Show complete button for accepted rides
                        requestItem.innerHTML = `
                            <div class="request-info">
                                <div class="passenger-details">
                                    <div class="passenger-name">${ride.passenger_name || 'Passenger #' + ride.passenger_id}</div>
                                    <div class="request-id">Ride #${ride.id}</div>
                                </div>
                                <div class="request-route">
                                    <div class="location-pair">
                                        <span class="location-label pickup">Pickup:</span>
                                        <span class="location-name">${ride.pickup_location}</span>
                                    </div>
                                    <div class="location-pair">
                                        <span class="location-label dropoff">Dropoff:</span>
                                        <span class="location-name">${ride.dropoff_location}</span>
                                    </div>
                                </div>
                                <div class="request-details">
                                    <div class="detail-item">
                                        <span class="detail-label">Distance:</span>
                                        <span class="detail-value">${ride.estimated_distance} km</span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Fare:</span>
                                        <span class="detail-value">₱${ride.estimated_fare}</span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Requested:</span>
                                        <span class="detail-value">${requestDate} at ${requestTime}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="request-actions">
                                <button class="btn btn-secondary" onclick="viewRideDetails(${ride.id})">View Details</button>
                                <button class="btn btn-accept" onclick="completeRide(${ride.id})">Complete Ride</button>
                            </div>
                        `;
                    } else {
                        // Show accept/decline buttons for pending rides with full details
                        requestItem.innerHTML = `
                            <div class="request-info">
                                <div class="passenger-details">
                                    <div class="passenger-name">${ride.passenger_name || 'Passenger #' + ride.passenger_id}</div>
                                    <div class="request-id">Ride #${ride.id}</div>
                                </div>
                                <div class="request-route">
                                    <div class="location-pair">
                                        <span class="location-label pickup">Pickup:</span>
                                        <span class="location-name">${ride.pickup_location}</span>
                                    </div>
                                    <div class="location-pair">
                                        <span class="location-label dropoff">Dropoff:</span>
                                        <span class="location-name">${ride.dropoff_location}</span>
                                    </div>
                                </div>
                                <div class="request-details">
                                    <div class="detail-item">
                                        <span class="detail-label">Distance:</span>
                                        <span class="detail-value">${ride.estimated_distance} km</span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Fare:</span>
                                        <span class="detail-value">₱${ride.estimated_fare}</span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Requested:</span>
                                        <span class="detail-value">${requestDate} at ${requestTime}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="request-actions">
                                <button class="btn btn-secondary" onclick="viewRideDetails(${ride.id})">View Details</button>
                                <button class="btn btn-accept" onclick="acceptRide(${ride.id})">Accept Ride</button>
                                <button class="btn btn-decline" onclick="declineRide(${ride.id})">Decline</button>
                            </div>
                        `;
                    }
                    
                    requestsContainer.appendChild(requestItem);
                });
            } else {
                // Show no requests message
                const noRequests = document.createElement('div');
                noRequests.className = 'request-item';
                noRequests.innerHTML = '<div class="request-info"><div class="passenger-name">No ride requests</div></div>';
                requestsContainer.appendChild(noRequests);
            }
        }
        
        // Clear ride requests display
        function clearRideRequests() {
            const requestsContainer = document.getElementById('requestsContainer');
            if (!requestsContainer) return;
            
            // Clear existing requests
            requestsContainer.innerHTML = '';
            
            // Show no requests message
            const noRequests = document.createElement('div');
            noRequests.className = 'request-item';
            noRequests.innerHTML = '<div class="request-info"><div class="passenger-name">No ride requests</div></div>';
            requestsContainer.appendChild(noRequests);
        }
        
        // Update tracking status display
        function updateTrackingStatus(connected) {
            const trackingStatus = document.getElementById('trackingStatus');
            if (trackingStatus) {
                if (connected) {
                    trackingStatus.textContent = 'Real-time Tracking Active';
                    trackingStatus.classList.remove('inactive');
                } else {
                    trackingStatus.textContent = 'Tracking Offline (Local Only)';
                    trackingStatus.classList.add('inactive');
                }
            }
        }
        
        // Accept ride
        function acceptRide(rideId) {
            // Get driver's current location
            let driverLat = 13.2233;
            let driverLng = 120.5960;
            
            if (userMarker) {
                const latLng = userMarker.getLatLng();
                driverLat = latLng.lat;
                driverLng = latLng.lng;
            }
            
            fetch('../../src/api/update_ride_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    ride_id: rideId,
                    driver_id: USER_ID,
                    status: 'accepted',
                    location_lat: driverLat,
                    location_lng: driverLng
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Ride accepted successfully! The passenger has been notified.');
                    // Close any open modal
                    closeModal();
                    // Refresh ride requests
                    updateLocationAndRequests();
                } else {
                    alert(data.message || 'Failed to accept ride');
                }
            })
            .catch(err => {
                console.error('Error accepting ride:', err);
                alert('Failed to accept ride. Please try again.');
            });
        }
        
        // Decline ride
        function declineRide(rideId) {
            // Just remove from UI and refresh ride requests
            updateLocationAndRequests();
        }
        
        // Complete ride
        function completeRide(rideId) {
            if (confirm('Mark this ride as completed?')) {
                fetch('../../src/api/update_ride_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        ride_id: rideId,
                        driver_id: USER_ID,
                        status: 'completed'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Ride completed successfully!');
                        // Close any open modal
                        closeModal();
                        // Refresh ride requests
                        updateLocationAndRequests();
                    } else {
                        alert(data.message || 'Failed to complete ride');
                    }
                })
                .catch(err => {
                    console.error('Error completing ride:', err);
                    alert('Failed to complete ride. Please try again.');
                });
            }
        }
        
        // Check for ride notifications
        let lastNotificationCheck = new Date().toISOString();
        
        function checkNotifications() {
            fetch('../../src/api/get_ride_notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    driver_id: USER_ID,
                    last_check: lastNotificationCheck
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.notifications && data.notifications.length > 0) {
                    // Show notification for each new ride
                    data.notifications.forEach(notification => {
                        showNotification(`New ride request from ${notification.passenger_name || 'Passenger'}`, notification.id);
                    });
                    
                    // Update last check time
                    lastNotificationCheck = data.timestamp;
                }
            })
            .catch(err => {
                console.error('Error checking notifications:', err);
            });
        }
        
        // Show notification
        function showNotification(message, rideId) {
            // Create notification element if it doesn't exist
            let notificationContainer = document.getElementById('notification-container');
            if (!notificationContainer) {
                notificationContainer = document.createElement('div');
                notificationContainer.id = 'notification-container';
                notificationContainer.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    z-index: 9999;
                `;
                document.body.appendChild(notificationContainer);
            }
            
            // Create notification
            const notification = document.createElement('div');
            notification.style.cssText = `
                background: #2ecc71;
                color: white;
                padding: 15px 20px;
                margin-bottom: 10px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                cursor: pointer;
                transition: all 0.3s ease;
            `;
            notification.innerHTML = `
                <strong>New Ride Request</strong><br>
                ${message}
            `;
            
            // Add click to view
            notification.onclick = function() {
                alert(`Ride #${rideId}: Please check your ride requests panel.`);
                this.remove();
            };
            
            // Auto-remove after 10 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 10000);
            
            notificationContainer.appendChild(notification);
        }
        
        // Sidebar toggle
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.querySelector('.sidebar')?.classList.toggle('active');
        });
        
        // Show ride details in a modal
        function viewRideDetails(rideId) {
            fetch('../../src/api/get_ride_details.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    ride_id: rideId,
                    driver_id: USER_ID
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.ride) {
                    const ride = data.ride;
                    
                    // Create modal HTML
                    const modalHtml = `
                        <div class="modal-overlay" onclick="closeModal()">
                            <div class="modal-content" onclick="event.stopPropagation()">
                                <div class="modal-header">
                                    <h3>Ride Details - #${ride.id}</h3>
                                    <span class="modal-close" onclick="closeModal()">&times;</span>
                                </div>
                                <div class="modal-body">
                                    <div class="ride-detail-section">
                                        <h4>Passenger Information</h4>
                                        <div class="passenger-info">
                                            ${ride.passenger_profile_picture ? 
                                                `<img src="${ride.passenger_profile_picture}" alt="Passenger" class="passenger-avatar">` : 
                                                `<div class="passenger-avatar-default">👤</div>`}
                                            <div class="passenger-details">
                                                <div class="passenger-name">${ride.passenger_name}</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="ride-detail-section">
                                        <h4>Route Information</h4>
                                        <div class="route-details">
                                            <div class="location-item">
                                                <div class="location-label pickup">Pickup Location</div>
                                                <div class="location-address">${ride.pickup_location}</div>
                                            </div>
                                            <div class="location-item">
                                                <div class="location-label dropoff">Dropoff Location</div>
                                                <div class="location-address">${ride.dropoff_location}</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="ride-detail-section">
                                        <h4>Ride Information</h4>
                                        <div class="ride-info-grid">
                                            <div class="info-item">
                                                <span class="info-label">Distance</span>
                                                <span class="info-value">${ride.estimated_distance} km</span>
                                            </div>
                                            <div class="info-item">
                                                <span class="info-label">Estimated Fare</span>
                                                <span class="info-value">₱${ride.estimated_fare}</span>
                                            </div>
                                            <div class="info-item">
                                                <span class="info-label">Status</span>
                                                <span class="info-value status-${ride.status}">${ride.status.charAt(0).toUpperCase() + ride.status.slice(1)}</span>
                                            </div>
                                            <div class="info-item">
                                                <span class="info-label">Requested At</span>
                                                <span class="info-value">${ride.created_at_formatted}</span>
                                            </div>
                                            ${ride.accepted_at ? `
                                            <div class="info-item">
                                                <span class="info-label">Accepted At</span>
                                                <span class="info-value">${ride.accepted_at_formatted}</span>
                                            </div>` : ''}
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    ${ride.status === 'pending' ? `
                                        <button class="btn btn-accept" onclick="acceptRide(${ride.id})">Accept Ride</button>
                                        <button class="btn btn-decline" onclick="declineRide(${ride.id})">Decline Ride</button>
                                    ` : ride.status === 'accepted' && ride.driver_id == USER_ID ? `
                                        <button class="btn btn-accept" onclick="completeRide(${ride.id})">Complete Ride</button>
                                    ` : `
                                        <button class="btn btn-secondary" onclick="closeModal()">Close</button>
                                    `}
                                </div>
                            </div>
                        </div>
                    `;
                    
                    // Add modal to page
                    const modalContainer = document.createElement('div');
                    modalContainer.innerHTML = modalHtml;
                    document.body.appendChild(modalContainer);
                } else {
                    alert(data.message || 'Failed to fetch ride details');
                }
            })
            .catch(err => {
                console.error('Error fetching ride details:', err);
                alert('Failed to fetch ride details. Please try again.');
            });
        }

        // Close modal function
        function closeModal() {
            const modal = document.querySelector('.modal-overlay');
            if (modal) {
                modal.remove();
            }
        }
        </script>
    </div>
</body>
</html>