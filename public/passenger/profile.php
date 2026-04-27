<?php
// Passenger Profile Page
include_once '../../src/middleware/auth.php';
requireRole('passenger');

// Include database connection
include_once '../../src/config/database.php';

try {
    $database = new Database();
    $pdo = $database->connect();
    
    // Fetch user details including profile picture
    $stmt = $pdo->prepare("SELECT id, full_name, email, home_address, profile_picture FROM users WHERE id = ?");
    $stmt->execute([$logged_in_user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header("Location: ../logout.php");
        exit;
    }
} catch (Exception $e) {
    $error = "Error fetching user data: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - TriGO</title>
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
                    <span class="avatar-icon">👤</span>
                <?php endif; ?>
            </div>
            <div class="profile-email"><?php echo htmlspecialchars($logged_in_user_email); ?></div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="menu-link">Book Tricycle</a></li>
            <li><a href="booking_history.php" class="menu-link">Booking History</a></li>
            <li><a href="feedback.php" class="menu-link">Feedback</a></li>
            <li><a href="../logout.php" class="menu-link">Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-main">
        <div class="container">
            <section class="welcome-banner">
                <h1 class="banner-title">Your Profile</h1>
                <p class="banner-subtitle">Manage your passenger information</p>
            </section>

            <div class="content-grid">
                <section class="card">
                    <h2 class="card-title">Personal Information</h2>
                    <form class="profile-form" id="profileForm" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="profilePicture">Profile Picture</label>
                            <input type="file" id="profilePicture" name="profile_picture" accept="image/*">
                            <?php if (!empty($user['profile_picture'])): ?>
                                <div class="current-profile-picture">
                                    <img src="../../public/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Current Profile Picture" style="max-width: 100px; margin-top: 10px;">
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="fullName">Full Name</label>
                            <input type="text" id="fullName" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="homeAddress">Home Address</label>
                            <textarea id="homeAddress" name="home_address" readonly><?php echo htmlspecialchars($user['home_address'] ?? ''); ?></textarea>
                        </div>
                        <button type="button" class="btn btn-primary" id="editProfileBtn">Edit Profile</button>
                        <button type="submit" class="btn btn-primary" id="saveProfileBtn" style="display: none;">Save Changes</button>
                        <button type="button" class="btn btn-secondary" id="cancelEditBtn" style="display: none;">Cancel</button>
                    </form>
                </section>

                <section class="card">
                    <h2 class="card-title">Account Security</h2>
                    <div class="security-section">
                        <div class="security-item">
                            <div class="security-info">
                                <h3>Password</h3>
                                <p>Last changed: Not available</p>
                            </div>
                            <button class="btn btn-secondary">Change Password</button>
                        </div>
                        <div class="security-item">
                            <div class="security-info">
                                <h3>Two-Factor Authentication</h3>
                                <p>Add an extra layer of security to your account</p>
                            </div>
                            <button class="btn btn-secondary">Enable</button>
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
        .profile-card{background:rgba(255,255,255,0.15);border-radius:12px;padding:14px;display:flex;flex-direction:column;align-items:center;gap:8px;color:#fff;text-align:center;cursor: pointer;}
        .avatar{width:56px;height:56px;border-radius:50%;background:rgba(255,255,255,0.3);display:flex;align-items:center;justify-content:center;font-size:24px;overflow: hidden;}
        .profile-img{width:100%;height:100%;object-fit:cover;}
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
        .content-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;}
        .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;border:1px solid #edf7ef;}
        .card-title{margin:0 0 16px;color:#1f9e62;font-size:1rem;font-weight:800;}
        .form-group{margin-bottom:16px;}
        .form-group label{display:block;margin-bottom:6px;font-weight:600;color:var(--dark);}
        .form-group input, .form-group textarea{width:100%;padding:12px;border:1px solid #dbe8de;border-radius:12px;font-family:'Poppins',sans-serif;font-size:0.9rem;background:#f8f9fa;}
        .form-group input[readonly], .form-group textarea[readonly]{background:#f0f0f0;}
        .form-group input[type="file"]{background:#fff;padding: 6px;}
        .btn{padding:12px 16px;border:none;border-radius:10px;font-family:'Poppins',sans-serif;font-weight:700;cursor:pointer;transition:all .2s ease;text-align:center;font-size:0.75rem;display:inline-block;}
        .btn-primary{background:var(--green);color:#fff;}
        .btn-primary:hover{background:#27ae60;}
        .btn-secondary{background:#7f8c8d;color:#fff;}
        .btn-secondary:hover{background:#95a5a6;}
        .security-section{display:flex;flex-direction:column;gap:16px;}
        .security-item{display:flex;justify-content:space-between;align-items:center;padding:16px;border:1px solid #ecf0f1;border-radius:12px;}
        .security-info h3{margin:0 0 4px;color:var(--dark);font-size:0.9rem;}
        .security-info p{margin:0;color:var(--muted);font-size:0.8rem;}
        .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100;cursor:pointer;}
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
            .content-grid{grid-template-columns:1fr;}
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const editBtn = document.getElementById('editProfileBtn');
            const saveBtn = document.getElementById('saveProfileBtn');
            const cancelBtn = document.getElementById('cancelEditBtn');
            const formInputs = document.querySelectorAll('#profileForm input, #profileForm textarea');
            const profilePictureInput = document.getElementById('profilePicture');
            
            // Store original values
            const originalValues = {};
            formInputs.forEach(input => {
                if (input.type !== 'submit' && input.type !== 'button' && input.type !== 'file') {
                    originalValues[input.name] = input.value;
                }
            });
            
            editBtn.addEventListener('click', () => {
                // Enable editing for relevant fields
                document.getElementById('fullName').removeAttribute('readonly');
                document.getElementById('homeAddress').removeAttribute('readonly');
                profilePictureInput.removeAttribute('disabled');
                
                // Show save and cancel buttons, hide edit button
                editBtn.style.display = 'none';
                saveBtn.style.display = 'inline-block';
                cancelBtn.style.display = 'inline-block';
            });
            
            cancelBtn.addEventListener('click', () => {
                // Restore original values
                formInputs.forEach(input => {
                    if (input.name in originalValues && input.type !== 'file') {
                        input.value = originalValues[input.name];
                    }
                });
                
                // Disable editing
                document.getElementById('fullName').setAttribute('readonly', 'readonly');
                document.getElementById('homeAddress').setAttribute('readonly', 'readonly');
                profilePictureInput.setAttribute('disabled', 'disabled');
                
                // Show edit button, hide save and cancel buttons
                editBtn.style.display = 'inline-block';
                saveBtn.style.display = 'none';
                cancelBtn.style.display = 'none';
            });
            
            // Handle form submission
            document.getElementById('profileForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const formData = new FormData(e.target);
                
                try {
                    const response = await fetch('../../src/api/update_profile.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (response.ok) {
                        showBookingModal('Profile updated successfully!', true);
                        setTimeout(() => {
                            location.reload(); // Refresh the page to show updated profile picture
                        }, 1500);
                    } else {
                        showBookingModal('Error updating profile: ' + result.message, false);
                    }
                } catch (error) {
                    console.error('Error updating profile:', error);
                    showBookingModal('Error updating profile. Please try again.', false);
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