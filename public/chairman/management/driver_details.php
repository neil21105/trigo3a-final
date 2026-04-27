<?php
// Chairman Driver Details Page
include_once __DIR__ . '/../../../src/middleware/auth.php';
requireRole('chairman');

// Include database connection
include_once __DIR__ . '/../../../src/config/database.php';

// Get driver ID and source from URL parameters
$driver_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$source = isset($_GET['source']) ? $_GET['source'] : ''; // 'trigo' or 'toda' or 'monitor'

if (!$driver_id) {
    header('Location: monitor_drivers.php');
    exit();
}

try {
    $database = new Database();
    $pdo = $database->connect();
    
    // Get the chairman's TODA number
    $chairman_stmt = $pdo->prepare("SELECT todanumber FROM users WHERE id = ?");
    $chairman_stmt->execute([$logged_in_user_id]);
    $chairman = $chairman_stmt->fetch(PDO::FETCH_ASSOC);
    $chairman_toda_number = $chairman['todanumber'];
    
    $driver = null;
    
    // If source is specified as 'trigo', fetch only as a TriGO driver
    if ($source === 'trigo') {
        $stmt = $pdo->prepare("
            SELECT 
                u.id,
                u.full_name,
                u.email,
                u.todanumber as toda_number,
                u.status,
                u.created_at,
                u.home_address,
                da.driver_license_number,
                da.driver_license_expiry,
                da.vehicle_make,
                da.vehicle_model,
                da.vehicle_year,
                da.plate_number,
                COALESCE(AVG(f.rating), 0) as average_rating,
                COUNT(f.id) as total_feedbacks
            FROM users u
            LEFT JOIN driver_applications da ON u.id = da.user_id
            LEFT JOIN feedback f ON u.id = f.driver_id
            WHERE u.id = ? AND u.role = 'driver' AND u.todanumber = ? 
            AND u.id NOT IN (SELECT DISTINCT user_id FROM drivers_record WHERE toda_number = ?)
            GROUP BY u.id, u.full_name, u.email, u.todanumber, u.status, u.created_at, u.home_address,
                     da.driver_license_number, da.driver_license_expiry, da.vehicle_make, da.vehicle_model, 
                     da.vehicle_year, da.plate_number
        ");
        
        $stmt->execute([$driver_id, $chairman_toda_number, $chairman_toda_number]);
        $driver = $stmt->fetch(PDO::FETCH_ASSOC);
    } 
    // If source is specified as 'toda', fetch only as a TODA driver
    elseif ($source === 'toda') {
        $stmt = $pdo->prepare("
            SELECT 
                dr.id,
                dr.full_name,
                dr.email,
                dr.toda_number,
                dr.status,
                dr.created_at,
                dr.home_address,
                dr.driver_license_number,
                dr.driver_license_expiry,
                dr.vehicle_make,
                dr.vehicle_model,
                dr.vehicle_year,
                dr.plate_number,
                COALESCE(AVG(f.rating), 0) as average_rating,
                COUNT(f.id) as total_feedbacks
            FROM drivers_record dr
            LEFT JOIN users u ON dr.email = u.email
            LEFT JOIN feedback f ON u.id = f.driver_id
            WHERE dr.id = ? AND dr.chairman_id = ? AND dr.toda_number = ?
            GROUP BY dr.id, dr.full_name, dr.email, dr.toda_number, dr.status, dr.created_at, dr.home_address,
                     dr.driver_license_number, dr.driver_license_expiry, dr.vehicle_make, dr.vehicle_model, 
                     dr.vehicle_year, dr.plate_number
        ");
        
        $stmt->execute([$driver_id, $logged_in_user_id, $chairman_toda_number]);
        $driver = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    // If no source specified or source is 'monitor', try both (backward compatibility)
    else {
        // First, try to fetch as a TODA driver (from drivers_record table)
        $stmt = $pdo->prepare("
            SELECT 
                dr.id,
                dr.full_name,
                dr.email,
                dr.toda_number,
                dr.status,
                dr.created_at,
                dr.home_address,
                dr.driver_license_number,
                dr.driver_license_expiry,
                dr.vehicle_make,
                dr.vehicle_model,
                dr.vehicle_year,
                dr.plate_number,
                COALESCE(AVG(f.rating), 0) as average_rating,
                COUNT(f.id) as total_feedbacks
            FROM drivers_record dr
            LEFT JOIN users u ON dr.email = u.email
            LEFT JOIN feedback f ON u.id = f.driver_id
            WHERE dr.id = ? AND dr.chairman_id = ? AND dr.toda_number = ?
            GROUP BY dr.id, dr.full_name, dr.email, dr.toda_number, dr.status, dr.created_at, dr.home_address,
                     dr.driver_license_number, dr.driver_license_expiry, dr.vehicle_make, dr.vehicle_model, 
                     dr.vehicle_year, dr.plate_number
        ");
        
        $stmt->execute([$driver_id, $logged_in_user_id, $chairman_toda_number]);
        $driver = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // If not found as TODA driver, try to fetch as a TriGO driver (from users table)
        if (!$driver) {
            $stmt = $pdo->prepare("
                SELECT 
                    u.id,
                    u.full_name,
                    u.email,
                    u.todanumber as toda_number,
                    u.status,
                    u.created_at,
                    u.home_address,
                    da.driver_license_number,
                    da.driver_license_expiry,
                    da.vehicle_make,
                    da.vehicle_model,
                    da.vehicle_year,
                    da.plate_number,
                    COALESCE(AVG(f.rating), 0) as average_rating,
                    COUNT(f.id) as total_feedbacks
                FROM users u
                LEFT JOIN driver_applications da ON u.id = da.user_id
                LEFT JOIN feedback f ON u.id = f.driver_id
                WHERE u.id = ? AND u.role = 'driver' AND u.todanumber = ? 
                AND u.id NOT IN (SELECT DISTINCT user_id FROM drivers_record WHERE toda_number = ?)
                GROUP BY u.id, u.full_name, u.email, u.todanumber, u.status, u.created_at, u.home_address,
                         da.driver_license_number, da.driver_license_expiry, da.vehicle_make, da.vehicle_model, 
                         da.vehicle_year, da.plate_number
            ");
            
            $stmt->execute([$driver_id, $chairman_toda_number, $chairman_toda_number]);
            $driver = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
    
    if (!$driver) {
        header('Location: monitor_drivers.php');
        exit();
    }
    
    // Fetch complaints for this driver (if they have a user account)
    $complaints = [];
    $complaints_stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.category,
            c.description,
            c.status,
            c.created_at,
            u.full_name as complainant_name
        FROM complaints c
        JOIN users u ON c.user_id = u.id
        WHERE c.user_id = (SELECT id FROM users WHERE email = ?)
        ORDER BY c.created_at DESC
    ");
    
    $complaints_stmt->execute([$driver['email']]);
    $complaints = $complaints_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch disciplinary actions (driver appeals)
    $appeals = [];
    $appeals_stmt = $pdo->prepare("
        SELECT 
            da.id,
            da.reason,
            da.status,
            da.created_at
        FROM driver_appeals da
        WHERE da.driver_id = (SELECT id FROM users WHERE email = ?)
        ORDER BY da.created_at DESC
    ");
    
    $appeals_stmt->execute([$driver['email']]);
    $appeals = $appeals_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = "Error fetching driver details: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Details - TriGO Chairman</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --green: #2ecc71;
            --teal: #1abc9c;
            --dark: #2c3e50;
            --muted: #7f8c8d;
            --bg: #eafaf1;
            --card: #ffffff;
            --shadow: 0 10px 20px rgba(0,0,0,0.08);
            --radius: 16px;
        }
        
        * {
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            min-height: 100vh;
            background: #f4fbf7;
            overflow-x: hidden;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid #edf2f7;
        }
        
        .card-title {
            margin: 0 0 25px 0;
            color: #2c3e50;
            font-size: 1.8em;
            font-weight: 700;
        }
        
        .action-buttons {
            margin-bottom: 25px;
        }
        
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            font-size: 0.9em;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn i {
            margin-right: 8px;
        }
        
        .btn-secondary {
            background: #7f8c8d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #95a5a6;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .driver-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #ddd;
            margin: 0 auto 20px;
            display: block;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .detail-section {
            margin: 25px 0;
            padding: 25px;
            border: 1px solid #eee;
            border-radius: 12px;
            background-color: #ffffff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .detail-section h3 {
            margin-top: 0;
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 12px;
            font-size: 1.4em;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .detail-item {
            margin-bottom: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .detail-label {
            font-weight: 600;
            color: #34495e;
            display: block;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 1.1em;
            color: #2c3e50;
        }
        
        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
        }
        
        .status-active {
            background-color: #2ecc71;
            color: white;
        }
        
        .status-pending {
            background-color: #f39c12;
            color: white;
        }
        
        .status-suspended {
            background-color: #e74c3c;
            color: white;
        }
        
        .document-img {
            max-width: 200px;
            max-height: 150px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin: 10px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .documents-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 15px;
        }
        
        .document-item {
            text-align: center;
            flex: 1;
            min-width: 150px;
        }
        
        .complaint-item, .appeal-item {
            padding: 20px;
            border: 1px solid #eee;
            border-radius: 10px;
            margin-bottom: 20px;
            background-color: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .complaint-header, .appeal-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .complaint-category, .appeal-status {
            font-weight: 600;
            font-size: 1.1em;
        }
        
        .text-danger {
            color: #e74c3c;
        }
        
        .text-warning {
            color: #f39c12;
        }
        
        .text-success {
            color: #2ecc71;
        }
        
        .text-muted {
            color: #7f8c8d;
        }
    </style>
    <script>
        function goBack() {
            // Check URL parameters first to determine source
            const urlParams = new URLSearchParams(window.location.search);
            const source = urlParams.get('source');
            
            // Also check referrer as backup
            const referrer = document.referrer;
            
            // Debug information
            console.log('Source parameter:', source);
            console.log('Referrer:', referrer);
            
            // Prioritize source parameter over referrer
            if (source === 'trigo') {
                // For TriGO drivers, check if coming from driver_accounts or trigo_drivers
                if (referrer.includes('driver_accounts.php')) {
                    console.log('Navigating to driver_accounts.php');
                    window.location.href = 'driver_accounts.php';
                } else {
                    console.log('Navigating to trigo_drivers.php');
                    window.location.href = 'trigo_drivers.php';
                }
            } else if (source === 'toda') {
                // For TODA drivers, go back to monitor drivers
                console.log('Navigating to monitor_drivers.php');
                window.location.href = 'monitor_drivers.php';
            } else {
                // Check referrer as fallback
                if (referrer.includes('driver_accounts.php')) {
                    console.log('Navigating to driver_accounts.php (from referrer)');
                    window.location.href = 'driver_accounts.php';
                } else if (referrer.includes('trigo_drivers.php')) {
                    console.log('Navigating to trigo_drivers.php (from referrer)');
                    window.location.href = 'trigo_drivers.php';
                } else if (referrer.includes('monitor_drivers.php')) {
                    console.log('Navigating to monitor_drivers.php (from referrer)');
                    window.location.href = 'monitor_drivers.php';
                } else {
                    // Default fallback
                    console.log('Navigating to monitor_drivers.php (default)');
                    window.location.href = 'monitor_drivers.php';
                }
            }
        }
    </script>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="action-buttons">
                <button class="btn btn-secondary" onclick="goBack()">
                    <i class="fas fa-arrow-left"></i> Back
                </button>
            </div>
            
            <h2 class="card-title"><i class="fas fa-user-circle"></i> Driver Details</h2>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php else: ?>
                <!-- Driver Photo and Basic Info -->
                <div style="text-align: center; margin-bottom: 30px;">
                    <?php if (!empty($driver['profile_picture'])): ?>
                        <img src="../../<?php echo htmlspecialchars($driver['profile_picture']); ?>" alt="Driver Photo" class="driver-photo">
                    <?php else: ?>
                        <div class="driver-photo" style="background-color: #ddd; display: flex; align-items: center; justify-content: center;">
                            <span style="font-size: 50px; color: #7f8c8d;">👤</span>
                        </div>
                    <?php endif; ?>
                    <h3><?php echo htmlspecialchars($driver['full_name']); ?></h3>
                    <p><?php echo htmlspecialchars($driver['email']); ?></p>
                    <span class="status-badge status-<?php echo $driver['status']; ?>">
                        <?php echo ucfirst($driver['status']); ?>
                    </span>
                </div>
                
                <!-- Personal Details -->
                <div class="detail-section">
                    <h3><i class="fas fa-user"></i> Personal Details</h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-label">Full Name:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($driver['full_name']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Email:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($driver['email']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Home Address:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($driver['home_address'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Registration Date:</span>
                            <span class="detail-value"><?php echo date('F j, Y', strtotime($driver['created_at'])); ?></span>
                        </div>
                        <!-- Emergency Contact would be added here if available in the database -->
                    </div>
                </div>
                
                <!-- Identification -->
                <div class="detail-section">
                    <h3><i class="fas fa-id-card"></i> Identification</h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-label">Driver's License Number:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($driver['driver_license_number'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">License Expiry Date:</span>
                            <span class="detail-value">
                                <?php echo !empty($driver['driver_license_expiry']) ? date('F j, Y', strtotime($driver['driver_license_expiry'])) : 'N/A'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if (!empty($driver['driver_license_front']) || !empty($driver['driver_license_back'])): ?>
                    <div style="margin-top: 20px;">
                        <h4>Valid ID Documents</h4>
                        <div class="documents-container">
                            <?php if (!empty($driver['driver_license_front'])): ?>
                                <div class="document-item">
                                    <p>Front:</p>
                                    <img src="../../<?php echo htmlspecialchars($driver['driver_license_front']); ?>" alt="License Front" class="document-img">
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($driver['driver_license_back'])): ?>
                                <div class="document-item">
                                    <p>Back:</p>
                                    <img src="../../<?php echo htmlspecialchars($driver['driver_license_back']); ?>" alt="License Back" class="document-img">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- TODA Membership -->
                <div class="detail-section">
                    <h3><i class="fas fa-users"></i> TODA Membership</h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-label">Membership ID Number:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($driver['toda_number'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Date Joined:</span>
                            <span class="detail-value"><?php echo date('F j, Y', strtotime($driver['created_at'])); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Status:</span>
                            <span class="detail-value">
                                <span class="status-badge status-<?php echo $driver['status']; ?>">
                                    <?php echo ucfirst($driver['status']); ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Vehicle Information -->
                <div class="detail-section">
                    <h3><i class="fas fa-car"></i> Vehicle Information</h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-label">Make:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($driver['vehicle_make'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Model:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($driver['vehicle_model'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Year:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($driver['vehicle_year'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Color:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($driver['vehicle_color'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Plate Number:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($driver['plate_number'] ?? 'N/A'); ?></span>
                        </div>
                    </div>
                    
                    <?php if (!empty($driver['vehicle_photo_front']) || !empty($driver['vehicle_photo_back']) || 
                              !empty($driver['vehicle_photo_left']) || !empty($driver['vehicle_photo_right'])): ?>
                    <div style="margin-top: 20px;">
                        <h4>Vehicle Photos</h4>
                        <div class="documents-container">
                            <?php if (!empty($driver['vehicle_photo_front'])): ?>
                                <div class="document-item">
                                    <p>Front:</p>
                                    <img src="../../<?php echo htmlspecialchars($driver['vehicle_photo_front']); ?>" alt="Vehicle Front" class="document-img">
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($driver['vehicle_photo_back'])): ?>
                                <div class="document-item">
                                    <p>Back:</p>
                                    <img src="../../<?php echo htmlspecialchars($driver['vehicle_photo_back']); ?>" alt="Vehicle Back" class="document-img">
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($driver['vehicle_photo_left'])): ?>
                                <div class="document-item">
                                    <p>Left Side:</p>
                                    <img src="../../<?php echo htmlspecialchars($driver['vehicle_photo_left']); ?>" alt="Vehicle Left" class="document-img">
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($driver['vehicle_photo_right'])): ?>
                                <div class="document-item">
                                    <p>Right Side:</p>
                                    <img src="../../<?php echo htmlspecialchars($driver['vehicle_photo_right']); ?>" alt="Vehicle Right" class="document-img">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Driver Performance -->
                <div class="detail-section">
                    <h3><i class="fas fa-star"></i> Driver Performance</h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-label">Average Rating:</span>
                            <span class="detail-value">
                                <?php if ($driver['total_feedbacks'] > 0): ?>
                                    <?php echo number_format($driver['average_rating'], 1); ?>/5.0 
                                    (<?php echo $driver['total_feedbacks']; ?> feedbacks)
                                <?php else: ?>
                                    No ratings yet
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Conduct & Records -->
                <div class="detail-section">
                    <h3><i class="fas fa-gavel"></i> Conduct & Records</h3>
                    
                    <!-- Complaints -->
                    <div style="margin-bottom: 30px;">
                        <h4><i class="fas fa-exclamation-circle"></i> Complaints</h4>
                        <?php if (empty($complaints)): ?>
                            <p>No complaints recorded for this driver.</p>
                        <?php else: ?>
                            <?php foreach ($complaints as $complaint): ?>
                                <div class="complaint-item">
                                    <div class="complaint-header">
                                        <span class="complaint-category"><?php echo ucfirst(str_replace('_', ' ', $complaint['category'])); ?></span>
                                        <span class="status-badge 
                                            <?php 
                                            switch ($complaint['status']) {
                                                case 'resolved': echo 'status-active'; break;
                                                case 'dismissed': echo 'status-suspended'; break;
                                                default: echo 'status-pending';
                                            }
                                            ?>">
                                            <?php echo ucfirst($complaint['status']); ?>
                                        </span>
                                    </div>
                                    <p><?php echo htmlspecialchars($complaint['description']); ?></p>
                                    <div style="font-size: 0.9em; color: #7f8c8d;">
                                        Reported by: <?php echo htmlspecialchars($complaint['complainant_name']); ?> on 
                                        <?php echo date('F j, Y g:i A', strtotime($complaint['created_at'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Disciplinary Actions -->
                    <div>
                        <h4><i class="fas fa-balance-scale"></i> Disciplinary Actions</h4>
                        <?php if (empty($appeals)): ?>
                            <p>No disciplinary actions recorded for this driver.</p>
                        <?php else: ?>
                            <?php foreach ($appeals as $appeal): ?>
                                <div class="appeal-item">
                                    <div class="appeal-header">
                                        <span>Appeal #<?php echo $appeal['id']; ?></span>
                                        <span class="status-badge 
                                            <?php 
                                            switch ($appeal['status']) {
                                                case 'approved': echo 'status-active'; break;
                                                case 'rejected': echo 'status-suspended'; break;
                                                default: echo 'status-pending';
                                            }
                                            ?>">
                                            <?php echo ucfirst($appeal['status']); ?>
                                        </span>
                                    </div>
                                    <p><?php echo htmlspecialchars($appeal['reason']); ?></p>
                                    <div style="font-size: 0.9em; color: #7f8c8d;">
                                        Submitted on <?php echo date('F j, Y g:i A', strtotime($appeal['created_at'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>