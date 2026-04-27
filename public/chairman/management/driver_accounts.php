<?php
// Chairman Driver Accounts Management Page
include_once __DIR__ . '/../../../src/middleware/auth.php';
requireRole('chairman');

// Include database connection
include_once __DIR__ . '/../../../src/config/database.php';

try {
    $database = new Database();
    $pdo = $database->connect();
    
    // Get the chairman's TODA number
    $chairman_stmt = $pdo->prepare("SELECT todanumber FROM users WHERE id = ?");
    $chairman_stmt->execute([$logged_in_user_id]);
    $chairman = $chairman_stmt->fetch(PDO::FETCH_ASSOC);
    $chairman_toda_number = $chairman['todanumber'];
    
    // Fetch all drivers with their application details and feedback information for this chairman's TODA
    // Show all drivers who have been approved (not pending) and belong to this TODA
    $stmt = $pdo->prepare("
        SELECT 
            u.id, 
            u.full_name, 
            u.email, 
            u.todanumber, 
            u.status, 
            u.created_at,
            da.driver_license_number,
            da.driver_license_expiry,
            da.vehicle_make,
            da.vehicle_model,
            da.vehicle_year,
            da.plate_number,
            da.document_verified,
            COALESCE(AVG(f.rating), 0) as average_rating,
            COUNT(f.id) as total_feedbacks
        FROM users u 
        LEFT JOIN driver_applications da ON u.id = da.user_id
        LEFT JOIN feedback f ON u.id = f.driver_id
        WHERE u.role = 'driver' AND u.todanumber = ? AND u.status != 'pending'
        GROUP BY u.id, u.full_name, u.email, u.todanumber, u.status, u.created_at, 
                 da.driver_license_number, da.driver_license_expiry, da.vehicle_make, 
                 da.vehicle_model, da.vehicle_year, da.plate_number, da.document_verified
        ORDER BY u.created_at DESC
    ");
    $stmt->execute([$chairman_toda_number]);
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Error fetching drivers: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Accounts - TriGO Chairman</title>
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
                    <li><a href="driver_accounts.php" class="submenu-link active">Driver Accounts</a></li>
                    <li><a href="monitor_drivers.php" class="submenu-link">Monitor Drivers</a></li>
                    <li><a href="driver_appeals.php" class="submenu-link">Driver Appeals</a></li>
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
                <h1 class="banner-title">Driver Accounts</h1>
                <p class="banner-subtitle">Manage driver accounts and suspensions</p>
            </section>

            <section class="card">
                <h2 class="card-title">All Drivers</h2>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php elseif (empty($drivers)): ?>
                    <p>No drivers found in the system.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th>TODA Number</th>
                                    <th>License No.</th>
                                    <th>Vehicle</th>
                                    <th>Plate No.</th>
                                    <th>Feedback</th>
                                    <th>Verification</th>
                                    <th>Status</th>
                                    <th>Registration Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($drivers as $driver): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($driver['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($driver['email']); ?></td>
                                        <td><?php echo htmlspecialchars($driver['todanumber']); ?></td>
                                        <td><?php echo htmlspecialchars($driver['driver_license_number'] ?? 'N/A'); ?></td>
                                        <td>
                                            <?php 
                                            if ($driver['vehicle_make'] || $driver['vehicle_model'] || $driver['vehicle_year']) {
                                                echo htmlspecialchars(($driver['vehicle_make'] ?? '') . ' ' . ($driver['vehicle_model'] ?? '') . ' ' . ($driver['vehicle_year'] ?? ''));
                                            } else {
                                                echo 'N/A';
                                            }
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($driver['plate_number'] ?? 'N/A'); ?></td>
                                        <td>
                                            <?php if ($driver['total_feedbacks'] > 0): ?>
                                                <?php 
                                                    $avg_rating = $driver['average_rating'];
                                                    if ($avg_rating >= 4.0) {
                                                        $feedback_class = 'success';
                                                    } elseif ($avg_rating >= 3.0) {
                                                        $feedback_class = 'warning';
                                                    } else {
                                                        $feedback_class = 'danger';
                                                    }
                                                ?>
                                                <span class="status <?php echo $feedback_class; ?>">
                                                    <?php echo $driver['total_feedbacks']; ?> feedbacks, <?php echo number_format($driver['average_rating'], 1); ?>/5
                                                </span>
                                            <?php else: ?>
                                                <span class="status pending">
                                                    No feedbacks
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                                $verification_status = $driver['document_verified'] ?? 'pending';
                                                switch ($verification_status) {
                                                    case 'verified':
                                                        $verification_class = 'success';
                                                        $verification_text = 'Verified';
                                                        break;
                                                    case 'flagged':
                                                        $verification_class = 'danger';
                                                        $verification_text = 'Flagged';
                                                        break;
                                                    case 'pending':
                                                    default:
                                                        $verification_class = 'pending';
                                                        $verification_text = 'Pending';
                                                        break;
                                                }
                                            ?>
                                            <span class="status <?php echo $verification_class; ?>">
                                                <?php echo $verification_text; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status <?php echo $driver['status']; ?>">
                                                <?php echo ucfirst($driver['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($driver['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-info btn-sm" onclick="viewDriverDetails(<?php echo $driver['id']; ?>)">View</button>
                                            <?php if (($driver['document_verified'] ?? 'pending') === 'pending'): ?>
                                                <button class="btn btn-warning btn-sm" onclick="verifyDriverDocuments(<?php echo $driver['id']; ?>)">Verify</button>
                                            <?php endif; ?>
                                            <?php if ($driver['status'] === 'active'): ?>
                                                <button class="btn btn-secondary btn-sm" onclick="suspendDriver(<?php echo $driver['id']; ?>)">Suspend</button>
                                            <?php else: ?>
                                                <button class="btn btn-primary btn-sm" onclick="activateDriver(<?php echo $driver['id']; ?>)">Activate</button>
                                            <?php endif; ?>
                                            <button class="btn btn-danger btn-sm" onclick="deleteDriver(<?php echo $driver['id']; ?>)">Delete</button>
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
        .btn-danger{background:var(--danger);color:#fff;}
        .btn-danger:hover{background:#c0392b;}
        .btn-sm{padding:6px 10px;font-size:0.65rem;}
        .alert{padding:12px;border-radius:8px;margin:16px 0;}
        .alert-danger{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;}
        .table-responsive{overflow-x:auto;}
        .status{padding:4px 8px;border-radius:4px;font-size:0.7rem;font-weight:600;}
        .status.active{background:#d4edda;color:#155724;}
        .status.suspended{background:#fff3cd;color:#856404;}
        .status.pending{background:#cce7ff;color:#004085;}
        .status.warning{background:#fff3cd;color:#856404;}
        .status.danger{background:#f8d7da;color:#721c24;}
        .status.success{background:#d4edda;color:#155724;}
        .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100;cursor:pointer;}
        
        @media(max-width:992px){
            .hamburger{display:block;}
            .dashboard-main{margin-left:0;padding:12px;}
            .sidebar{position:fixed;left:0;top:0;height:100vh;width:100%;max-width:260px;transform:translateX(-100%);transition:transform 0.3s ease;z-index:1050;}
            .sidebar.active{transform:translateX(0);}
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

        // Function to view driver details
        function viewDriverDetails(driverId) {
            // Redirect to a detailed view page or show in a modal
            window.location.href = 'driver_details.php?id=' + driverId + '&source=trigo';
        }

        // Function to verify driver documents
        function verifyDriverDocuments(driverId) {
            // Redirect to the document verification page
            window.location.href = 'verify_driver_documents.php?id=' + driverId;
        }

        // Function to suspend a driver
        function suspendDriver(driverId) {
            if (confirm('Are you sure you want to suspend this driver account?')) {
                // Make API call to suspend the driver
                fetch('../../../src/api/chairman/manage_driver_accounts.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        driver_id: driverId,
                        action: 'suspend'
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
                    showBookingModal('Error suspending driver: ' + error.message, false);
                });
            }
        }

        // Function to activate a driver
        function activateDriver(driverId) {
            if (confirm('Are you sure you want to activate this driver account?')) {
                // Make API call to activate the driver
                fetch('../../../src/api/chairman/manage_driver_accounts.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        driver_id: driverId,
                        action: 'activate'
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
                    showBookingModal('Error activating driver: ' + error.message, false);
                });
            }
        }

        // Function to delete a driver
        function deleteDriver(driverId) {
            if (confirm('Are you sure you want to permanently delete this driver account? This action cannot be undone.')) {
                // Make API call to delete the driver
                fetch('../../../src/api/chairman/manage_driver_accounts.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        driver_id: driverId,
                        action: 'delete'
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
                    showBookingModal('Error deleting driver: ' + error.message, false);
                });
            }
        }
    </script>
</body>
</html>