<?php
// Chairman Driver Appeals Management Page
include_once __DIR__ . '/../../../src/middleware/auth.php';
requireRole('chairman');

// Include database connection
include_once __DIR__ . '/../../../src/config/database.php';

try {
    $database = new Database();
    $pdo = $database->connect();
    
    // Fetch pending appeals with related driver and complaint information
    $stmt = $pdo->prepare("
        SELECT 
            da.id as appeal_id,
            da.reason as appeal_reason,
            da.created_at as appeal_date,
            u.id as driver_id,
            u.full_name as driver_name,
            u.email as driver_email,
            c.id as complaint_id,
            c.category as complaint_category,
            c.description as complaint_description,
            c.created_at as complaint_date
        FROM driver_appeals da
        JOIN users u ON da.driver_id = u.id
        LEFT JOIN complaints c ON da.complaint_id = c.id
        WHERE da.status = 'pending'
        ORDER BY da.created_at DESC
    ");
    $stmt->execute();
    $appeals = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Error fetching appeals: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Appeals - TriGO Chairman</title>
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
                <a href="#" class="menu-link active">Management</a>
                <ul class="submenu">
                    <li><a href="driver_registrations.php" class="submenu-link">Driver Registrations</a></li>
                    <li><a href="driver_accounts.php" class="submenu-link">Driver Accounts</a></li>
                    <li><a href="monitor_drivers.php" class="submenu-link">Monitor Drivers</a></li>
                    <li><a href="driver_appeals.php" class="submenu-link active">Driver Appeals</a></li>
                    <li><a href="bad_feedbacks.php" class="submenu-link">Bad Feedbacks</a></li>
                    <li><a href="fare_matrix.php" class="submenu-link">Fare Matrix</a></li>
                </ul>
            </li>
            <li><a href="reports.php" class="menu-link">Reports</a></li>
            <li><a href="../profile.php" class="menu-link">Profile</a></li>
            <li><a href="../../logout.php" class="menu-link">Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-main">
        <div class="container">
            <section class="welcome-banner">
                <h1 class="banner-title">Driver Appeals</h1>
                <p class="banner-subtitle">Review driver appeals before taking action</p>
            </section>

            <section class="card">
                <h2 class="card-title">Pending Appeals</h2>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php elseif (empty($appeals)): ?>
                    <p>No pending appeals at this time.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Driver</th>
                                    <th>Complaint</th>
                                    <th>Appeal Reason</th>
                                    <th>Date Submitted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appeals as $appeal): ?>
                                    <tr>
                                        <td>
                                            <div><strong><?php echo htmlspecialchars($appeal['driver_name']); ?></strong></div>
                                            <div class="text-muted"><?php echo htmlspecialchars($appeal['driver_email']); ?></div>
                                        </td>
                                        <td>
                                            <div><strong><?php echo ucfirst(str_replace('_', ' ', $appeal['complaint_category'])); ?></strong></div>
                                            <div class="text-muted"><?php echo htmlspecialchars(substr($appeal['complaint_description'], 0, 50)) . (strlen($appeal['complaint_description']) > 50 ? '...' : ''); ?></div>
                                        </td>
                                        <td><?php echo htmlspecialchars(substr($appeal['appeal_reason'], 0, 50)) . (strlen($appeal['appeal_reason']) > 50 ? '...' : ''); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($appeal['appeal_date'])); ?></td>
                                        <td>
                                            <button class="btn btn-info btn-sm" onclick="viewAppealDetails(<?php echo $appeal['appeal_id']; ?>)">View</button>
                                            <button class="btn btn-success btn-sm" onclick="approveAppeal(<?php echo $appeal['appeal_id']; ?>)">Approve</button>
                                            <button class="btn btn-danger btn-sm" onclick="rejectAppeal(<?php echo $appeal['appeal_id']; ?>)">Reject</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <!-- Appeal Details Modal -->
    <div id="appealModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>Appeal Details</h2>
            <div id="appealDetailsContent"></div>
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
            --danger:#e74c3c;
            --warning:#f39c12;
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
        .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;border:1px solid #edf7ef;margin-bottom:24px;}
        .card-title{margin:0 0 16px;color:#1f9e62;font-size:1rem;font-weight:800;}
        .data-table{width:100%;border-collapse:collapse;margin:16px 0;}
        .data-table th, .data-table td{padding:12px;text-align:left;border-bottom:1px solid #ecf0f1;}
        .data-table th{background:#f8f9fa;font-weight:600;color:var(--dark);}
        .data-table tr:hover{background:#f5f7fa;}
        .btn{padding:8px 12px;border:none;border-radius:8px;font-family:'Poppins',sans-serif;font-weight:600;cursor:pointer;transition:all .2s ease;font-size:0.7rem;display:inline-block;}
        .btn-primary{background:var(--green);color:#fff;}
        .btn-primary:hover{background:#27ae60;}
        .btn-secondary{background:#7f8c8d;color:#fff;}
        .btn-secondary:hover{background:#95a5a6;}
        .btn-success{background:#27ae60;color:#fff;}
        .btn-success:hover{background:#219653;}
        .btn-danger{background:var(--danger);color:#fff;}
        .btn-danger:hover{background:#c0392b;}
        .btn-warning{background:var(--warning);color:#fff;}
        .btn-warning:hover{background:#d68910;}
        .btn-info{background:#3498db;color:#fff;}
        .btn-info:hover{background:#2980b9;}
        .btn-sm{padding:6px 10px;font-size:0.65rem;}
        .alert{padding:12px;border-radius:8px;margin:16px 0;}
        .alert-danger{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;}
        .table-responsive{overflow-x:auto;}
        .text-muted{color:var(--muted);font-size:0.8rem;}
        .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100;cursor:pointer;}
        
        /* Modal Styles */
        .modal{position:fixed;z-index:1200;left:0;top:0;width:100%;height:100%;overflow:auto;background-color:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;}
        .modal-content{background-color:#fefefe;margin:auto;padding:20px;border:1px solid #888;width:80%;max-width:600px;border-radius:8px;position:relative;}
        .close{color:#aaa;float:right;font-size:28px;font-weight:bold;position:absolute;top:10px;right:15px;cursor:pointer;}
        .close:hover,.close:focus{color:black;text-decoration:none;cursor:pointer;}
        .detail-section{margin-bottom:20px;}
        .detail-section h3{margin-top:0;margin-bottom:10px;color:var(--dark);}
        .detail-item{margin-bottom:8px;}
        .detail-label{font-weight:bold;color:var(--dark);}
        
        @media(max-width:992px){
            .hamburger{display:block;}
            .dashboard-main{margin-left:0;padding:12px;}
            .sidebar{position:fixed;left:0;top:0;height:100vh;width:100%;max-width:260px;transform:translateX(-100%);transition:transform 0.3s ease;z-index:1050;}
            .sidebar.active{transform:translateX(0);}
            .modal-content{width:95%;}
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

        // Function to view appeal details
        function viewAppealDetails(appealId) {
            fetch('../../../src/api/chairman/get_appeal_details.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    appeal_id: appealId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('appealDetailsContent').innerHTML = `
                        <div class="detail-section">
                            <h3>Driver Information</h3>
                            <div class="detail-item"><span class="detail-label">Name:</span> ${data.driver.full_name}</div>
                            <div class="detail-item"><span class="detail-label">Email:</span> ${data.driver.email}</div>
                            <div class="detail-item"><span class="detail-label">TODA Number:</span> ${data.driver.todanumber}</div>
                        </div>
                        
                        <div class="detail-section">
                            <h3>Original Complaint</h3>
                            <div class="detail-item"><span class="detail-label">Category:</span> ${data.complaint.category.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}</div>
                            <div class="detail-item"><span class="detail-label">Description:</span> ${data.complaint.description}</div>
                            <div class="detail-item"><span class="detail-label">Date:</span> ${new Date(data.complaint.created_at).toLocaleDateString()}</div>
                        </div>
                        
                        <div class="detail-section">
                            <h3>Driver Appeal</h3>
                            <div class="detail-item"><span class="detail-label">Reason:</span> ${data.appeal.reason}</div>
                            <div class="detail-item"><span class="detail-label">Date Submitted:</span> ${new Date(data.appeal.created_at).toLocaleDateString()}</div>
                        </div>
                    `;
                    document.getElementById('appealModal').style.display = 'block';
                } else {
                    showBookingModal(data.message, false);
                }
            })
            .catch(error => {
                showBookingModal('Error loading appeal details: ' + error.message, false);
            });
        }

        // Function to close modal
        function closeModal() {
            document.getElementById('appealModal').style.display = 'none';
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('appealModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Function to approve an appeal
        function approveAppeal(appealId) {
            if (confirm('Are you sure you want to approve this appeal? This will dismiss the related complaint.')) {
                fetch('../../../src/api/chairman/process_appeal.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        appeal_id: appealId,
                        action: 'approve'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    showBookingModal(data.message, response.ok);
                    if (response.ok) {
                        // Refresh the page after a short delay to show updated data
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    }
                })
                .catch(error => {
                    showBookingModal('Error approving appeal: ' + error.message, false);
                });
            }
        }

        // Function to reject an appeal
        function rejectAppeal(appealId) {
            if (confirm('Are you sure you want to reject this appeal? This will proceed with the original complaint.')) {
                fetch('../../../src/api/chairman/process_appeal.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        appeal_id: appealId,
                        action: 'reject'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    showBookingModal(data.message, response.ok);
                    if (response.ok) {
                        // Refresh the page after a short delay to show updated data
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    }
                })
                .catch(error => {
                    showBookingModal('Error rejecting appeal: ' + error.message, false);
                });
            }
        }
    </script>
</body>
</html>