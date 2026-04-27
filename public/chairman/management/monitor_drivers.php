<?php
// Chairman Driver Monitoring Page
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
    
    // Initialize search and filter variables
    $search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
    $status_filter = isset($_GET['status']) ? $_GET['status'] : '';
    $sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
    $sort_order = isset($_GET['order']) ? $_GET['order'] : 'DESC';
    
    // Build the query with search and filter conditions - only show drivers added by this chairman
    $query = "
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
        WHERE dr.chairman_id = ? AND dr.toda_number = ? ";
    
    $params = [$logged_in_user_id, $chairman_toda_number];
    
    // Add search condition
    if (!empty($search_term)) {
        $query .= "AND (dr.full_name LIKE ? OR dr.email LIKE ? OR dr.driver_license_number LIKE ? OR dr.plate_number LIKE ?) ";
        $search_param = "%$search_term%";
        $params[] = $search_param; // full_name
        $params[] = $search_param; // email
        $params[] = $search_param; // driver_license_number
        $params[] = $search_param; // plate_number
    }
    
    // Add status filter
    if (!empty($status_filter)) {
        $query .= "AND dr.status = ? ";
        $params[] = $status_filter;
    }
    
    $query .= "
        GROUP BY dr.id, dr.full_name, dr.email, dr.toda_number, dr.status, dr.created_at, dr.home_address,
                 dr.driver_license_number, dr.driver_license_expiry, dr.vehicle_make, dr.vehicle_model, 
                 dr.vehicle_year, dr.plate_number
        ORDER BY " . ($sort_by === 'name' ? 'dr.full_name' : ($sort_by === 'email' ? 'dr.email' : 'dr.created_at')) . " " . ($sort_order === 'ASC' ? 'ASC' : 'DESC');
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get driver statistics for drivers added by this chairman
    $stats_query = "
        SELECT 
            COUNT(CASE WHEN status = 'active' THEN 1 END) as active_count,
            COUNT(CASE WHEN status = 'suspended' THEN 1 END) as suspended_count,
            COUNT(CASE WHEN status = 'retired' THEN 1 END) as retired_count,
            COUNT(*) as total_count
        FROM drivers_record 
        WHERE chairman_id = ? AND toda_number = ?";
    
    $stats_stmt = $pdo->prepare($stats_query);
    $stats_stmt->execute([$logged_in_user_id, $chairman_toda_number]);
    $driver_stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = "Error fetching drivers: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor Drivers - TriGO Chairman</title>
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
        
        .dashboard-body {
            margin: 0;
            padding: 0;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            width: 260px;
            background: linear-gradient(180deg, var(--teal), var(--green));
            padding: 24px 16px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            gap: 16px;
            z-index: 1050;
        }
        
        .sidebar-header .logo-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #fff;
            flex-direction: column;
            text-align: center;
        }
        
        .logo-img {
            height: 32px;
            filter: brightness(0) invert(1);
        }
        
        .logo-text {
            font-size: 18px;
            font-weight: 700;
            color: #fff;
        }
        
        .logo-go {
            color: #0e8f6f;
        }
        
        .profile-card {
            background: rgba(255,255,255,0.15);
            border-radius: 12px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            color: #fff;
            text-align: center;
            cursor: pointer;
        }
        
        .avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: rgba(255,255,255,0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            overflow: hidden;
        }
        
        .profile-email {
            font-size: 11px;
            word-break: break-all;
            opacity: 0.95;
            line-height: 1.3;
        }
        
        .sidebar-menu {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin: 0;
            padding: 0;
        }
        
        .menu-link {
            display: block;
            padding: 9px 12px;
            border-radius: 999px;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            opacity: 0.9;
            background: transparent;
            border: 1px solid rgba(255,255,255,0.25);
            font-size: 0.75rem;
            text-align: center;
            transition: all .2s ease;
        }
        
        .menu-link:hover {
            opacity: 1;
            background: rgba(255,255,255,0.12);
        }
        
        .menu-link.active {
            background: #ffffff;
            color: #0e8f6f;
            border-color: transparent;
            box-shadow: var(--shadow);
        }
        
        .submenu {
            list-style: none;
            padding: 0;
            margin: 8px 0 0 0;
            display: none;
        }
        
        .has-submenu:hover .submenu {
            display: block;
        }
        
        .submenu-link {
            display: block;
            padding: 8px 12px;
            margin: 4px 8px;
            border-radius: 20px;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.7rem;
            background: rgba(0,0,0,0.1);
            border: none;
            text-align: left;
        }
        
        .submenu-link:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .submenu-link.active {
            background: rgba(255,255,255,0.3);
            color: #fff;
        }
        
        .dashboard-main {
            margin-left: 260px;
            padding: 24px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .welcome-banner {
            background: linear-gradient(135deg, var(--teal), var(--green));
            border-radius: var(--radius);
            padding: 24px;
            color: white;
            margin-bottom: 24px;
            box-shadow: var(--shadow);
        }
        
        .banner-title {
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 8px 0;
        }
        
        .banner-subtitle {
            font-size: 14px;
            opacity: 0.9;
            margin: 0;
        }
        
        .card {
            background: var(--card);
            border-radius: var(--radius);
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: var(--shadow);
        }
        
        .card-title {
            font-size: 20px;
            font-weight: 600;
            margin: 0 0 20px 0;
            color: var(--dark);
        }
        
        .search-filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            width: 100%;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
            font-size: 14px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(46, 204, 113, 0.1);
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        
        .btn-primary {
            background: var(--green);
            color: white;
        }
        
        .btn-primary:hover {
            background: #27ae60;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: #2ecc71;
            color: white;
        }
        
        .btn-success:hover {
            background: #27ae60;
        }
        
        .btn-warning {
            background: #f39c12;
            color: white;
        }
        
        .btn-warning:hover {
            background: #d35400;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .action-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .stats-section {
            margin-bottom: 24px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }
        
        .stat-card {
            background: var(--card);
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
            box-shadow: var(--shadow);
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--green);
            margin-bottom: 8px;
        }
        
        .stat-label {
            font-size: 14px;
            color: var(--muted);
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        
        .data-table th {
            background: #f8f9fa;
            padding: 16px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #e9ecef;
        }
        
        .data-table td {
            padding: 16px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .data-table tr:hover {
            background: #f8f9fa;
        }
        
        .driver-photo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-align: center;
            display: inline-block;
        }
        
        .status.pending {
            background-color: #f39c12;
            color: white;
        }
        
        .status.active {
            background-color: #2ecc71;
            color: white;
        }
        
        .status.suspended {
            background-color: #e74c3c;
            color: white;
        }
        
        .status.retired {
            background-color: #34495e;
            color: white;
        }
        
        .text-muted {
            color: #7f8c8d;
            font-size: 0.9em;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 25px;
            border: none;
            border-radius: 12px;
            width: 80%;
            max-width: 800px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            max-height: 85vh;
            overflow-y: auto;
            position: relative;
            left: 130px; /* Center within main content area (260px sidebar width / 2) */
            transform: translateX(0);
        }

        #driverDetailsModal .modal-content {
            width: 80%;
            max-width: 800px;
            left: 130px; /* Center within main content area (260px sidebar width / 2) */
            transform: translateX(0);
        }

        @media(max-width: 992px) {
            .modal-content {
                left: 5%;
                width: 90%;
                margin: 15% auto;
            }
            
            #driverDetailsModal .modal-content {
                left: 5%;
                width: 90%;
                margin: 15% auto;
            }
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            line-height: 1;
        }
        
        .close:hover,
        .close:focus {
            color: #000;
            text-decoration: none;
        }
        
        .hamburger {
            position: fixed;
            top: 12px;
            left: 12px;
            background: #fff;
            color: #1f9e62;
            border: 1px solid #dcefe1;
            padding: 8px 10px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            font-weight: 700;
            display: none;
            z-index: 1100;
            cursor: pointer;
        }
        
        @media(max-width: 992px) {
            .hamburger {
                display: block;
            }
            
            .dashboard-main {
                margin-left: 0;
                padding: 12px;
            }
            
            .sidebar {
                position: fixed;
                left: 0;
                top: 0;
                height: 100vh;
                width: 100%;
                max-width: 260px;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                z-index: 1050;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
        }
        
        /* Custom Alert Styles */
        .custom-alert {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: none;
        }
        
        .alert-overlay {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .alert-container {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            max-width: 400px;
            width: 90%;
            animation: modalFadeIn 0.3s ease-out;
        }
        
        @keyframes modalFadeIn {
            from {opacity: 0; transform: translateY(-50px);}
            to {opacity: 1; transform: translateY(0);}
        }
        
        .alert-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .alert-header h3 {
            margin: 0;
            color: #2c3e50;
            font-size: 1.2rem;
        }
        
        .alert-close {
            color: #aaa;
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .alert-close:hover {
            color: #2c3e50;
        }
        
        .alert-body {
            padding: 20px;
        }
        
        .alert-body p {
            margin: 0;
            color: #34495e;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        
        .alert-footer {
            padding: 15px 20px;
            border-top: 1px solid #eee;
            text-align: right;
        }
        
        .alert-success {
            color: #2ecc71;
        }
        
        .alert-error {
            color: #e74c3c;
        }
        
        /* Edit Driver Modal */
        #editDriverModal .modal-content {
            width: 80%;
            max-width: 800px;
            left: 130px;
            transform: translateX(0);
        }
        
        @media(max-width: 992px) {
            #editDriverModal .modal-content {
                left: 5%;
                width: 90%;
                margin: 15% auto;
            }
        }
    </style>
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
                    <li><a href="monitor_drivers.php" class="submenu-link active">Monitor Drivers</a></li>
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
                <h1 class="banner-title">Monitor Drivers</h1>
                <p class="banner-subtitle">View and manage drivers manually added to your TODA</p>
            </section>

            <!-- Driver Statistics -->
            <section class="stats-section">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $driver_stats['total_count'] ?? 0; ?></div>
                        <div class="stat-label">Total Drivers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $driver_stats['active_count'] ?? 0; ?></div>
                        <div class="stat-label">Active Drivers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $driver_stats['suspended_count'] ?? 0; ?></div>
                        <div class="stat-label">Suspended</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $driver_stats['retired_count'] ?? 0; ?></div>
                        <div class="stat-label">Retired</div>
                    </div>
                </div>
            </section>

            <!-- Search and Filter Section -->
            <section class="card">
                <h2 class="card-title">Search & Filter Drivers</h2>
                <form method="GET" class="search-filter-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="search">Search:</label>
                            <input type="text" id="search" name="search" placeholder="Name, Email, License, Plate..." value="<?php echo htmlspecialchars($search_term); ?>">
                        </div>
                        <div class="form-group">
                            <label for="status">Status:</label>
                            <select id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="suspended" <?php echo $status_filter === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                <option value="retired" <?php echo $status_filter === 'retired' ? 'selected' : ''; ?>>Retired</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="sort">Sort By:</label>
                            <select id="sort" name="sort">
                                <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Registration Date</option>
                                <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>Name</option>
                                <option value="email" <?php echo $sort_by === 'email' ? 'selected' : ''; ?>>Email</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="order">Order:</label>
                            <select id="order" name="order">
                                <option value="DESC" <?php echo $sort_order === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                                <option value="ASC" <?php echo $sort_order === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                            <button type="button" class="btn btn-secondary" onclick="window.location.href='monitor_drivers.php'"><i class="fas fa-undo"></i> Clear</button>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Action Buttons -->
            <section class="card">
                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="showAddDriverModal()">
                        <i class="fas fa-plus"></i> Add Driver to TODA
                    </button>
                </div>
            </section>

            <!-- Drivers Table -->
            <section class="card">
                <h2 class="card-title">Drivers Record</h2>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php elseif (empty($drivers)): ?>
                    <p>No drivers found. <?php echo !empty($search_term) || !empty($status_filter) ? 'Try adjusting your search or filter criteria.' : 'Add drivers to your TODA to get started.'; ?></p>
                <?php else: ?>
                    <div class="table-responsive" style="overflow-x: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Driver Photo</th>
                                    <th>Full Name</th>
                                    <th>Contact Info</th>
                                    <th>License Info</th>
                                    <th>Vehicle Info</th>
                                    <th>Membership</th>
                                    <th>Rating</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($drivers as $driver): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($driver['profile_picture'])): ?>
                                                <img src="../../<?php echo htmlspecialchars($driver['profile_picture']); ?>" alt="Driver Photo" class="driver-photo">
                                            <?php else: ?>
                                                <div class="driver-photo" style="background-color: #ddd; display: flex; align-items: center; justify-content: center;">
                                                    <span style="font-size: 20px; color: #7f8c8d;">👤</span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div><strong><?php echo htmlspecialchars($driver['full_name']); ?></strong></div>
                                            <div class="text-muted"><?php echo htmlspecialchars($driver['email']); ?></div>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($driver['home_address'] ?? 'N/A'); ?></div>
                                            <div class="text-muted">TODA #: <?php echo htmlspecialchars($driver['toda_number'] ?? 'N/A'); ?></div>
                                        </td>
                                        <td>
                                            <div><strong><?php echo htmlspecialchars($driver['driver_license_number'] ?? 'N/A'); ?></strong></div>
                                            <div class="text-muted">Expires: <?php echo !empty($driver['driver_license_expiry']) ? date('M j, Y', strtotime($driver['driver_license_expiry'])) : 'N/A'; ?></div>
                                        </td>
                                        <td>
                                            <?php 
                                            if ($driver['vehicle_make'] || $driver['vehicle_model'] || $driver['vehicle_year']) {
                                                echo htmlspecialchars(($driver['vehicle_make'] ?? '') . ' ' . ($driver['vehicle_model'] ?? '') . ' ' . ($driver['vehicle_year'] ?? ''));
                                            } else {
                                                echo 'N/A';
                                            }
                                            ?>
                                            <div class="text-muted">Plate: <?php echo htmlspecialchars($driver['plate_number'] ?? 'N/A'); ?></div>
                                        </td>
                                        <td>
                                            <div>Joined: <?php echo date('M j, Y', strtotime($driver['created_at'])); ?></div>
                                            <div class="text-muted">ID: <?php echo $driver['id']; ?></div>
                                        </td>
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
                                                    <?php echo number_format($driver['average_rating'], 1); ?>/5
                                                </span>
                                            <?php else: ?>
                                                <span class="status pending">
                                                    No ratings
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status <?php echo $driver['status']; ?>">
                                                <?php echo ucfirst($driver['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-secondary" onclick="viewDriverDetails(<?php echo $driver['id']; ?>)">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            <button class="btn btn-sm btn-warning" onclick="editDriver(<?php echo $driver['id']; ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteDriver(<?php echo $driver['id']; ?>)">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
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

    <!-- Add Driver Modal -->
    <div id="addDriverModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddDriverModal()">&times;</span>
            <h2><i class="fas fa-user-plus"></i> Add New Driver to TODA</h2>
            <form id="addDriverForm" style="margin-top: 20px;">
                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="home_address">Home Address *</label>
                        <textarea id="home_address" name="home_address" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; min-height: 80px;"></textarea>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="driver_license_number">Driver's License Number</label>
                        <input type="text" id="driver_license_number" name="driver_license_number" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                    <div class="form-group">
                        <label for="driver_license_expiry">License Expiry Date</label>
                        <input type="date" id="driver_license_expiry" name="driver_license_expiry" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="vehicle_make">Vehicle Make</label>
                        <input type="text" id="vehicle_make" name="vehicle_make" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                    <div class="form-group">
                        <label for="vehicle_model">Vehicle Model</label>
                        <input type="text" id="vehicle_model" name="vehicle_model" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="vehicle_year">Vehicle Year</label>
                        <input type="number" id="vehicle_year" name="vehicle_year" min="1900" max="2030" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                    <div class="form-group">
                        <label for="plate_number">Plate Number</label>
                        <input type="text" id="plate_number" name="plate_number" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                </div>
                <div class="form-row" style="margin-top: 20px;">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Driver</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Driver Details Modal -->
    <div id="driverDetailsModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeDriverDetailsModal()">&times;</span>
            <div id="driverDetailsContent">
                <!-- Driver details will be loaded here -->
            </div>
        </div>
    </div>
    
    <!-- Edit Driver Modal -->
    <div id="editDriverModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditDriverModal()">&times;</span>
            <h2><i class="fas fa-user-edit"></i> Edit Driver Information</h2>
            <form id="editDriverForm" style="margin-top: 20px;">
                <input type="hidden" id="edit_driver_id" name="driver_id">
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_full_name">Full Name *</label>
                        <input type="text" id="edit_full_name" name="full_name" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                    <div class="form-group">
                        <label for="edit_email">Email *</label>
                        <input type="email" id="edit_email" name="email" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_home_address">Home Address *</label>
                        <textarea id="edit_home_address" name="home_address" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; min-height: 80px;"></textarea>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_driver_license_number">Driver's License Number</label>
                        <input type="text" id="edit_driver_license_number" name="driver_license_number" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                    <div class="form-group">
                        <label for="edit_driver_license_expiry">License Expiry Date</label>
                        <input type="date" id="edit_driver_license_expiry" name="driver_license_expiry" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_vehicle_make">Vehicle Make</label>
                        <input type="text" id="edit_vehicle_make" name="vehicle_make" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                    <div class="form-group">
                        <label for="edit_vehicle_model">Vehicle Model</label>
                        <input type="text" id="edit_vehicle_model" name="vehicle_model" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_vehicle_year">Vehicle Year</label>
                        <input type="number" id="edit_vehicle_year" name="vehicle_year" min="1900" max="2030" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                    <div class="form-group">
                        <label for="edit_plate_number">Plate Number</label>
                        <input type="text" id="edit_plate_number" name="plate_number" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_status">Status</label>
                        <select id="edit_status" name="status" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                            <option value="pending">Pending</option>
                            <option value="active">Active</option>
                            <option value="suspended">Suspended</option>
                            <option value="retired">Retired</option>
                        </select>
                    </div>
                </div>
                <div class="form-row" style="margin-top: 20px;">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                        <button type="button" class="btn btn-secondary" onclick="closeEditDriverModal()"><i class="fas fa-times"></i> Cancel</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Custom Alert Modal -->
    <div id="customAlert" class="custom-alert">
        <div class="alert-overlay">
            <div class="alert-container">
                <div class="alert-header">
                    <h3 id="alertTitle">Alert</h3>
                    <span class="alert-close" onclick="closeCustomAlert()">&times;</span>
                </div>
                <div class="alert-body">
                    <p id="alertMessage"></p>
                </div>
                <div class="alert-footer">
                    <button id="alertOkBtn" class="btn btn-primary">OK</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Modal functions
        function showAddDriverModal() {
            document.getElementById('addDriverModal').style.display = 'block';
        }

        function closeAddDriverModal() {
            document.getElementById('addDriverModal').style.display = 'none';
        }

        function closeDriverDetailsModal() {
            document.getElementById('driverDetailsModal').style.display = 'none';
        }
        
        function closeEditDriverModal() {
            document.getElementById('editDriverModal').style.display = 'none';
        }
        
        // Custom Alert functions
        function showCustomAlert(message, isSuccess = false) {
            const alert = document.getElementById('customAlert');
            const alertMessage = document.getElementById('alertMessage');
            const alertTitle = document.getElementById('alertTitle');
            
            alertMessage.textContent = message;
            alertTitle.textContent = isSuccess ? 'Success!' : 'Alert';
            alertTitle.className = isSuccess ? 'alert-header alert-success' : 'alert-header alert-error';
            
            alert.style.display = 'block';
        }
        
        function closeCustomAlert() {
            document.getElementById('customAlert').style.display = 'none';
        }
        
        // Event listener for alert OK button
        document.getElementById('alertOkBtn').addEventListener('click', closeCustomAlert);
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const addDriverModal = document.getElementById('addDriverModal');
            const driverDetailsModal = document.getElementById('driverDetailsModal');
            const editDriverModal = document.getElementById('editDriverModal');
            const customAlert = document.getElementById('customAlert');

            if (event.target == addDriverModal) {
                addDriverModal.style.display = 'none';
            }
            if (event.target == driverDetailsModal) {
                driverDetailsModal.style.display = 'none';
            }
            if (event.target == editDriverModal) {
                editDriverModal.style.display = 'none';
            }
            if (event.target == customAlert) {
                customAlert.style.display = 'none';
            }
        }

        // Add driver form submission
        document.getElementById('addDriverForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Get form data
            const formData = {
                full_name: document.getElementById('full_name').value,
                email: document.getElementById('email').value,
                home_address: document.getElementById('home_address').value,
                driver_license_number: document.getElementById('driver_license_number').value,
                driver_license_expiry: document.getElementById('driver_license_expiry').value,
                vehicle_make: document.getElementById('vehicle_make').value,
                vehicle_model: document.getElementById('vehicle_model').value,
                vehicle_year: document.getElementById('vehicle_year').value,
                plate_number: document.getElementById('plate_number').value
            };
            
            fetch('../../../src/api/chairman/add_driver_by_chairman.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.message && data.message.includes('Driver added successfully')) {
                    showCustomAlert('Driver added successfully!', true);
                    document.getElementById('addDriverForm').reset();
                    closeAddDriverModal();
                    location.reload();
                } else {
                    showCustomAlert('Error: ' + (data.message || 'Unknown error occurred'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('An error occurred while adding the driver.');
            });
        });
        
        // Edit driver form submission
        document.getElementById('editDriverForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Get form data
            const formData = {
                driver_id: document.getElementById('edit_driver_id').value,
                full_name: document.getElementById('edit_full_name').value,
                email: document.getElementById('edit_email').value,
                home_address: document.getElementById('edit_home_address').value,
                driver_license_number: document.getElementById('edit_driver_license_number').value,
                driver_license_expiry: document.getElementById('edit_driver_license_expiry').value,
                vehicle_make: document.getElementById('edit_vehicle_make').value,
                vehicle_model: document.getElementById('edit_vehicle_model').value,
                vehicle_year: document.getElementById('edit_vehicle_year').value,
                plate_number: document.getElementById('edit_plate_number').value,
                status: document.getElementById('edit_status').value
            };
            
            fetch('../../../src/api/chairman/edit_driver.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomAlert('Driver updated successfully!', true);
                    closeEditDriverModal();
                    location.reload();
                } else {
                    showCustomAlert('Error: ' + (data.message || 'Unknown error occurred'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('An error occurred while updating the driver.');
            });
        });

        // View driver details
        function viewDriverDetails(driverId) {
            fetch(`driver_details.php?id=${driverId}&source=toda`)
            .then(response => response.text())
            .then(html => {
                document.getElementById('driverDetailsContent').innerHTML = html;
                document.getElementById('driverDetailsModal').style.display = 'block';
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('Error loading driver details.');
            });
        }
        
        // Edit driver
        function editDriver(driverId) {
            fetch(`../../../src/api/chairman/get_driver.php?id=${driverId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Populate form with driver data
                    document.getElementById('edit_driver_id').value = data.driver.id;
                    document.getElementById('edit_full_name').value = data.driver.full_name;
                    document.getElementById('edit_email').value = data.driver.email;
                    document.getElementById('edit_home_address').value = data.driver.home_address;
                    document.getElementById('edit_driver_license_number').value = data.driver.driver_license_number || '';
                    document.getElementById('edit_driver_license_expiry').value = data.driver.driver_license_expiry || '';
                    document.getElementById('edit_vehicle_make').value = data.driver.vehicle_make || '';
                    document.getElementById('edit_vehicle_model').value = data.driver.vehicle_model || '';
                    document.getElementById('edit_vehicle_year').value = data.driver.vehicle_year || '';
                    document.getElementById('edit_plate_number').value = data.driver.plate_number || '';
                    document.getElementById('edit_status').value = data.driver.status;
                    
                    // Show edit modal
                    document.getElementById('editDriverModal').style.display = 'block';
                } else {
                    showCustomAlert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('Error loading driver data.');
            });
        }
        
        // Delete driver
        function deleteDriver(driverId) {
            if (confirm('Are you sure you want to delete this driver? This action cannot be undone.')) {
                fetch('../../../src/api/chairman/delete_driver.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ driver_id: driverId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showCustomAlert('Driver deleted successfully!', true);
                        location.reload();
                    } else {
                        showCustomAlert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showCustomAlert('An error occurred while deleting the driver.');
                });
            }
        }

        // Driver status actions
        function updateDriverStatus(driverId, action) {
            fetch('../../../src/api/chairman/update_driver_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    driver_id: driverId,
                    action: action
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomAlert(data.message, true);
                    location.reload();
                } else {
                    showCustomAlert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('An error occurred while updating driver status.');
            });
        }

        // Sidebar toggle
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.querySelector('.sidebar')?.classList.toggle('active');
        });
    </script>
</body>
</html>