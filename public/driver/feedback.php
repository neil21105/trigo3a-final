<?php
// Driver Feedback Page
include_once '../../src/middleware/auth.php';
requireRole('driver');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - TriGO Driver</title>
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
            <div class="avatar"><span class="avatar-icon">🛵</span></div>
            <div class="profile-email"><?php echo htmlspecialchars($logged_in_user_email); ?></div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="driver_home.php" class="menu-link">Home</a></li>
            <li><a href="#" class="menu-link">History</a></li>
            <li><a href="feedback.php" class="menu-link active">Feedback</a></li>
            <li><a href="appeals.php" class="menu-link">Appeals</a></li>
            <li><a href="profile.php" class="menu-link">Profile</a></li>
            <li><a href="../logout.php" class="menu-link">Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-main">
        <div class="container">
            <section class="welcome-banner">
                <h1 class="banner-title">Your Feedback</h1>
                <p class="banner-subtitle">View ratings and reviews from your passengers</p>
            </section>

            <div class="content-grid">
                <!-- Rating Summary -->
                <section class="card">
                    <h2 class="card-title">Rating Summary</h2>
                    <div class="rating-summary">
                        <div class="average-rating">
                            <div class="rating-value" id="averageRating">-</div>
                            <div class="rating-label">Average Rating</div>
                        </div>
                        <div class="total-reviews">
                            <div class="reviews-count" id="totalReviews">-</div>
                            <div class="reviews-label">Total Reviews</div>
                        </div>
                    </div>
                    <div class="rating-stars" id="ratingStars">
                        <!-- Stars will be populated by JavaScript -->
                    </div>
                </section>

                <!-- Recent Feedback -->
                <section class="card">
                    <h2 class="card-title">Recent Reviews</h2>
                    <div class="feedback-container">
                        <div class="loading-message">Loading feedback...</div>
                        <div class="feedback-list" style="display: none;"></div>
                        <div class="no-feedback-message" style="display: none;">
                            <p>You haven't received any feedback yet.</p>
                        </div>
                    </div>
                </section>
            </div>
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
        .logo-img{height:32px;filter:brightness(0) invert(1);}
        .logo-text{font-size:18px;font-weight:700;color:#fff;}
        .logo-go{color:#0e8f6f;}
        .profile-card{background:rgba(255,255,255,0.15);border-radius:12px;padding:14px;display:flex;flex-direction:column;align-items:center;gap:8px;color:#fff;text-align:center;}
        .avatar{width:56px;height:56px;border-radius:50%;background:rgba(255,255,255,0.3);display:flex;align-items:center;justify-content:center;font-size:24px;}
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
        .content-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;}
        .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;border:1px solid #edf7ef;}
        .card-title{margin:0 0 16px;color:#1f9e62;font-size:1rem;font-weight:800;}
        
        /* Rating Summary Styles */
        .rating-summary{display:flex;justify-content:space-around;text-align:center;margin-bottom:20px;}
        .average-rating, .total-reviews{display:flex;flex-direction:column;align-items:center;}
        .rating-value{font-size:2.5rem;font-weight:700;color:#1f9e62;}
        .reviews-count{font-size:2rem;font-weight:700;color:#1f9e62;}
        .rating-label, .reviews-label{font-size:0.8rem;color:var(--muted);}
        .rating-stars{display:flex;justify-content:center;gap:5px;font-size:1.5rem;color:#ddd;}
        .rating-stars .star{color:#f39c12;}
        
        /* Feedback List Styles */
        .feedback-container{min-height: 300px;}
        .loading-message, .no-feedback-message{text-align:center;padding:40px 20px;color:var(--muted);}
        .feedback-item{padding:16px;border-bottom:1px solid #eee;}
        .feedback-item:last-child{border-bottom:none;}
        .passenger-name{font-weight:700;color:var(--dark);margin-bottom:5px;}
        .feedback-rating{color:#f39c12;margin-bottom:8px;}
        .feedback-comment{color:var(--muted);font-style:italic;margin-bottom:8px;}
        .feedback-date{font-size:0.75rem;color:#95a5a6;}
        .btn{padding:12px 16px;border:none;border-radius:10px;font-family:'Poppins',sans-serif;font-weight:700;cursor:pointer;transition:all .2s ease;text-align:center;font-size:0.75rem;text-decoration:none;display:inline-block;}
        .btn-primary{background:var(--green);color:#fff;}
        .btn-primary:hover{background:#27ae60;}
        .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100;cursor:pointer;}
        
        @media(max-width:992px){
            .hamburger{display:block;}
            .dashboard-main{margin-left:0;padding:12px;}
            .sidebar{position:fixed;left:0;top:0;height:100vh;width:100%;max-width:260px;transform:translateX(-100%);transition:transform 0.3s ease;z-index:1050;}
            .sidebar.active{transform:translateX(0);}
            .content-grid{grid-template-columns:1fr;}
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const USER_ID = <?php echo intval($logged_in_user_id); ?>;
            
            // Fetch driver feedback
            async function fetchDriverFeedback() {
                try {
                    const response = await fetch(`../../src/api/get_driver_feedback.php?driver_id=${USER_ID}`);
                    const data = await response.json();
                    
                    if (data.success) {
                        // Update rating summary
                        document.getElementById('averageRating').textContent = data.average_rating;
                        document.getElementById('totalReviews').textContent = data.total_reviews;
                        
                        // Update rating stars
                        const ratingStars = document.getElementById('ratingStars');
                        ratingStars.innerHTML = '';
                        const fullStars = Math.floor(data.average_rating);
                        const hasHalfStar = data.average_rating % 1 >= 0.5;
                        
                        for (let i = 1; i <= 5; i++) {
                            const star = document.createElement('span');
                            star.className = 'star';
                            if (i <= fullStars) {
                                star.innerHTML = '★';
                            } else if (i === fullStars + 1 && hasHalfStar) {
                                star.innerHTML = '★'; // For simplicity, we'll just show full stars
                            } else {
                                star.innerHTML = '☆';
                            }
                            ratingStars.appendChild(star);
                        }
                        
                        // Update feedback list
                        const container = document.querySelector('.feedback-container');
                        const loadingMessage = document.querySelector('.loading-message');
                        const feedbackList = document.querySelector('.feedback-list');
                        const noFeedbackMessage = document.querySelector('.no-feedback-message');
                        
                        loadingMessage.style.display = 'none';
                        
                        if (data.feedbacks && data.feedbacks.length > 0) {
                            feedbackList.style.display = 'block';
                            feedbackList.innerHTML = data.feedbacks.map(feedback => `
                                <div class="feedback-item">
                                    <div class="passenger-name">${feedback.passenger_name}</div>
                                    <div class="feedback-rating">
                                        ${'★'.repeat(feedback.rating)}${'☆'.repeat(5 - feedback.rating)}
                                    </div>
                                    ${feedback.comment ? `<div class="feedback-comment">"${feedback.comment}"</div>` : ''}
                                    <div class="feedback-date">${new Date(feedback.created_at).toLocaleDateString()}</div>
                                </div>
                            `).join('');
                        } else {
                            noFeedbackMessage.style.display = 'block';
                        }
                    } else {
                        document.querySelector('.loading-message').textContent = 'Failed to load feedback.';
                    }
                } catch (error) {
                    console.error('Error fetching driver feedback:', error);
                    document.querySelector('.loading-message').textContent = 'Failed to load feedback.';
                }
            }
            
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
            
            // Load driver feedback on page load
            fetchDriverFeedback();
        });
    </script>
</body>
</html>