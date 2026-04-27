<?php
// Chairman Reports Page
include_once __DIR__ . '/../../../src/middleware/auth.php';
requireRole('chairman');

// Include database connection
include_once __DIR__ . '/../../../src/config/database.php';

try {
    $database = new Database();
    $pdo = $database->connect();
    
    // Fetch some sample report data
    $total_drivers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'driver'")->fetchColumn();
    $total_passengers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'passenger'")->fetchColumn();
    $total_rides = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    $completed_rides = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();
} catch (Exception $e) {
    $error = "Error fetching report data: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Reports - TriGO Chairman</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body class="dashboard-body">
    <button class="hamburger" id="sidebarToggle" aria-label="Toggle Menu">☰</button>
    <nav class="sidebar">
        <div class="sidebar-header">
            <div class="logo-container">
                <img src="../../assets/img/whitelogo.png" alt="TriGO Logo" class="logo-img">
                <span class="logo-text"><span class="logo-go">Tri</span>GO</span>
            </div>
        </div>
        <div class="profile-card" onclick="window.location.href='../profile.php'">
            <div class="avatar"><span class="avatar-icon">👤</span></div>
            <div class="profile-email"><?php echo htmlspecialchars($logged_in_user_email); ?></div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="../chairman_home.php" class="menu-link">Dashboard</a></li>
            <li class="has-submenu">
                <a href="driver_registrations.php" class="menu-link">Management</a>
                <ul class="submenu">
                    <li><a href="driver_registrations.php" class="submenu-link">Driver Registrations</a></li>
                    <li><a href="driver_accounts.php" class="submenu-link">Driver Accounts</a></li>
                    <li><a href="monitor_drivers.php" class="submenu-link">Monitor Drivers</a></li>
                    <li><a href="driver_appeals.php" class="submenu-link">Driver Appeals</a></li>
                    <li><a href="bad_feedbacks.php" class="submenu-link">Bad Feedbacks</a></li>
                    <li><a href="fare_matrix.php" class="submenu-link">Fare Matrix</a></li>
                </ul>
            </li>
            <li><a href="reports.php" class="menu-link active">Reports</a></li>
            <li><a href="../profile.php" class="menu-link">Profile</a></li>
            <li><a href="../../logout.php" class="menu-link">Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-main">
        <div class="container">
            <section class="welcome-banner">
                <h1 class="banner-title">System Reports</h1>
                <p class="banner-subtitle">Generate usage and performance reports</p>
            </section>

            <!-- Quick Stats -->
            <section class="stats-section">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $total_drivers; ?></div>
                        <div class="stat-label">Total Drivers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $total_passengers; ?></div>
                        <div class="stat-label">Total Passengers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $total_rides; ?></div>
                        <div class="stat-label">Total Rides</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $completed_rides; ?></div>
                        <div class="stat-label">Completed Rides</div>
                    </div>
                </div>
            </section>

            <section class="card">
                <h2 class="card-title">Generate Reports</h2>
                <form id="reportForm" class="report-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="report_type">Report Type</label>
                            <select id="report_type" name="report_type" required>
                                <option value="">Select Report Type</option>
                                <option value="driver_performance">Driver Performance</option>
                                <option value="ride_statistics">Ride Statistics</option>
                                <option value="user_activity">User Activity</option>
                                <option value="financial_summary">Financial Summary</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="date_range">Date Range</label>
                            <select id="date_range" name="date_range" required>
                                <option value="">Select Date Range</option>
                                <option value="today">Today</option>
                                <option value="week">This Week</option>
                                <option value="month">This Month</option>
                                <option value="quarter">This Quarter</option>
                                <option value="year">This Year</option>
                                <option value="custom">Custom Range</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row custom-date-range" style="display: none;">
                        <div class="form-group">
                            <label for="start_date">Start Date</label>
                            <input type="date" id="start_date" name="start_date">
                        </div>
                        
                        <div class="form-group">
                            <label for="end_date">End Date</label>
                            <input type="date" id="end_date" name="end_date">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="format">Output Format</label>
                        <select id="format" name="format" required>
                            <option value="pdf">PDF</option>
                            <option value="csv">CSV</option>
                            <option value="xlsx">Excel (XLSX)</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Generate Report</button>
                </form>
            </section>

            <section class="card">
                <h2 class="card-title">Recent Reports</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Report Name</th>
                                <th>Generated On</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Monthly Driver Performance</td>
                                <td>Nov 20, 2025</td>
                                <td>Driver Performance</td>
                                <td><span class="status completed">Completed</span></td>
                                <td>
                                    <button class="btn btn-primary btn-sm">Download</button>
                                    <button class="btn btn-secondary btn-sm">View</button>
                                </td>
                            </tr>
                            <tr>
                                <td>Q3 Financial Summary</td>
                                <td>Oct 15, 2025</td>
                                <td>Financial Summary</td>
                                <td><span class="status completed">Completed</span></td>
                                <td>
                                    <button class="btn btn-primary btn-sm">Download</button>
                                    <button class="btn btn-secondary btn-sm">View</button>
                                </td>
                            </tr>
                            <tr>
                                <td>Weekly Ride Statistics</td>
                                <td>Nov 15, 2025</td>
                                <td>Ride Statistics</td>
                                <td><span class="status completed">Completed</span></td>
                                <td>
                                    <button class="btn btn-primary btn-sm">Download</button>
                                    <button class="btn btn-secondary btn-sm">View</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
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
        
        /* Submenu styles */
        .submenu{list-style:none;padding:0;margin:8px 0 0 0;display:none;}
        .has-submenu:hover .submenu{display:block;}
        .submenu-link{display:block;padding:8px 12px;margin:4px 8px;border-radius:20px;color:rgba(255,255,255,0.9);text-decoration:none;font-weight:500;font-size:0.7rem;background:rgba(0,0,0,0.1);border:none;text-align:left;}
        .submenu-link:hover{background:rgba(255,255,255,0.2);}
        .submenu-link.active{background:rgba(255,255,255,0.3);color:#fff;}

        .dashboard-main{margin-left:260px;padding:24px;}
        .container{max-width:1200px;margin:0 auto;}
        .welcome-banner{background:var(--bg);border-radius:var(--radius);box-shadow:var(--shadow);padding:24px;margin-bottom:24px;text-align:center;border:1px solid #ddf5e6;}
        .banner-title{margin:0;color:#1f9e62;font-size:1.1rem;font-weight:800;}
        .banner-subtitle{margin:6px 0 0;color:var(--muted);font-size:0.7rem;}
        .stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:24px;margin-bottom:24px;}
        .stat-card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;text-align:center;border:1px solid #edf7ef;}
        .stat-value{font-size:26px;font-weight:800;color:#1f9e62;margin-bottom:6px;}
        .stat-label{color:var(--muted);}
        .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;border:1px solid #edf7ef;margin-bottom:24px;}
        .card-title{margin:0 0 16px;color:#1f9e62;font-size:1rem;font-weight:800;}
        .form-group{margin-bottom:20px;}
        .form-group label{display:block;margin-bottom:6px;font-weight:600;color:var(--dark);}
        .form-group select, .form-group input{width:100%;padding:12px;border:1px solid #dbe8de;border-radius:12px;font-family:'Poppins',sans-serif;font-size:0.9rem;background:#f8f9fa;}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
        .btn{padding:12px 16px;border:none;border-radius:10px;font-family:'Poppins',sans-serif;font-weight:700;cursor:pointer;transition:all .2s ease;text-align:center;font-size:0.75rem;display:inline-block;}
        .btn-primary{background:var(--green);color:#fff;}
        .btn-primary:hover{background:#27ae60;}
        .btn-secondary{background:#7f8c8d;color:#fff;}
        .btn-secondary:hover{background:#95a5a6;}
        .btn-sm{padding:6px 10px;font-size:0.65rem;}
        .alert{padding:12px;border-radius:8px;margin:16px 0;}
        .alert-danger{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;}
        .data-table{width:100%;border-collapse:collapse;margin:16px 0;}
        .data-table th, .data-table td{padding:12px;text-align:left;border-bottom:1px solid #ecf0f1;}
        .data-table th{background:#f8f9fa;font-weight:600;color:var(--dark);}
        .data-table tr:hover{background:#f5f7fa;}
        .status{padding:4px 8px;border-radius:4px;font-size:0.7rem;font-weight:600;}
        .status.completed{background:#d4edda;color:#155724;}
        .status.pending{background:#fff3cd;color:#856404;}
        .table-responsive{overflow-x:auto;}
        .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100;cursor:pointer;}
        
        @media(max-width:992px){
            .hamburger{display:block;}
            .dashboard-main{margin-left:0;padding:12px;}
            .sidebar{position:fixed;left:0;top:0;height:100vh;width:100%;max-width:260px;transform:translateX(-100%);transition:transform 0.3s ease;z-index:1050;}
            .sidebar.active{transform:translateX(0);}
            .stats-grid{grid-template-columns:repeat(2,1fr);}
            .form-row{grid-template-columns:1fr;}
        }
        
        @media(max-width:768px){
            .stats-grid{grid-template-columns:1fr;}
        }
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
          if (isSuccess) setTimeout(() => { modal.classList.remove('show'); setTimeout(() => modal.remove(), 3000); }, 3000);
        }

        document.getElementById('sidebarToggle')?.addEventListener('click',()=>{
            document.querySelector('.sidebar')?.classList.toggle('collapsed');
        });

        // Show/hide custom date range fields
        document.getElementById('date_range')?.addEventListener('change', function() {
            const customDateRange = document.querySelector('.custom-date-range');
            if (this.value === 'custom') {
                customDateRange.style.display = 'grid';
            } else {
                customDateRange.style.display = 'none';
            }
        });

        // Handle form submission
        document.getElementById('reportForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Get form data
            const formData = new FormData(this);
            const data = {
                report_type: formData.get('report_type'),
                date_range: formData.get('date_range'),
                format: formData.get('format')
            };
            
            // Add custom date range if selected
            if (data.date_range === 'custom') {
                data.start_date = formData.get('start_date');
                data.end_date = formData.get('end_date');
            }
            
            // Make API call to generate report
            fetch('../../../src/api/chairman/generate_reports.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                showBookingModal(data.message, response.ok);
                if (response.ok) {
                    // Reset form after successful submission
                    setTimeout(() => {
                        this.reset();
                        // Hide custom date range if it was shown
                        document.querySelector('.custom-date-range').style.display = 'none';
                    }, 1500);
                }
            })
            .catch(error => {
                showBookingModal('Error generating report: ' + error.message, false);
            });
        });
    </script>
</body>
</html>