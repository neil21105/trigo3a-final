<?php
// Chairman Driver Document Verification Page
include_once __DIR__ . '/../../../src/middleware/auth.php';
requireRole('chairman');

// Include database connection
include_once __DIR__ . '/../../../src/config/database.php';

// Get driver ID from URL parameter
$driver_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$driver_id) {
    header('Location: driver_accounts.php');
    exit();
}

try {
    $database = new Database();
    $pdo = $database->connect();
    
    // Fetch driver details with application information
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
            da.driver_license_front,
            da.driver_license_back,
            da.or_cr_number,
            da.or_cr_expiry,
            da.or_cr_document,
            da.vehicle_make,
            da.vehicle_model,
            da.vehicle_year,
            da.vehicle_color,
            da.plate_number,
            da.vehicle_photo_front,
            da.vehicle_photo_back,
            da.vehicle_photo_left,
            da.vehicle_photo_right,
            da.document_verified,
            da.verified_at
        FROM users u 
        LEFT JOIN driver_applications da ON u.id = da.user_id
        WHERE u.id = ? AND u.role = 'driver'
    ");
    $stmt->execute([$driver_id]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$driver) {
        header('Location: driver_accounts.php');
        exit();
    }
} catch (Exception $e) {
    $error = "Error fetching driver details: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Driver Documents - TriGO Chairman</title>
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
                <h1 class="banner-title">Verify Driver Documents</h1>
                <p class="banner-subtitle">Compare driver information with uploaded documents</p>
                <button class="btn btn-secondary" onclick="window.location.href='driver_accounts.php'" style="margin-top: 10px;">← Back to Driver Accounts</button>
            </section>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php else: ?>
                <div class="content-grid">
                    <section class="card">
                        <h2 class="card-title">Driver Information</h2>
                        <div class="details-grid">
                            <div class="detail-item">
                                <label>Full Name:</label>
                                <span id="driver-full-name"><?php echo htmlspecialchars($driver['full_name']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Email:</label>
                                <span id="driver-email"><?php echo htmlspecialchars($driver['email']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>TODA Number:</label>
                                <span id="driver-toda-number"><?php echo htmlspecialchars($driver['todanumber']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Account Status:</label>
                                <span class="status <?php echo $driver['status']; ?>">
                                    <?php echo ucfirst($driver['status']); ?>
                                </span>
                            </div>
                            <div class="detail-item">
                                <label>License Number:</label>
                                <span id="driver-license-number"><?php echo htmlspecialchars($driver['driver_license_number'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>License Expiry:</label>
                                <span id="driver-license-expiry"><?php echo htmlspecialchars($driver['driver_license_expiry'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Vehicle Make:</label>
                                <span id="vehicle-make"><?php echo htmlspecialchars($driver['vehicle_make'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Vehicle Model:</label>
                                <span id="vehicle-model"><?php echo htmlspecialchars($driver['vehicle_model'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Vehicle Year:</label>
                                <span id="vehicle-year"><?php echo htmlspecialchars($driver['vehicle_year'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Vehicle Color:</label>
                                <span id="vehicle-color"><?php echo htmlspecialchars($driver['vehicle_color'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Plate Number:</label>
                                <span id="plate-number"><?php echo htmlspecialchars($driver['plate_number'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>OR/CR Number:</label>
                                <span id="orcr-number"><?php echo htmlspecialchars($driver['or_cr_number'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>OR/CR Expiry:</label>
                                <span id="orcr-expiry"><?php echo htmlspecialchars($driver['or_cr_expiry'] ?? 'N/A'); ?></span>
                            </div>
                        </div>
                    </section>

                    <section class="card">
                        <h2 class="card-title">Document Verification</h2>
                        <div class="verification-instructions">
                            <p>Compare the driver information on the left with the documents below. Check that all information matches exactly.</p>
                            <?php 
                                $verification_status = $driver['document_verified'] ?? 'pending';
                                switch ($verification_status) {
                                    case 'verified':
                                        $verification_class = 'status success';
                                        $verification_text = 'This driver has been verified';
                                        break;
                                    case 'flagged':
                                        $verification_class = 'status danger';
                                        $verification_text = 'This driver has been flagged for review';
                                        break;
                                    case 'pending':
                                    default:
                                        $verification_class = 'status pending';
                                        $verification_text = 'This driver has not been verified yet';
                                        break;
                                }
                            ?>
                            <div class="current-status">
                                <strong>Current Status:</strong> 
                                <span class="<?php echo $verification_class; ?>">
                                    <?php echo $verification_text; ?>
                                    <?php if ($driver['verified_at']): ?>
                                        <br><small>on <?php echo date('M j, Y g:i A', strtotime($driver['verified_at'])); ?></small>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="verification-checklist">
                                <h3>Verification Checklist:</h3>
                                <ul>
                                    <li><input type="checkbox" id="verify-name"> Full name matches driver's license</li>
                                    <li><input type="checkbox" id="verify-license"> License number matches driver's license</li>
                                    <li><input type="checkbox" id="verify-license-expiry"> License expiry date matches</li>
                                    <li><input type="checkbox" id="verify-vehicle"> Vehicle details match OR/CR</li>
                                    <li><input type="checkbox" id="verify-orcr"> OR/CR number matches document</li>
                                    <li><input type="checkbox" id="verify-orcr-expiry"> OR/CR expiry date matches</li>
                                    <li><input type="checkbox" id="verify-plate"> Plate number matches vehicle and documents</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="document-section">
                            <h3>Driver's License</h3>
                            <?php if (!empty($driver['driver_license_front']) || !empty($driver['driver_license_back'])): ?>
                            <div class="document-images">
                                <?php if (!empty($driver['driver_license_front'])): ?>
                                    <div class="document-image">
                                        <p>Front</p>
                                        <img src="../../../<?php echo htmlspecialchars($driver['driver_license_front']); ?>" alt="License Front" style="max-width: 300px; max-height: 200px;">
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($driver['driver_license_back'])): ?>
                                    <div class="document-image">
                                        <p>Back</p>
                                        <img src="../../../<?php echo htmlspecialchars($driver['driver_license_back']); ?>" alt="License Back" style="max-width: 300px; max-height: 200px;">
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <p>No driver's license uploaded.</p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="document-section">
                            <h3>OR/CR Document</h3>
                            <?php if (!empty($driver['or_cr_document'])): ?>
                            <div class="document-images">
                                <div class="document-image">
                                    <img src="../../../<?php echo htmlspecialchars($driver['or_cr_document']); ?>" alt="OR/CR Document" style="max-width: 300px; max-height: 200px;">
                                </div>
                            </div>
                            <?php else: ?>
                            <p>No OR/CR document uploaded.</p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="document-section">
                            <h3>Vehicle Photos</h3>
                            <?php if (!empty($driver['vehicle_photo_front']) || !empty($driver['vehicle_photo_back']) || !empty($driver['vehicle_photo_left']) || !empty($driver['vehicle_photo_right'])): ?>
                            <div class="document-images">
                                <?php if (!empty($driver['vehicle_photo_front'])): ?>
                                    <div class="document-image">
                                        <p>Front</p>
                                        <img src="../../../<?php echo htmlspecialchars($driver['vehicle_photo_front']); ?>" alt="Vehicle Front" style="max-width: 300px; max-height: 200px;">
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($driver['vehicle_photo_back'])): ?>
                                    <div class="document-image">
                                        <p>Back</p>
                                        <img src="../../../<?php echo htmlspecialchars($driver['vehicle_photo_back']); ?>" alt="Vehicle Back" style="max-width: 300px; max-height: 200px;">
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($driver['vehicle_photo_left'])): ?>
                                    <div class="document-image">
                                        <p>Left Side</p>
                                        <img src="../../../<?php echo htmlspecialchars($driver['vehicle_photo_left']); ?>" alt="Vehicle Left" style="max-width: 300px; max-height: 200px;">
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($driver['vehicle_photo_right'])): ?>
                                    <div class="document-image">
                                        <p>Right Side</p>
                                        <img src="../../../<?php echo htmlspecialchars($driver['vehicle_photo_right']); ?>" alt="Vehicle Right" style="max-width: 300px; max-height: 200px;">
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <p>No vehicle photos uploaded.</p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="verification-actions">
                            <button class="btn btn-success" onclick="markAsVerified(<?php echo $driver['id']; ?>)">Mark as Verified</button>
                            <button class="btn btn-danger" onclick="flagForReview(<?php echo $driver['id']; ?>)">Flag for Review</button>
                        </div>
                    </section>
                </div>
            <?php endif; ?>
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
        .content-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;}
        .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;border:1px solid #edf7ef;margin-bottom:24px;}
        .card-title{margin:0 0 16px;color:#1f9e62;font-size:1rem;font-weight:800;}
        .details-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:16px;margin-bottom:20px;}
        .detail-item{display:flex;flex-direction:column;}
        .detail-item label{font-weight:600;color:var(--dark);margin-bottom:4px;font-size:0.8rem;}
        .detail-item span{padding:8px;background:#f8f9fa;border-radius:8px;font-size:0.9rem;}
        .document-section{margin-top:20px;}
        .document-section h3{margin:0 0 15px;color:var(--dark);}
        .document-images{display:flex;flex-wrap:wrap;gap:20px;}
        .document-image{flex:1;min-width:250px;}
        .document-image p{text-align:center;font-weight:600;margin:0 0 10px;color:var(--dark);}
        .document-image img{width:100%;height:auto;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1);}
        .status{padding:4px 8px;border-radius:4px;font-size:0.7rem;font-weight:600;}
        .status.active{background:#d4edda;color:#155724;}
        .status.suspended{background:#fff3cd;color:#856404;}
        .status.pending{background:#cce7ff;color:#004085;}
        .btn{padding:8px 12px;border:none;border-radius:8px;font-family:'Poppins',sans-serif;font-weight:600;cursor:pointer;transition:all .2s ease;font-size:0.7rem;display:inline-block;}
        .btn-success{background:var(--green);color:#fff;}
        .btn-success:hover{background:#27ae60;}
        .btn-danger{background:var(--danger);color:#fff;}
        .btn-danger:hover{background:#c0392b;}
        .btn-secondary{background:#7f8c8d;color:#fff;}
        .btn-secondary:hover{background:#95a5a6;}
        .alert{padding:12px;border-radius:8px;margin:16px 0;}
        .alert-danger{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;}
        .hamburger{position:fixed;top:12px;left:12px;background:#fff;color:#1f9e62;border:1px solid #dcefe1;padding:8px 10px;border-radius:8px;box-shadow:var(--shadow);font-weight:700;display:none;z-index:1100;cursor:pointer;}
        
        .verification-instructions{margin-bottom: 20px;}
        .current-status{margin: 15px 0; padding: 10px; background: #f8f9fa; border-radius: 8px; border-left: 4px solid #1f9e62;}
        .verification-checklist ul{list-style-type: none;padding-left: 0;}
        .verification-checklist li{margin-bottom: 10px;padding-left: 30px;position: relative;}
        .verification-checklist input{position: absolute;left: 0;top: 2px;}
        .verification-actions{margin-top: 20px;text-align: center;}
        .verification-actions .btn{margin: 0 10px;}
        
        @media(max-width:992px){
            .hamburger{display:block;}
            .dashboard-main{margin-left:0;padding:12px;}
            .sidebar{position:fixed;left:0;top:0;height:100vh;width:100%;max-width:260px;transform:translateX(-100%);transition:transform 0.3s ease;z-index:1050;}
            .sidebar.active{transform:translateX(0);}
            .content-grid{grid-template-columns:1fr;}
            .details-grid{grid-template-columns:1fr;}
        }
    </style>

    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click',()=>{
            document.querySelector('.sidebar')?.classList.toggle('collapsed');
        });
        
        // Function to mark driver as verified
        function markAsVerified(driverId) {
            if (confirm('Are you sure you want to mark this driver as verified?')) {
                // Call API to update verification status
                fetch('../../../src/api/chairman/update_document_verification.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        driver_id: driverId,
                        status: 'verified'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Driver marked as verified successfully!');
                        window.location.href = 'driver_accounts.php';
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error marking driver as verified: ' + error.message);
                });
            }
        }
        
        // Function to flag driver for review
        function flagForReview(driverId) {
            if (confirm('Are you sure you want to flag this driver for review?')) {
                // Call API to update verification status
                fetch('../../../src/api/chairman/update_document_verification.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        driver_id: driverId,
                        status: 'flagged'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Driver flagged for review successfully!');
                        window.location.href = 'driver_accounts.php';
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error flagging driver for review: ' + error.message);
                });
            }
        }
    </script>
</body>
</html>