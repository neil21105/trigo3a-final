<?php
// Chairman/Admin Homepage
include_once '../../src/middleware/auth.php';

// Ensure only chairmen can access this page
requireRole('chairman');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TriGO</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body class="dashboard-body">
    <button class="hamburger" id="sidebarToggle" aria-label="Toggle Menu">☰</button>
    <!-- Navigation -->
    <nav class="sidebar">
        <div class="sidebar-header">
            <div class="logo-container">
                <img src="../assets/img/whitelogo.png" alt="TriGO Logo" class="logo-img">
                <span class="logo-text"><span class="logo-go">Tri</span>GO</span>
            </div>
        </div>
        <div class="profile-card" onclick="window.location.href='profile.php'">
            <div class="avatar"><span class="avatar-icon">👤</span></div>
            <div class="profile-email"><?php echo htmlspecialchars($logged_in_user_email); ?></div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="chairman_home.php" class="menu-link active">Dashboard</a></li>
            <li class="has-submenu">
                <a href="#" class="menu-link">Management</a>
                <ul class="submenu">
                    <li><a href="management/driver_registrations.php" class="submenu-link">Driver Registrations</a></li>
                    <li><a href="management/driver_accounts.php" class="submenu-link">Driver Accounts</a></li>
                    <li><a href="management/monitor_drivers.php" class="submenu-link">Monitor Drivers</a></li>
                    <li><a href="management/driver_appeals.php" class="submenu-link">Driver Appeals</a></li>
                    <li><a href="management/fare_matrix.php" class="submenu-link">Fare Matrix</a></li>
                </ul>
            </li>
            <li><a href="management/reports.php" class="menu-link">Reports</a></li>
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
                <p class="banner-subtitle">System overview and management tools</p>
            </section>

            <!-- Quick Stats -->
            <section class="stats-section">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value">150</div>
                        <div class="stat-label">Total Drivers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">1,200</div>
                        <div class="stat-label">Total Passengers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">42</div>
                        <div class="stat-label">Active Rides</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">85%</div>
                        <div class="stat-label">System Uptime</div>
                    </div>
                </div>
            </section>

            <!-- Dashboard Charts -->
            <div class="dashboard-grid">
                <section class="chart-section">
                    <div class="card">
                        <h2 class="card-title">Daily Ride Volume</h2>
                        <div class="chart-placeholder">
                            <p>Interactive chart showing daily ride volume</p>
                        </div>
                    </div>
                </section>

                <section class="chart-section">
                    <div class="card">
                        <h2 class="card-title">Driver Performance</h2>
                        <div class="chart-placeholder">
                            <p>Chart showing driver performance metrics</p>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Management Actions -->
            <section class="management-section">
                <div class="card">
                    <h2 class="card-title">Management Actions</h2>
                    <div class="management-grid">
                        <div class="management-item">
                            <h3>Driver Registrations</h3>
                            <p>Pending approvals: 5</p>
                            <button class="btn btn-primary" onclick="window.location.href='management/driver_registrations.php'">Review</button>
                        </div>
                        <div class="management-item">
                            <h3>Driver Accounts</h3>
                            <p>Manage driver accounts and suspensions</p>
                            <button class="btn btn-primary" onclick="window.location.href='management/driver_accounts.php'">Manage</button>
                        </div>
                        <div class="management-item">
                            <h3>Fare Matrix</h3>
                            <p>Edit fare rates for Mamburao routes</p>
                            <button class="btn btn-primary" onclick="window.location.href='management/fare_matrix.php'">Edit</button>
                        </div>
                        <div class="management-item">
                            <h3>System Reports</h3>
                            <p>Generate usage and performance reports</p>
                            <button class="btn btn-primary" onclick="window.location.href='management/reports.php'">Generate</button>
                        </div>
                    </div>
                </div>
            </section>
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
        
        /* Submenu styles */
        .submenu{list-style:none;padding:0;margin:8px 0 0 0;display:none;}
        .has-submenu:hover .submenu{display:block;}
        .submenu-link{display:block;padding:8px 12px;margin:4px 8px;border-radius:20px;color:rgba(255,255,255,0.9);text-decoration:none;font-weight:500;font-size:0.7rem;background:rgba(0,0,0,0.1);border:none;text-align:left;}
        .submenu-link:hover{background:rgba(255,255,255,0.2);}
        .submenu-link.active{background:rgba(255,255,255,0.3);color:#fff;}

        .dashboard-main{margin-left:260px;padding:24px;}.container{max-width:1200px;margin:0 auto;}
        .welcome-banner{background:var(--bg);border-radius:var(--radius);box-shadow:var(--shadow);padding:24px;margin-bottom:24px;text-align:center;border:1px solid #ddf5e6;}
        .banner-title{margin:0;color:#1f9e62;font-size:1.1rem;font-weight:800;}.banner-subtitle{margin:6px 0 0;color:var(--muted);font-size:0.7rem;}
        .stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:24px;margin-bottom:24px;}
        .stat-card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;text-align:center;border:1px solid #edf7ef;}
        .stat-value{font-size:26px;font-weight:800;color:#1f9e62;margin-bottom:6px;}
        .stat-label{color:var(--muted);}
        .dashboard-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;}
        .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;border:1px solid #edf7ef;}
        .card-title{margin:0 0 6px;color:#1f9e62;font-size:1rem;font-weight:800;}.card-subtitle{margin:0 0 12px;color:var(--muted);font-size:0.7rem;}
        .chart-placeholder{height:250px;border-radius:12px;background:#ecf0f1;display:flex;align-items:center;justify-content:center;color:var(--muted);}
        .management-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:24px;}
        .management-item{padding:20px;border:1px solid #ecf0f1;border-radius:12px;}
        .management-item h3{margin:0 0 6px;color:var(--dark);font-size:0.9rem;} .management-item p{color:var(--muted);margin:0 0 12px;font-size:0.7rem;}
        .btn{padding:12px 16px;border:none;border-radius:10px;font-family:'Poppins',sans-serif;font-weight:700;cursor:pointer;transition:all .2s ease;text-align:center;font-size:0.75rem;}
        .btn-primary{background:var(--green);color:#fff;} .btn-primary:hover{background:#27ae60;}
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
            .dashboard-grid{grid-template-columns:1fr;}
            .stats-grid{grid-template-columns:repeat(2,1fr);}
            .management-grid{grid-template-columns:1fr;}
        }
        @media(max-width:768px){
            .stats-grid{grid-template-columns:1fr;}
        }
    </style>
<style>
    .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100}
    @media(max-width:992px){.hamburger{display:block} .dashboard-main{margin-left:0} .sidebar{transform:translateX(0);transition:transform .25s ease} .sidebar.collapsed{transform:translateX(-100%)} }
</style>
<script>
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

document.getElementById('sidebarToggle')?.addEventListener('click',()=>{
    document.querySelector('.sidebar')?.classList.toggle('collapsed');
});
</script>
</html>