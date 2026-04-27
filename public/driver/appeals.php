<?php
// Driver Appeals Page
include_once '../../src/middleware/auth.php';
requireRole('driver');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appeals - TriGO Driver</title>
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
            <li><a href="feedback.php" class="menu-link">Feedback</a></li>
            <li><a href="appeals.php" class="menu-link active">Appeals</a></li>
            <li><a href="profile.php" class="menu-link">Profile</a></li>
            <li><a href="../logout.php" class="menu-link">Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-main">
        <div class="container">
            <section class="welcome-banner">
                <h1 class="banner-title">File an Appeal</h1>
                <p class="banner-subtitle">Submit an appeal for complaints against your account</p>
            </section>

            <section class="card">
                <h2 class="card-title">Submit New Appeal</h2>
                <form id="appealForm" class="appeal-form">
                    <div class="form-group">
                        <label for="complaint_id">Related Complaint (Optional)</label>
                        <select id="complaint_id" name="complaint_id">
                            <option value="">Select a complaint (if applicable)</option>
                            <!-- Options will be populated by JavaScript -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="reason">Appeal Reason *</label>
                        <textarea id="reason" name="reason" rows="5" placeholder="Explain why you believe this complaint is unfair or incorrect..." required></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Submit Appeal</button>
                </form>
            </section>

            <section class="card">
                <h2 class="card-title">Your Appeals</h2>
                <div class="appeals-container">
                    <div class="loading-message">Loading your appeals...</div>
                    <div class="appeals-list" style="display: none;"></div>
                    <div class="no-appeals-message" style="display: none;">
                        <p>You haven't submitted any appeals yet.</p>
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
            --danger:#e74c3c;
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
        .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;border:1px solid #edf7ef;margin-bottom:24px;}
        .card-title{margin:0 0 16px;color:#1f9e62;font-size:1rem;font-weight:800;}
        
        /* Form Styles */
        .appeal-form{margin-bottom:20px;}
        .form-group{margin-bottom:20px;}
        .form-group label{display:block;margin-bottom:8px;font-weight:600;color:var(--dark);}
        .form-group input, .form-group select, .form-group textarea{width:100%;padding:12px;border:1px solid #ddd;border-radius:8px;font-family:'Poppins',sans-serif;font-size:0.9rem;}
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus{outline:none;border-color:var(--green);}
        .btn{padding:12px 16px;border:none;border-radius:10px;font-family:'Poppins',sans-serif;font-weight:700;cursor:pointer;transition:all .2s ease;text-align:center;font-size:0.75rem;text-decoration:none;display:inline-block;}
        .btn-primary{background:var(--green);color:#fff;}
        .btn-primary:hover{background:#27ae60;}
        
        /* Appeals List Styles */
        .appeals-container{min-height: 300px;}
        .loading-message, .no-appeals-message{text-align:center;padding:40px 20px;color:var(--muted);}
        .appeal-item{padding:16px;border-bottom:1px solid #eee;}
        .appeal-item:last-child{border-bottom:none;}
        .appeal-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;}
        .appeal-status{padding:4px 8px;border-radius:4px;font-size:0.7rem;font-weight:600;}
        .appeal-status.pending{background:#fff3cd;color:#856404;}
        .appeal-status.approved{background:#d4edda;color:#155724;}
        .appeal-status.rejected{background:#f8d7da;color:#721c24;}
        .appeal-reason{color:var(--muted);margin-bottom:8px;}
        .appeal-date{font-size:0.75rem;color:#95a5a6;}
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
            
            // Fetch driver complaints to populate the dropdown
            async function fetchDriverComplaints() {
                try {
                    const response = await fetch(`../../src/api/get_driver_complaints.php?driver_id=${USER_ID}`);
                    const data = await response.json();
                    
                    if (data.success) {
                        const complaintSelect = document.getElementById('complaint_id');
                        data.complaints.forEach(complaint => {
                            const option = document.createElement('option');
                            option.value = complaint.id;
                            option.textContent = `${complaint.category.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())} - ${new Date(complaint.created_at).toLocaleDateString()}`;
                            complaintSelect.appendChild(option);
                        });
                    }
                } catch (error) {
                    console.error('Error fetching driver complaints:', error);
                }
            }
            
            // Fetch driver appeals
            async function fetchDriverAppeals() {
                try {
                    const response = await fetch(`../../src/api/get_driver_appeals.php?driver_id=${USER_ID}`);
                    const data = await response.json();
                    
                    const container = document.querySelector('.appeals-container');
                    const loadingMessage = document.querySelector('.loading-message');
                    const appealsList = document.querySelector('.appeals-list');
                    const noAppealsMessage = document.querySelector('.no-appeals-message');
                    
                    loadingMessage.style.display = 'none';
                    
                    if (data.success) {
                        if (data.appeals && data.appeals.length > 0) {
                            appealsList.style.display = 'block';
                            appealsList.innerHTML = data.appeals.map(appeal => `
                                <div class="appeal-item">
                                    <div class="appeal-header">
                                        <strong>Appeal #${appeal.id}</strong>
                                        <span class="appeal-status ${appeal.status}">${appeal.status.charAt(0).toUpperCase() + appeal.status.slice(1)}</span>
                                    </div>
                                    <div class="appeal-reason">${appeal.reason.substring(0, 100)}${appeal.reason.length > 100 ? '...' : ''}</div>
                                    <div class="appeal-date">Submitted: ${new Date(appeal.created_at).toLocaleDateString()}</div>
                                </div>
                            `).join('');
                        } else {
                            noAppealsMessage.style.display = 'block';
                        }
                    } else {
                        loadingMessage.textContent = 'Failed to load appeals.';
                        loadingMessage.style.display = 'block';
                    }
                } catch (error) {
                    console.error('Error fetching driver appeals:', error);
                    document.querySelector('.loading-message').textContent = 'Failed to load appeals.';
                }
            }
            
            // Handle form submission
            document.getElementById('appealForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const formData = new FormData(e.target);
                const data = {
                    driver_id: USER_ID,
                    complaint_id: formData.get('complaint_id') || null,
                    reason: formData.get('reason')
                };
                
                try {
                    const response = await fetch('../../src/api/submit_appeal.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(data)
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        alert('Appeal submitted successfully!');
                        e.target.reset();
                        fetchDriverAppeals(); // Refresh the appeals list
                    } else {
                        alert('Error submitting appeal: ' + result.message);
                    }
                } catch (error) {
                    console.error('Error submitting appeal:', error);
                    alert('Error submitting appeal. Please try again.');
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
            
            // Load data on page load
            fetchDriverComplaints();
            fetchDriverAppeals();
        });
    </script>
</body>
</html>