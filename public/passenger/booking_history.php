<?php
// Passenger Booking History Page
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
    <title>Booking History - TriGO</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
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
            <li><a href="booking_history.php" class="menu-link active">Booking History</a></li>
            <li><a href="feedback.php" class="menu-link">Feedback</a></li>
            <li><a href="../logout.php" class="menu-link">Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-main">
        <div class="container">
            <section class="welcome-banner">
                <h1 class="banner-title">Your Booking History</h1>
                <p class="banner-subtitle">View your past tricycle rides and details</p>
            </section>

            <section class="history-section">
                <div class="card">
                    <h2 class="card-title">All Bookings</h2>
                    <div class="booking-history-container">
                        <div class="loading-message">Loading booking history...</div>
                        <div class="booking-history-list" style="display: none;"></div>
                        <div class="no-bookings-message" style="display: none;">
                            <p>You haven't made any bookings yet.</p>
                            <a href="dashboard.php" class="btn btn-primary">Book a Tricycle</a>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <style>
        :root{
            --green:#2ecc71;
            --teal:#1abc9c;
            --dark:#2c3e50;
            --muted:#7f8c8d;
            --bg:#eafaf1;
            --card:#ffffff;
            --shadow:0 10px 20px rgba(0,0,0,0.08);
            --radius:16px;
        }
        
        *{box-sizing:border-box;}
        body{overflow-x:hidden;font-family:'Poppins',sans-serif;margin:0;min-height:100vh;background:#f4fbf7;}
        
        .dashboard-body{margin:0;padding:0;}
        .sidebar{position:fixed;left:0;top:0;bottom:0;width:260px;background:linear-gradient(180deg,var(--teal),var(--green));padding:24px 16px;box-shadow:0 0 20px rgba(0,0,0,0.1);display:flex;flex-direction:column;gap:16px;z-index:1050;}
        .sidebar-header .logo-container{display:flex;align-items:center;justify-content:center;gap:8px;color:#fff;flex-direction:column;text-align:center;}
        .logo-img{height:48px;filter:brightness(0) invert(1);}
        .logo-text{font-size:16px;font-weight:700;color:#fff;}
        .logo-go{color:#0e8f6f;}
        .profile-card{background:rgba(255,255,255,0.15);border-radius:12px;padding:14px;display:flex;flex-direction:column;align-items:center;gap:8px;color:#fff;text-align:center;}
        .avatar{width:56px;height:56px;border-radius:50%;background:rgba(255,255,255,0.3);display:flex;align-items:center;justify-content:center;font-size:24px;overflow: hidden;flex-shrink: 0;}
        .profile-img{width:100%;height:100%;object-fit:cover;display: block;}
        .profile-email{font-size:11px;word-break:break-all;opacity:0.95;line-height:1.3;}
        .sidebar-menu{list-style:none;display:flex;flex-direction:column;gap:8px;margin:0;padding:0;}
        .menu-link{display:block;padding:9px 12px;border-radius:999px;color:#fff;text-decoration:none;font-weight:600;opacity:0.9;background:transparent;border:1px solid rgba(255,255,255,0.25);font-size:0.75rem;text-align:center;transition:all .2s ease;}
        .menu-link:hover{opacity:1;background:rgba(255,255,255,0.12);}
        .menu-link.active{background:#ffffff;color:#0e8f6f;border-color:transparent;box-shadow:var(--shadow);}
        .dashboard-main{margin-left:260px;padding:24px;}
        .container{max-width:1200px;margin:0 auto;}
        .welcome-banner{background:var(--bg);border-radius:var(--radius);box-shadow:var(--shadow);padding:24px;margin-bottom:24px;text-align:center;border:1px solid #ddf5e6;}
        .banner-title{margin:0;color:#1f9e62;font-size:1.1rem;font-weight:800;}
        .banner-subtitle{margin:6px 0 0;color:var(--muted);font-size:0.7rem;}
        .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;border:1px solid #edf7ef;}
        .card-title{margin:0 0 6px;color:#1f9e62;font-size:1rem;font-weight:800;}
        .card-subtitle{margin:0 0 12px;color:var(--muted);font-size:0.7rem;}
        .booking-history-container{min-height: 300px;}
        .loading-message, .no-bookings-message{text-align:center;padding:40px 20px;color:var(--muted);}
        .booking-item{display:flex;justify-content:space-between;align-items:center;padding:16px;border-bottom:1px solid #eee;}
        .booking-item:last-child{border-bottom:none;}
        .booking-details{flex:1;}
        .booking-route{font-weight:600;color:var(--dark);margin-bottom:4px;}
        .booking-driver{font-size:0.7rem;color:var(--muted);margin-top:2px;}
        .booking-meta{display:flex;gap:15px;font-size:0.75rem;color:var(--muted);}
        .booking-date{font-size:0.75rem;color:var(--muted);}
        .booking-price{font-weight:700;color:var(--green);}
        .booking-status{padding:4px 10px;border-radius:20px;font-size:0.7rem;font-weight:600;}
        .status-pending{background:#fef9e7;color:#f39c12;}
        .status-accepted{background:#ebf5fb;color:#3498db;}
        .status-completed{background:#eafaf1;color:#27ae60;}
        .status-cancelled{background:#fadbd8;color:#e74c3c;}
        .btn{padding:12px 16px;border:none;border-radius:10px;font-family:'Poppins',sans-serif;font-weight:700;cursor:pointer;transition:all .2s ease;text-align:center;font-size:0.75rem;text-decoration:none;display:inline-block;}
        .btn-primary{background:var(--green);color:#fff;}
        .btn-primary:hover{background:#27ae60;}
        .booking-modal-overlay{position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center;z-index:9999;opacity:0;transition:opacity 0.3s ease;}
        .booking-modal-overlay.show{display:flex;opacity:1;}
        .booking-modal-content{background:#fff;border-radius:20px;padding:40px 30px;max-width:400px;width:90%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,0.15);animation:slideUp 0.4s cubic-bezier(0.34,1.56,0.64,1);}
        @keyframes slideUp{from{transform:translateY(30px);opacity:0;}to{transform:translateY(0);opacity:1;}}
        .booking-modal-icon{width:70px;height:70px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:40px;margin:0 auto 20px;font-weight:bold;animation:scaleIn 0.4s ease;}
        @keyframes scaleIn{from{transform:scale(0.3);opacity:0;}to{transform:scale(1);opacity:1;}}
        .booking-modal-icon.success{background:#d4edda;color:#1f9e62;border:3px solid #1f9e62;}
        .booking-modal-icon.error{background:#f8d7da;color:#e74c3c;border:3px solid #e74c3c;}
        .booking-modal-title{margin:0 0 10px 0;font-size:1.3rem;font-weight:800;color:#2c3e50;}
        .booking-modal-message{margin:0 0 25px 0;font-size:0.95rem;color:#7f8c8d;line-height:1.6;}
        .booking-modal-button{background:var(--green);color:white;border:none;padding:14px 32px;border-radius:50px;font-family:'Poppins',sans-serif;font-weight:700;font-size:0.9rem;cursor:pointer;transition:all 0.3s ease;box-shadow:0 5px 15px rgba(46,204,113,0.3);}
        .booking-modal-button:hover{background:#27ae60;transform:translateY(-2px);box-shadow:0 8px 20px rgba(46,204,113,0.4);}.booking-modal-button:active{transform:translateY(0);}
        .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100;cursor:pointer;}
        
        @media(max-width:992px){
            .hamburger{display:block;}
            .dashboard-main{margin-left:0;padding:12px;}
            .sidebar{position:fixed;left:0;top:0;height:100vh;width:100%;max-width:260px;transform:translateX(-100%);transition:transform 0.3s ease;z-index:1050;}
            .sidebar.active{transform:translateX(0);}
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const USER_ID = <?php echo intval($logged_in_user_id); ?>;
            
            // Function to add a new booking to the history in real-time
            function addBookingToHistory(booking) {
                try {
                    const historyList = document.querySelector('.booking-history-list');
                    if (!historyList) return;
                    
                    // Format the booking data to match existing structure
                    const formattedBooking = {
                        id: booking.id,
                        route: `${booking.pickup_location || 'Pickup'} → ${booking.dropoff_location || 'Drop-off'}`,
                        date: booking.created_at ? new Date(booking.created_at).toLocaleDateString('en-US', { 
                            month: 'short', 
                            day: 'numeric', 
                            year: 'numeric' 
                        }) : 'Just now',
                        status: booking.status || 'pending',
                        price: booking.fare ? `₱${parseFloat(booking.fare).toFixed(2)}` : 'Pending',
                        driver: booking.driver_name || 'Pending'
                    };
                    
                    // Create new booking item element
                    const bookingItem = document.createElement('div');
                    bookingItem.className = 'booking-item';
                    bookingItem.innerHTML = `
                        <div class="booking-details">
                            <div class="booking-route">${formattedBooking.route}</div>
                            <div class="booking-meta">
                                <span class="booking-date">${formattedBooking.date}</span>
                                <span class="booking-status status-${formattedBooking.status.toLowerCase()}">${formattedBooking.status.charAt(0).toUpperCase() + formattedBooking.status.slice(1)}</span>
                            </div>
                            ${formattedBooking.driver && formattedBooking.driver !== 'Pending' ? `<div class="booking-driver">Driver: ${formattedBooking.driver}</div>` : ''}
                        </div>
                        <div class="booking-price">${formattedBooking.price}</div>
                    `;
                    
                    // Add to the top of the history list
                    historyList.insertBefore(bookingItem, historyList.firstChild);
                    
                    // Hide "No bookings found" message if it exists
                    const noBookingsMessage = document.querySelector('.no-bookings-message');
                    if (noBookingsMessage) {
                        noBookingsMessage.style.display = 'none';
                    }
                    
                    // Show the history list if it was hidden
                    historyList.style.display = 'block';
                } catch (error) {
                    console.error('Error adding booking to history:', error);
                }
            }
            
            // Make the addBookingToHistory function globally available
            window.addBookingToHistory = addBookingToHistory;
            
            // Listen for booking events from other tabs
            window.addEventListener('storage', (e) => {
              if (e.key === 'trigo_booking_event' && e.newValue) {
                try {
                  const event = JSON.parse(e.newValue);
                  if (event.type === 'new_booking' && event.booking) {
                    // Add the booking to history
                    addBookingToHistory(event.booking);
                  }
                } catch (error) {
                  console.error('Error processing booking event:', error);
                }
              }
            });
            
            async function fetchBookingHistory() {
                try {
                    const response = await fetch(`../../src/api/get_recent_bookings.php?passenger_id=${USER_ID}`);
                    const data = await response.json();
                    
                    const container = document.querySelector('.booking-history-container');
                    const loadingMessage = document.querySelector('.loading-message');
                    const historyList = document.querySelector('.booking-history-list');
                    const noBookingsMessage = document.querySelector('.no-bookings-message');
                    
                    loadingMessage.style.display = 'none';
                    
                    if (data.bookings && data.bookings.length > 0) {
                        historyList.style.display = 'block';
                        historyList.innerHTML = data.bookings.map(booking => `
                            <div class="booking-item">
                                <div class="booking-details">
                                    <div class="booking-route">${booking.pickup_location} → ${booking.dropoff_location}</div>
                                    <div class="booking-meta">
                                        <span class="booking-date">${new Date(booking.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</span>
                                        <span class="booking-status status-${booking.status.toLowerCase()}">${booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}</span>
                                    </div>
                                    ${booking.driver_name && booking.driver_name !== 'Pending' ? `<div class="booking-driver">Driver: ${booking.driver_name}</div>` : ''}
                                </div>
                                <div class="booking-price">${booking.fare ? `₱${parseFloat(booking.fare).toFixed(2)}` : 'Pending'}</div>
                            </div>
                        `).join('');
                    } else {
                        noBookingsMessage.style.display = 'block';
                    }
                } catch (error) {
                    console.error('Error fetching booking history:', error);
                    document.querySelector('.loading-message').textContent = 'Failed to load booking history.';
                }
            }
            
            // Load booking history on page load
            fetchBookingHistory();
            
            // Sidebar toggle
            document.getElementById('sidebarToggle')?.addEventListener('click', () => {
                document.querySelector('.sidebar')?.classList.toggle('active');
            });
            
            document.querySelector('main')?.addEventListener('click', () => {
                const sidebar = document.querySelector('.sidebar');
                if (sidebar?.classList.contains('active')) {
                    sidebar.classList.remove('active');
                }
            });
        });
        
        // Modern alert/modal function
        function showBookingModal(message, isSuccess) {
          let modal = document.getElementById('bookingModal');
          if (!modal) {
            modal = document.createElement('div');
            modal.id = 'bookingModal';
            modal.className = 'booking-modal-overlay';
            modal.innerHTML = `<div class="booking-modal-content"><div class="booking-modal-icon"></div><h2 class="booking-modal-title"></h2><p class="booking-modal-message"></p><button class="booking-modal-button" onclick="this.closest('.booking-modal-overlay').remove()">OK</button></div>`;
            document.body.appendChild(modal);
          }
          const icon = modal.querySelector('.booking-modal-icon');
          const title = modal.querySelector('.booking-modal-title');
          const msgEl = modal.querySelector('.booking-modal-message');
          if (isSuccess) {
            icon.innerHTML = '✓';
            icon.className = 'booking-modal-icon success';
            title.textContent = 'Success';
          } else {
            icon.innerHTML = '⚠';
            icon.className = 'booking-modal-icon error';
            title.textContent = 'Error';
          }
          msgEl.textContent = message;
          modal.style.display = 'flex';
          modal.classList.add('show');
          if (isSuccess) setTimeout(() => { modal.classList.remove('show'); setTimeout(() => modal.remove(), 300); }, 3000);
        }
    </script>
</body>
</html>