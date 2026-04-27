<?php
// Include admin auth middleware first
include_once '../../src/middleware/admin_auth.php';

// Check if admin is logged in using the proper function
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

$admin_name = $_SESSION['admin_name'];
$admin_role = $_SESSION['admin_role'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Operations Monitor - TriGO Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            color: #333;
            overflow: hidden; /* Prevent body scroll */
        }

        .header {
            background: linear-gradient(135deg, #2ecc71 0%, #1abc9c 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }

        .logo h1 {
            font-size: 24px;
            font-weight: 600;
        }

        .logo span {
            color: #ffd700;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-info .role {
            background: rgba(255, 255, 255, 0.2);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .container {
            display: flex;
            height: calc(100vh - 70px); /* Fixed height to prevent scroll */
        }

        .sidebar {
            width: 250px;
            background: white;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
            padding: 20px 0;
            position: fixed; /* Fixed position */
            height: calc(100vh - 70px); /* Full height */
            overflow-y: auto; /* Allow sidebar to scroll if needed */
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s;
            gap: 10px;
        }

        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: linear-gradient(135deg, #2ecc71 0%, #1abc9c 100%);
            color: white;
        }

        .sidebar-menu i {
            width: 20px;
        }

        .main-content {
            flex: 1;
            padding: 30px;
            margin-left: 250px; /* Account for fixed sidebar */
            height: calc(100vh - 70px); /* Fixed height */
            overflow-y: auto; /* Allow content to scroll */
        }

        .page-title {
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-title h2 {
            font-size: 28px;
            color: #333;
            font-weight: 600;
        }

        .filters {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .filter-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .filter-group select, .filter-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: 'Poppins', sans-serif;
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #2ecc71;
            color: white;
        }

        .btn-primary:hover {
            background: #27ae60;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-icon.blue {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .stat-icon.green {
            background: rgba(46, 204, 113, 0.1);
            color: #2ecc71;
        }

        .stat-icon.orange {
            background: rgba(243, 156, 18, 0.1);
            color: #f39c12;
        }

        .stat-icon.red {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
        }

        .stat-icon.purple {
            background: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
        }

        .stat-icon.yellow {
            background: rgba(241, 196, 15, 0.1);
            color: #f1c40f;
        }

        .stat-info h3 {
            font-size: 24px;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .stat-info p {
            color: #666;
            font-size: 14px;
        }

        .section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-header h3 {
            font-size: 20px;
            color: #333;
            font-weight: 600;
        }

        .section-header a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }

        .section-header a:hover {
            text-decoration: underline;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-pending {
            background: rgba(243, 156, 18, 0.1);
            color: #f39c12;
        }

        .status-accepted {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
        }

        .status-in-progress {
            background: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
        }

        .status-completed {
            background: rgba(46, 204, 113, 0.1);
            color: #2ecc71;
        }

        .status-cancelled {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
        }

        .map-container {
            height: 300px;
            background: #f8f9fa;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
            margin-top: 20px;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .no-data i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #ccc;
        }

        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            }

            .sidebar-menu {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
            }

            .sidebar-menu a {
                padding: 8px 12px;
                font-size: 14px;
            }

            .filter-row {
                flex-direction: column;
            }

            .filter-group {
                min-width: 100%;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">
            <h1>TriGO <span>Admin</span></h1>
        </div>
        <div class="user-info">
            <button class="logout-btn" onclick="logout()">Logout</button>
        </div>
    </div>

    <div class="container">
        <div class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> User Management</a></li>
                <li><a href="manage_todas.php"><i class="fas fa-building"></i> TODA Management</a></li>
                <li><a href="manage_drivers.php"><i class="fas fa-car"></i> Driver Management</a></li>
                <li><a href="monitor_operations.php" class="active"><i class="fas fa-chart-line"></i> Operations Monitor</a></li>
                <li><a href="system_settings.php"><i class="fas fa-cog"></i> System Settings</a></li>
                <li><a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
                <li><a href="generate_chairman_codes.php"><i class="fas fa-key"></i> Chairman Codes</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-title">
                <h2>Operations Monitor</h2>
            </div>

            <div class="filters">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="toda-filter">TODA</label>
                        <select id="toda-filter">
                            <option value="">All TODAs</option>
                            <!-- TODA options will be loaded dynamically -->
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="date-from">From Date</label>
                        <input type="date" id="date-from">
                    </div>
                    <div class="filter-group">
                        <label for="date-to">To Date</label>
                        <input type="date" id="date-to">
                    </div>
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-primary" onclick="loadOperationsData()">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <button class="btn btn-secondary" onclick="resetFilters()">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                </div>
            </div>

            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-car"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="active-drivers">0</h3>
                        <p>Active Drivers</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="active-passengers">0</h3>
                        <p>Active Passengers</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fas fa-route"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="active-bookings">0</h3>
                        <p>Active Bookings</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon red">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="completed-trips">0</h3>
                        <p>Completed Trips</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="active-chairmen">0</h3>
                        <p>Active Chairmen</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon yellow">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="cancelled-bookings">0</h3>
                        <p>Cancelled Bookings</p>
                    </div>
                </div>
            </div>

            <div class="section">
                <div class="section-header">
                    <h3>Active Drivers</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Driver Name</th>
                            <th>Email</th>
                            <th>TODA</th>
                            <th>Vehicle</th>
                            <th>Plate Number</th>
                            <th>Last Location Update</th>
                        </tr>
                    </thead>
                    <tbody id="active-drivers-table">
                        <tr>
                            <td colspan="6" class="no-data">
                                <i class="fas fa-car"></i>
                                <p>No active drivers found</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="section">
                <div class="section-header">
                    <h3>Idle Drivers</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Driver Name</th>
                            <th>Email</th>
                            <th>TODA</th>
                            <th>Vehicle</th>
                            <th>Plate Number</th>
                        </tr>
                    </thead>
                    <tbody id="idle-drivers-table">
                        <tr>
                            <td colspan="5" class="no-data">
                                <i class="fas fa-user-clock"></i>
                                <p>No idle drivers found</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="section">
                <div class="section-header">
                    <h3>Recent Bookings</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Passenger</th>
                            <th>Driver</th>
                            <th>Pickup</th>
                            <th>Dropoff</th>
                            <th>Status</th>
                            <th>Fare</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody id="recent-bookings-table">
                        <tr>
                            <td colspan="8" class="no-data">
                                <i class="fas fa-route"></i>
                                <p>No recent bookings found</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="section">
                <div class="section-header">
                    <h3>Live Map View</h3>
                </div>
                <div class="map-container">
                    <div>
                        <i class="fas fa-map-marked-alt" style="font-size: 48px; margin-bottom: 15px;"></i>
                        <p>Live map view would be implemented here</p>
                        <p style="font-size: 14px; color: #999;">Showing active driver locations</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Load operations data when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadOperationsData();
            loadTODAs();
        });

        // Load operations data from API
        function loadOperationsData() {
            const toda = document.getElementById('toda-filter').value;
            const dateFrom = document.getElementById('date-from').value;
            const dateTo = document.getElementById('date-to').value;
            
            // Show loading states
            document.getElementById('active-drivers-table').innerHTML = '<tr><td colspan="6" class="no-data">Loading active drivers...</td></tr>';
            document.getElementById('idle-drivers-table').innerHTML = '<tr><td colspan="5" class="no-data">Loading idle drivers...</td></tr>';
            document.getElementById('recent-bookings-table').innerHTML = '<tr><td colspan="8" class="no-data">Loading recent bookings...</td></tr>';
            
            let url = '../../src/api/admin/monitor_operations.php';
            const params = new URLSearchParams();
            
            if (toda) params.append('toda_id', toda);
            if (dateFrom) params.append('date_from', dateFrom);
            if (dateTo) params.append('date_to', dateTo);
            
            if (params.toString()) {
                url += '?' + params.toString();
            }
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.statistics) {
                        // Update statistics
                        document.getElementById('active-drivers').textContent = data.statistics.active_drivers || 0;
                        document.getElementById('active-passengers').textContent = data.statistics.active_passengers || 0;
                        document.getElementById('active-bookings').textContent = data.statistics.active_bookings || 0;
                        document.getElementById('completed-trips').textContent = data.statistics.completed_bookings || 0;
                        document.getElementById('active-chairmen').textContent = data.statistics.active_chairmen || 0;
                        document.getElementById('cancelled-bookings').textContent = data.statistics.cancelled_bookings || 0;
                    }
                    
                    if (data.active_drivers) {
                        displayActiveDrivers(data.active_drivers);
                    }
                    
                    if (data.idle_drivers) {
                        displayIdleDrivers(data.idle_drivers);
                    }
                    
                    if (data.recent_bookings) {
                        displayRecentBookings(data.recent_bookings);
                    }
                })
                .catch(error => {
                    console.error('Error loading operations data:', error);
                    // Show error states
                    document.getElementById('active-drivers-table').innerHTML = '<tr><td colspan="6" class="no-data">Error loading active drivers</td></tr>';
                    document.getElementById('idle-drivers-table').innerHTML = '<tr><td colspan="5" class="no-data">Error loading idle drivers</td></tr>';
                    document.getElementById('recent-bookings-table').innerHTML = '<tr><td colspan="8" class="no-data">Error loading recent bookings</td></tr>';
                });
        }

        // Display active drivers
        function displayActiveDrivers(drivers) {
            const tbody = document.getElementById('active-drivers-table');
            
            if (!drivers || drivers.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="no-data"><i class="fas fa-car"></i><p>No active drivers found</p></td></tr>';
                return;
            }
            
            tbody.innerHTML = '';
            
            drivers.forEach(driver => {
                const row = document.createElement('tr');
                const lastUpdate = driver.last_location_update ? 
                    new Date(driver.last_location_update).toLocaleString() : 'N/A';
                
                const vehicleInfo = `${driver.vehicle_make || ''} ${driver.vehicle_model || ''}`.trim() || 'N/A';
                
                row.innerHTML = `
                    <td>${driver.driver_name || 'N/A'}</td>
                    <td>${driver.email || 'N/A'}</td>
                    <td>${driver.toda_name || 'N/A'}</td>
                    <td>${vehicleInfo}</td>
                    <td>${driver.plate_number || 'N/A'}</td>
                    <td>${lastUpdate}</td>
                `;
                
                tbody.appendChild(row);
            });
        }

        // Display idle drivers
        function displayIdleDrivers(drivers) {
            const tbody = document.getElementById('idle-drivers-table');
            
            if (!drivers || drivers.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="no-data"><i class="fas fa-user-clock"></i><p>No idle drivers found</p></td></tr>';
                return;
            }
            
            tbody.innerHTML = '';
            
            drivers.forEach(driver => {
                const row = document.createElement('tr');
                const vehicleInfo = `${driver.vehicle_make || ''} ${driver.vehicle_model || ''}`.trim() || 'N/A';
                
                row.innerHTML = `
                    <td>${driver.driver_name || 'N/A'}</td>
                    <td>${driver.email || 'N/A'}</td>
                    <td>${driver.toda_name || 'N/A'}</td>
                    <td>${vehicleInfo}</td>
                    <td>${driver.plate_number || 'N/A'}</td>
                `;
                
                tbody.appendChild(row);
            });
        }

        // Display recent bookings
        function displayRecentBookings(bookings) {
            const tbody = document.getElementById('recent-bookings-table');
            
            if (!bookings || bookings.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="no-data"><i class="fas fa-route"></i><p>No recent bookings found</p></td></tr>';
                return;
            }
            
            tbody.innerHTML = '';
            
            bookings.forEach(booking => {
                const row = document.createElement('tr');
                
                // Determine status badge class and text
                let statusText = booking.status || 'Unknown';
                let statusClass = 'status-pending';
                
                if (statusText === 'pending') {
                    statusClass = 'status-pending';
                    statusText = 'Pending';
                } else if (statusText === 'accepted') {
                    statusClass = 'status-accepted';
                    statusText = 'Accepted';
                } else if (statusText === 'in_progress') {
                    statusClass = 'status-in-progress';
                    statusText = 'In Progress';
                } else if (statusText === 'completed') {
                    statusClass = 'status-completed';
                    statusText = 'Completed';
                } else if (statusText === 'cancelled') {
                    statusClass = 'status-cancelled';
                    statusText = 'Cancelled';
                }
                
                const createdDate = booking.created_at ? 
                    new Date(booking.created_at).toLocaleString() : 'N/A';
                
                row.innerHTML = `
                    <td>${booking.id || 'N/A'}</td>
                    <td>${booking.passenger_name || 'N/A'}</td>
                    <td>${booking.driver_name || 'N/A'}</td>
                    <td>${booking.pickup_location || 'N/A'}</td>
                    <td>${booking.dropoff_location || 'N/A'}</td>
                    <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                    <td>₱${booking.fare || '0.00'}</td>
                    <td>${createdDate}</td>
                `;
                
                tbody.appendChild(row);
            });
        }

        // Load TODAs for filter
        function loadTODAs() {
            fetch('../../src/api/admin/manage_todas.php')
                .then(response => response.json())
                .then(data => {
                    if (data.todas) {
                        const todaFilter = document.getElementById('toda-filter');
                        data.todas.forEach(toda => {
                            const option = document.createElement('option');
                            option.value = toda.id;
                            option.textContent = toda.name;
                            todaFilter.appendChild(option);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading TODAs:', error);
                });
        }

        // Reset filters
        function resetFilters() {
            document.getElementById('toda-filter').value = '';
            document.getElementById('date-from').value = '';
            document.getElementById('date-to').value = '';
            loadOperationsData();
        }

        // Logout function
        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                fetch('../../public/logout.php')
                    .then(() => {
                        window.location.href = 'login.php';
                    });
            }
        }
    </script>
</body>
</html>