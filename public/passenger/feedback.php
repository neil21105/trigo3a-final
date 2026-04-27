<?php
// Passenger Feedback Page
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
    <title>Feedback - TriGO</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            <li><a href="feedback.php" class="menu-link active">Feedback</a></li>
            <li><a href="../logout.php" class="menu-link">Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-main">
        <div class="container">
            <section class="welcome-banner">
                <h1 class="banner-title">Your Feedback</h1>
                <p class="banner-subtitle">Rate and review your recent rides</p>
            </section>

            <section class="feedback-section">
                <div class="card">
                    <h2 class="card-title">Completed Rides</h2>
                    <div class="feedback-container">
                        <div class="loading-message">Loading completed rides...</div>
                        <div class="completed-bookings-list" style="display: none;"></div>
                        <div class="no-bookings-message" style="display: none;">
                            <p>You haven't completed any rides yet.</p>
                            <a href="passenger_home.php" class="btn btn-primary">Book a Tricycle</a>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Feedback Modal -->
    <div class="feedback-modal-overlay" id="feedbackModal">
        <div class="feedback-modal-content">
            <div class="feedback-modal-header">
                <h2>Rate Your Ride</h2>
                <button class="close-modal" id="closeModal">&times;</button>
            </div>
            <div class="feedback-modal-body">
                <div class="driver-info">
                    <div class="driver-name" id="driverName">Driver Name</div>
                    <div class="ride-info" id="rideInfo">Ride details</div>
                </div>
                
                <form id="feedbackForm">
                    <input type="hidden" id="bookingId" name="booking_id">
                    <input type="hidden" id="driverId" name="driver_id">
                    <input type="hidden" id="passengerId" name="passenger_id" value="<?php echo $logged_in_user_id; ?>">
                    
                    <div class="rating-section">
                        <label>Your Rating</label>
                        <div class="stars" id="ratingStars">
                            <span class="star" data-rating="1">★</span>
                            <span class="star" data-rating="2">★</span>
                            <span class="star" data-rating="3">★</span>
                            <span class="star" data-rating="4">★</span>
                            <span class="star" data-rating="5">★</span>
                        </div>
                        <input type="hidden" id="rating" name="rating" value="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="comment">Your Review (Optional)</label>
                        <textarea id="comment" name="comment" rows="4" placeholder="Share your experience..."></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" id="cancelFeedback">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Feedback</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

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
        .feedback-container{min-height: 300px;}
        .loading-message, .no-bookings-message{text-align:center;padding:40px 20px;color:var(--muted);}
        .booking-item{display:flex;justify-content:space-between;align-items:center;padding:16px;border-bottom:1px solid #eee;}
        .booking-item:last-child{border-bottom:none;}
        .booking-details{flex:1;}
        .booking-route{font-weight:600;color:var(--dark);margin-bottom:4px;}
        .booking-meta{display:flex;gap:15px;font-size:0.75rem;color:var(--muted);}
        .booking-date{font-size:0.75rem;color:var(--muted);}
        .booking-price{font-weight:700;color:var(--green);}
        .booking-status{padding:4px 10px;border-radius:20px;font-size:0.7rem;font-weight:600;}
        .status-completed{background:#eafaf1;color:#27ae60;}
        .btn{padding:12px 16px;border:none;border-radius:10px;font-family:'Poppins',sans-serif;font-weight:700;cursor:pointer;transition:all .2s ease;text-align:center;font-size:0.75rem;text-decoration:none;display:inline-block;}
        .btn-primary{background:var(--green);color:#fff;}
        .btn-primary:hover{background:#27ae60;}
        .btn-secondary{background:#7f8c8d;color:#fff;}
        .btn-secondary:hover{background:#95a5a6;}
        .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100;cursor:pointer;}
        
        /* Feedback Modal Styles */
        .feedback-modal-overlay{position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center;z-index:9999;}
        .feedback-modal-overlay.show{display:flex;}
        .feedback-modal-content{background:#fff;border-radius:20px;padding:0;max-width:500px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,0.15);}
        .feedback-modal-header{display:flex;justify-content:space-between;align-items:center;padding:20px;border-bottom:1px solid #eee;}
        .feedback-modal-header h2{margin:0;color:#1f9e62;font-size:1.2rem;}
        .close-modal{background:none;border:none;font-size:1.5rem;color:#7f8c8d;cursor:pointer;}
        .feedback-modal-body{padding:20px;}
        .driver-info{margin-bottom:20px;text-align:center;}
        .driver-name{font-weight:700;font-size:1.1rem;color:#2c3e50;}
        .ride-info{color:#7f8c8d;font-size:0.8rem;margin-top:5px;}
        .rating-section{margin-bottom:20px;}
        .rating-section label{display:block;margin-bottom:10px;font-weight:600;color:#2c3e50;}
        .stars{display:flex;justify-content:center;gap:5px;font-size:2rem;color:#ddd;cursor:pointer;}
        .stars .star:hover,
        .stars .star.active,
        .stars .star.selected{color:#f39c12;}
        .form-group{margin-bottom:20px;}
        .form-group label{display:block;margin-bottom:8px;font-weight:600;color:#2c3e50;}
        .form-group textarea{width:100%;padding:12px;border:1px solid #dbe8de;border-radius:12px;font-family:'Poppins',sans-serif;font-size:0.9rem;resize:vertical;}
        .form-actions{display:flex;justify-content:flex-end;gap:10px;}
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
            
            // Fetch completed bookings that don't have feedback yet
            async function fetchCompletedBookings() {
                try {
                    const response = await fetch(`../../src/api/get_recent_bookings.php?passenger_id=${USER_ID}`);
                    const data = await response.json();
                    
                    const container = document.querySelector('.feedback-container');
                    const loadingMessage = document.querySelector('.loading-message');
                    const bookingsList = document.querySelector('.completed-bookings-list');
                    const noBookingsMessage = document.querySelector('.no-bookings-message');
                    
                    loadingMessage.style.display = 'none';
                    
                    if (data.bookings && data.bookings.length > 0) {
                        // Filter for completed bookings only
                        const completedBookings = data.bookings.filter(booking => booking.status.toLowerCase() === 'completed');
                        
                        if (completedBookings.length > 0) {
                            bookingsList.style.display = 'block';
                            bookingsList.innerHTML = completedBookings.map(booking => `
                                <div class="booking-item" data-booking-id="${booking.id}" data-driver-id="${booking.driver_id}">
                                    <div class="booking-details">
                                        <div class="booking-route">${booking.route}</div>
                                        <div class="booking-meta">
                                            <span class="booking-date">${booking.date}</span>
                                            <span class="booking-status status-completed">${booking.status}</span>
                                        </div>
                                    </div>
                                    <button class="btn btn-primary give-feedback-btn" data-booking-id="${booking.id}" data-driver-id="${booking.driver_id}" data-route="${booking.route}" data-date="${booking.date}">Give Feedback</button>
                                </div>
                            `).join('');
                            
                            // Add event listeners to feedback buttons
                            document.querySelectorAll('.give-feedback-btn').forEach(button => {
                                button.addEventListener('click', showFeedbackModal);
                            });
                        } else {
                            noBookingsMessage.style.display = 'block';
                            noBookingsMessage.innerHTML = `
                                <p>You haven't completed any rides yet.</p>
                                <a href="dashboard.php" class="btn btn-primary">Book a Tricycle</a>
                            `;
                        }
                    } else {
                        noBookingsMessage.style.display = 'block';
                        noBookingsMessage.innerHTML = `
                            <p>You haven't completed any rides yet.</p>
                            <a href="dashboard.php" class="btn btn-primary">Book a Tricycle</a>
                        `;
                    }
                } catch (error) {
                    console.error('Error fetching completed bookings:', error);
                    document.querySelector('.loading-message').textContent = 'Failed to load completed rides.';
                }
            }
            
            // Show feedback modal
            function showFeedbackModal(event) {
                const button = event.target;
                const bookingId = button.dataset.bookingId;
                const driverId = button.dataset.driverId;
                const route = button.dataset.route;
                const date = button.dataset.date;
                
                document.getElementById('bookingId').value = bookingId;
                document.getElementById('driverId').value = driverId;
                document.getElementById('driverName').textContent = `Driver for ${route}`;
                document.getElementById('rideInfo').textContent = date;
                
                document.getElementById('feedbackModal').classList.add('show');
            }
            
            // Close feedback modal
            function closeFeedbackModal() {
                document.getElementById('feedbackModal').classList.remove('show');
                document.getElementById('feedbackForm').reset();
                document.getElementById('rating').value = 0;
                document.querySelectorAll('.star').forEach(star => {
                    star.classList.remove('selected');
                });
            }
            
            // Handle star rating
            document.querySelectorAll('.star').forEach(star => {
                star.addEventListener('click', function() {
                    const rating = parseInt(this.dataset.rating);
                    document.getElementById('rating').value = rating;
                    
                    document.querySelectorAll('.star').forEach(s => {
                        s.classList.remove('selected');
                        if (parseInt(s.dataset.rating) <= rating) {
                            s.classList.add('selected');
                        }
                    });
                });
            });
            
            // Handle form submission
            document.getElementById('feedbackForm').addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const data = Object.fromEntries(formData);
                
                // Validate rating
                if (data.rating === '0') {
                    showBookingModal('Please select a rating', false);
                    return;
                }
                
                try {
                    const response = await fetch('../../src/api/submit_feedback.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(data)
                    });
                    
                    const result = await response.json();
                    
                    if (response.ok) {
                        showBookingModal('Thank you for your feedback!', true);
                        closeFeedbackModal();
                        // Refresh the bookings list
                        fetchCompletedBookings();
                    } else {
                        showBookingModal('Error submitting feedback: ' + result.message, false);
                    }
                } catch (error) {
                    console.error('Error submitting feedback:', error);
                    showBookingModal('Error submitting feedback. Please try again.', false);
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
        
        // Event listeners
        document.getElementById('closeModal').addEventListener('click', closeFeedbackModal);
        document.getElementById('cancelFeedback').addEventListener('click', closeFeedbackModal);
        
        // Close modal when clicking outside
        document.getElementById('feedbackModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeFeedbackModal();
            }
        });
        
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
        
        // Load completed bookings on page load
        fetchCompletedBookings();
    </script>
</body>
</html>