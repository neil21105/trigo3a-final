<?php
// Passenger Booking Status Page
include_once '../../src/middleware/auth.php';
requireRole('passenger');

// Include database connection
include_once '../../src/config/database.php';

// Fetch user details including profile picture
try {
    $database = new Database();
    $pdo = $database->connect();
    $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->execute([$logged_in_user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $user = null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Status - TriGO</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css">
</head>
<body class="dashboard-body">
    <button class="hamburger" id="sidebarToggle" aria-label="Toggle Menu">☰</button>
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
                    <span class="avatar-icon">🛵</span>
                <?php endif; ?>
            </div>
            <div class="profile-email"><?php echo htmlspecialchars($logged_in_user_email); ?></div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="menu-link">Book Tricycle</a></li>
            <li><a href="booking_history.php" class="menu-link">Booking History</a></li>
            <li><a href="booking_status.php" class="menu-link active">Active Bookings</a></li>
            <li><a href="feedback.php" class="menu-link">Feedback</a></li>
            <li><a href="../logout.php" class="menu-link">Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-main">
        <div class="container">
            <section class="welcome-banner">
                <h1 class="banner-title">Your Active Bookings</h1>
                <p class="banner-subtitle">Track the status of your current ride requests</p>
            </section>

            <section class="card">
                <h2 class="card-title">Current Bookings</h2>
                <div class="bookings-list">
                    <!-- Bookings will be loaded here dynamically -->
                </div>
            </section>
        </div>
    </main>

    <style>
        :root{--green:#2ecc71;--teal:#1abc9c;--dark:#2c3e50;--muted:#7f8c8d;--bg:#eafaf1;--card:#ffffff;--shadow:0 10px 20px rgba(0,0,0,0.08);--radius:16px;}
        *{box-sizing:border-box;}body{overflow-x:hidden;}
        .dashboard-body{font-family:'Poppins',sans-serif;margin:0;min-height:100vh;background:#f4fbf7;}
        .sidebar{position:fixed;left:0;top:0;bottom:0;width:260px;background:linear-gradient(180deg,var(--teal),var(--green));padding:24px 16px;box-shadow:0 0 20px rgba(0,0,0,0.1);display:flex;flex-direction:column;gap:16px;z-index:1050;}
        .sidebar-header .logo-container{display:flex;align-items:center;justify-content:center;gap:8px;color:#fff;flex-direction:column;text-align:center;}
        .logo-img{height:48px;filter:brightness(0) invert(1);}.logo-text{font-size:16px;font-weight:700;color:#fff;}.logo-go{color:#0e8f6f;}
        .profile-card{background:rgba(255,255,255,0.15);border-radius:12px;padding:14px;display:flex;flex-direction:column;align-items:center;gap:8px;color:#fff;text-align:center;}
        .avatar{width:56px;height:56px;border-radius:50%;background:rgba(255,255,255,0.3);display:flex;align-items:center;justify-content:center;font-size:24px;overflow: hidden;flex-shrink: 0;}
        .profile-img{width:100%;height:100%;object-fit:cover;display: block;}
        .profile-email{font-size:11px;word-break:break-all;opacity:0.95;line-height:1.3;}
        .sidebar-menu{list-style:none;display:flex;flex-direction:column;gap:8px;margin:0;padding:0;}
        .menu-link{display:block;padding:9px 12px;border-radius:999px;color:#fff;text-decoration:none;font-weight:600;opacity:0.9;background:transparent;border:1px solid rgba(255,255,255,0.25);font-size:0.75rem;text-align:center;transition:all .2s ease;}
        .menu-link:hover{opacity:1;background:rgba(255,255,255,0.12);}.menu-link.active{background:#ffffff;color:#0e8f6f;border-color:transparent;box-shadow:var(--shadow);}
        .dashboard-main{margin-left:260px;padding:24px;}.container{max-width:1200px;margin:0 auto;}
        .welcome-banner{background:var(--bg);border-radius:var(--radius);box-shadow:var(--shadow);padding:24px;margin-bottom:24px;text-align:center;border:1px solid #ddf5e6;}
        .banner-title{margin:0;color:#1f9e62;font-size:1.1rem;font-weight:800;}.banner-subtitle{margin:6px 0 0;color:var(--muted);font-size:0.7rem;}
        .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;border:1px solid #edf7ef;display:flex;flex-direction:column;}
        .card-title{margin:0 0 6px;color:#1f9e62;font-size:1rem;font-weight:800;}.card-subtitle{margin:0 0 12px;color:var(--muted);font-size:0.7rem;}
        .bookings-list{flex:1;display:flex;flex-direction:column;min-height:200px;}
        .booking-item{display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid #eee;}.booking-item:last-child{border-bottom:none;}.booking-info{flex:1;}.booking-date{display:block;font-size:0.7rem;color:var(--muted);margin-bottom:4px;}.booking-route{display:block;font-weight:600;color:var(--dark);font-size:0.8rem;}.booking-driver{display:block;font-size:0.7rem;color:var(--muted);margin-top:2px;}.booking-status{font-weight:700;font-size:0.8rem;padding:4px 8px;border-radius:12px;}.status-pending{background:#fff3cd;color:#856404;}.status-accepted{background:#d4edda;color:#155724;}.status-completed{background:#d1ecf1;color:#0c5460;}.status-cancelled{background:#f8d7da;color:#721c24;}
        .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100;cursor:pointer;}
        @media(max-width:992px){
            .hamburger{display:block;}
            .dashboard-main{margin-left:0;padding:12px;}
            .sidebar{position:fixed;left:0;top:0;height:100vh;width:100%;max-width:260px;transform:translateX(-100%);transition:transform 0.3s ease;z-index:1050;}
            .sidebar.active{transform:translateX(0);}
        }
    </style>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Fetch active bookings
        fetchActiveBookings();
        
        // Refresh bookings every 5 seconds
        setInterval(fetchActiveBookings, 5000);
        
        function fetchActiveBookings() {
            fetch('../../src/api/get_recent_bookings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    user_id: <?php echo intval($logged_in_user_id); ?>,
                    role: 'passenger'
                })
            })
            .then(response => response.json())
            .then(data => {
                const bookingsList = document.querySelector('.bookings-list');
                if (!bookingsList) return;
                
                // Clear existing bookings
                bookingsList.innerHTML = '';
                
                if (data.bookings && data.bookings.length > 0) {
                    // Filter for active bookings (not completed or cancelled)
                    const activeBookings = data.bookings.filter(booking => 
                        booking.status !== 'completed' && booking.status !== 'cancelled'
                    );
                    
                    if (activeBookings.length > 0) {
                        activeBookings.forEach(booking => {
                            const bookingItem = document.createElement('div');
                            bookingItem.className = 'booking-item';
                            
                            // Format status class
                            let statusClass = 'status-pending';
                            if (booking.status === 'accepted') statusClass = 'status-accepted';
                            else if (booking.status === 'completed') statusClass = 'status-completed';
                            else if (booking.status === 'cancelled') statusClass = 'status-cancelled';
                            
                            bookingItem.innerHTML = `
                                <div class="booking-info">
                                    <span class="booking-date">${new Date(booking.created_at).toLocaleString()}</span>
                                    <span class="booking-route">${booking.pickup_location} → ${booking.dropoff_location}</span>
                                    ${booking.driver_name ? `<span class="booking-driver">Driver: ${booking.driver_name}</span>` : ''}
                                </div>
                                <div class="booking-status ${statusClass}">
                                    ${booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}
                                </div>
                            `;
                            
                            bookingsList.appendChild(bookingItem);
                        });
                    } else {
                        bookingsList.innerHTML = '<p class="no-bookings">No active bookings found.</p>';
                    }
                } else {
                    bookingsList.innerHTML = '<p class="no-bookings">No active bookings found.</p>';
                }
            })
            .catch(err => {
                console.error('Error fetching bookings:', err);
                const bookingsList = document.querySelector('.bookings-list');
                if (bookingsList) {
                    bookingsList.innerHTML = '<p class="error">Error loading bookings. Please try again.</p>';
                }
            });
        }
        
        // Sidebar toggle
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.querySelector('.sidebar')?.classList.toggle('active');
        });
    });
    </script>
</body>
</html>