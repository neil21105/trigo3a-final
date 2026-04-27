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
    <title>Driver Management - TriGO Admin</title>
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

        .drivers-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #eee;
        }

        .table-header h3 {
            font-size: 20px;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 20px;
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
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-pending {
            background: rgba(243, 156, 18, 0.1);
            color: #f39c12;
        }

        .status-approved {
            background: rgba(46, 204, 113, 0.1);
            color: #2ecc71;
        }

        .status-rejected {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
        }

        .status-suspended {
            background: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }

        .btn-approve {
            background: rgba(46, 204, 113, 0.1);
            color: #2ecc71;
        }

        .btn-approve:hover {
            background: #2ecc71;
            color: white;
        }

        .btn-reject {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
        }

        .btn-reject:hover {
            background: #e74c3c;
            color: white;
        }

        .btn-suspend {
            background: rgba(243, 156, 18, 0.1);
            color: #f39c12;
        }

        .btn-suspend:hover {
            background: #f39c12;
            color: white;
        }

        .btn-activate {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
        }

        .btn-activate:hover {
            background: #3498db;
            color: white;
        }

        .btn-view {
            background: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
        }

        .btn-view:hover {
            background: #9b59b6;
            color: white;
        }

        .pagination {
            display: flex;
            justify-content: center;
            padding: 20px;
            gap: 10px;
        }

        .pagination a {
            padding: 8px 15px;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #333;
            border-radius: 4px;
        }

        .pagination a.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .pagination a:hover:not(.active) {
            background: #f8f9fa;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            border-radius: 10px;
            width: 90%;
            max-width: 800px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 20px;
            color: #333;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }

        .modal-body {
            padding: 20px;
        }

        .driver-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .detail-group {
            margin-bottom: 20px;
        }

        .detail-group h4 {
            margin-bottom: 10px;
            color: #333;
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
        }

        .detail-item {
            margin-bottom: 10px;
        }

        .detail-label {
            font-weight: 500;
            color: #666;
        }

        .detail-value {
            color: #333;
        }

        .document-images {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .document-img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid #ddd;
        }

        .modal-footer {
            padding: 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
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

            .action-buttons {
                flex-direction: column;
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
                <li><a href="manage_drivers.php" class="active"><i class="fas fa-car"></i> Driver Management</a></li>
                <li><a href="monitor_operations.php"><i class="fas fa-chart-line"></i> Operations Monitor</a></li>
                <li><a href="system_settings.php"><i class="fas fa-cog"></i> System Settings</a></li>
                <li><a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
                <li><a href="generate_chairman_codes.php"><i class="fas fa-key"></i> Chairman Codes</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-title">
                <h2>Driver Management</h2>
            </div>

            <div class="filters">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="status-filter">Application Status</label>
                        <select id="status-filter">
                            <option value="">All Statuses</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="toda-filter">TODA</label>
                        <select id="toda-filter">
                            <option value="">All TODAs</option>
                            <!-- TODA options will be loaded dynamically -->
                        </select>
                    </div>
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-primary" onclick="loadDrivers()">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <button class="btn btn-secondary" onclick="resetFilters()">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                </div>
            </div>

            <div class="drivers-table">
                <div class="table-header">
                    <h3>Driver Applications</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Driver Name</th>
                            <th>Email</th>
                            <th>TODA</th>
                            <th>Vehicle</th>
                            <th>Plate Number</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="drivers-table-body">
                        <tr>
                            <td colspan="8" style="text-align: center;">Loading drivers...</td>
                        </tr>
                    </tbody>
                </table>
                <div class="pagination" id="pagination">
                    <!-- Pagination will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Driver Details Modal -->
    <div class="modal" id="driver-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Driver Application Details</h3>
                <button class="close-modal" onclick="closeDriverModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="driver-details">
                    <div>
                        <div class="detail-group">
                            <h4>Personal Information</h4>
                            <div class="detail-item">
                                <div class="detail-label">Full Name</div>
                                <div class="detail-value" id="driver-name">-</div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Email</div>
                                <div class="detail-value" id="driver-email">-</div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">TODA</div>
                                <div class="detail-value" id="driver-toda">-</div>
                            </div>
                        </div>

                        <div class="detail-group">
                            <h4>Driver's License</h4>
                            <div class="detail-item">
                                <div class="detail-label">License Number</div>
                                <div class="detail-value" id="license-number">-</div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Expiry Date</div>
                                <div class="detail-value" id="license-expiry">-</div>
                            </div>
                            <div class="document-images" id="license-images">
                                <!-- License images will be loaded here -->
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="detail-group">
                            <h4>Vehicle Information</h4>
                            <div class="detail-item">
                                <div class="detail-label">Make</div>
                                <div class="detail-value" id="vehicle-make">-</div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Model</div>
                                <div class="detail-value" id="vehicle-model">-</div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Year</div>
                                <div class="detail-value" id="vehicle-year">-</div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Color</div>
                                <div class="detail-value" id="vehicle-color">-</div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Plate Number</div>
                                <div class="detail-value" id="plate-number">-</div>
                            </div>
                        </div>

                        <div class="detail-group">
                            <h4>OR/CR Document</h4>
                            <div class="detail-item">
                                <div class="detail-label">OR/CR Number</div>
                                <div class="detail-value" id="orcr-number">-</div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Expiry Date</div>
                                <div class="detail-value" id="orcr-expiry">-</div>
                            </div>
                            <div class="document-images" id="orcr-images">
                                <!-- OR/CR images will be loaded here -->
                            </div>
                        </div>
                    </div>
                </div>

                <div class="detail-group">
                    <h4>Vehicle Photos</h4>
                    <div class="document-images" id="vehicle-images">
                        <!-- Vehicle images will be loaded here -->
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeDriverModal()">Close</button>
            </div>
        </div>
    </div>

    <!-- Action Modal -->
    <div class="modal" id="action-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="action-modal-title">Review Driver Application</h3>
                <button class="close-modal" onclick="closeActionModal()">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="application-id">
                <div class="form-group">
                    <label for="action-type">Action</label>
                    <select id="action-type" onchange="toggleRemarksField()">
                        <option value="">Select Action</option>
                        <option value="approve">Approve</option>
                        <option value="reject">Reject</option>
                        <option value="suspend">Suspend</option>
                        <option value="activate">Activate</option>
                    </select>
                </div>
                <div class="form-group" id="remarks-field" style="display: none;">
                    <label for="action-remarks">Remarks</label>
                    <textarea id="action-remarks" rows="3" placeholder="Enter remarks (required for rejection)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeActionModal()">Cancel</button>
                <button class="btn btn-primary" onclick="performAction()">Confirm</button>
            </div>
        </div>
    </div>

    <script>
        // Load drivers when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadDrivers();
            loadTODAs();
        });

        // Load drivers from API
        function loadDrivers() {
            const status = document.getElementById('status-filter').value;
            const toda = document.getElementById('toda-filter').value;
            
            // Show loading state
            document.getElementById('drivers-table-body').innerHTML = '<tr><td colspan="8" style="text-align: center;">Loading drivers...</td></tr>';
            
            let url = '../../src/api/admin/manage_driver_applications.php';
            const params = new URLSearchParams();
            
            if (status) params.append('status', status);
            if (toda) params.append('toda_id', toda);
            
            if (params.toString()) {
                url += '?' + params.toString();
            }
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.applications && data.applications.length > 0) {
                        displayDrivers(data.applications);
                    } else {
                        document.getElementById('drivers-table-body').innerHTML = '<tr><td colspan="8" style="text-align: center;">No driver applications found</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error loading drivers:', error);
                    document.getElementById('drivers-table-body').innerHTML = '<tr><td colspan="8" style="text-align: center;">Error loading drivers</td></tr>';
                });
        }

        // Display drivers in table
        function displayDrivers(applications) {
            const tbody = document.getElementById('drivers-table-body');
            tbody.innerHTML = '';
            
            applications.forEach(app => {
                const row = document.createElement('tr');
                
                // Determine status badge class and text
                let statusText = app.status || 'Pending';
                let statusClass = 'status-pending';
                
                if (statusText === 'approved') {
                    statusClass = 'status-approved';
                    statusText = 'Approved';
                } else if (statusText === 'rejected') {
                    statusClass = 'status-rejected';
                    statusText = 'Rejected';
                } else if (statusText === 'suspended') {
                    statusClass = 'status-suspended';
                    statusText = 'Suspended';
                } else {
                    statusClass = 'status-pending';
                    statusText = 'Pending';
                }
                
                // Format vehicle info
                const vehicleInfo = `${app.vehicle_make || ''} ${app.vehicle_model || ''}`.trim() || 'N/A';
                
                row.innerHTML = `
                    <td>${app.full_name || 'N/A'}</td>
                    <td>${app.email || 'N/A'}</td>
                    <td>${app.toda_name || app.toda_number || 'N/A'}</td>
                    <td>${vehicleInfo}</td>
                    <td>${app.plate_number || 'N/A'}</td>
                    <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                    <td>${app.submitted_at ? new Date(app.submitted_at).toLocaleDateString() : 'N/A'}</td>
                    <td class="action-buttons">
                        <button class="action-btn btn-view" onclick="viewDriverDetails(${app.id})">View</button>
                        <button class="action-btn btn-approve" onclick="openActionModal(${app.id}, 'approve')">Approve</button>
                        <button class="action-btn btn-reject" onclick="openActionModal(${app.id}, 'reject')">Reject</button>
                        <button class="action-btn btn-suspend" onclick="openActionModal(${app.id}, 'suspend')">Suspend</button>
                        <button class="action-btn btn-activate" onclick="openActionModal(${app.id}, 'activate')">Activate</button>
                    </td>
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
            document.getElementById('status-filter').value = '';
            document.getElementById('toda-filter').value = '';
            loadDrivers();
        }

        // View driver details
        function viewDriverDetails(applicationId) {
            fetch(`../../src/api/admin/manage_driver_applications.php?id=${applicationId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.application) {
                        const app = data.application;
                        
                        // Populate driver details
                        document.getElementById('driver-name').textContent = app.full_name || 'N/A';
                        document.getElementById('driver-email').textContent = app.email || 'N/A';
                        document.getElementById('driver-toda').textContent = app.toda_name || app.toda_number || 'N/A';
                        document.getElementById('license-number').textContent = app.driver_license_number || 'N/A';
                        document.getElementById('license-expiry').textContent = app.driver_license_expiry || 'N/A';
                        document.getElementById('vehicle-make').textContent = app.vehicle_make || 'N/A';
                        document.getElementById('vehicle-model').textContent = app.vehicle_model || 'N/A';
                        document.getElementById('vehicle-year').textContent = app.vehicle_year || 'N/A';
                        document.getElementById('vehicle-color').textContent = app.vehicle_color || 'N/A';
                        document.getElementById('plate-number').textContent = app.plate_number || 'N/A';
                        document.getElementById('orcr-number').textContent = app.or_cr_number || 'N/A';
                        document.getElementById('orcr-expiry').textContent = app.or_cr_expiry || 'N/A';
                        
                        // Clear and populate document images
                        document.getElementById('license-images').innerHTML = '';
                        document.getElementById('orcr-images').innerHTML = '';
                        document.getElementById('vehicle-images').innerHTML = '';
                        
                        // Add license images if available
                        if (app.driver_license_front) {
                            const img = document.createElement('img');
                            img.src = `../../public/uploads/${app.driver_license_front}`;
                            img.className = 'document-img';
                            img.alt = 'License Front';
                            document.getElementById('license-images').appendChild(img);
                        }
                        
                        if (app.driver_license_back) {
                            const img = document.createElement('img');
                            img.src = `../../public/uploads/${app.driver_license_back}`;
                            img.className = 'document-img';
                            img.alt = 'License Back';
                            document.getElementById('license-images').appendChild(img);
                        }
                        
                        // Add OR/CR images if available
                        if (app.or_cr_document) {
                            const img = document.createElement('img');
                            img.src = `../../public/uploads/${app.or_cr_document}`;
                            img.className = 'document-img';
                            img.alt = 'OR/CR Document';
                            document.getElementById('orcr-images').appendChild(img);
                        }
                        
                        // Add vehicle images if available
                        if (app.vehicle_photo_front) {
                            const img = document.createElement('img');
                            img.src = `../../public/uploads/${app.vehicle_photo_front}`;
                            img.className = 'document-img';
                            img.alt = 'Vehicle Front';
                            document.getElementById('vehicle-images').appendChild(img);
                        }
                        
                        if (app.vehicle_photo_back) {
                            const img = document.createElement('img');
                            img.src = `../../public/uploads/${app.vehicle_photo_back}`;
                            img.className = 'document-img';
                            img.alt = 'Vehicle Back';
                            document.getElementById('vehicle-images').appendChild(img);
                        }
                        
                        if (app.vehicle_photo_left) {
                            const img = document.createElement('img');
                            img.src = `../../public/uploads/${app.vehicle_photo_left}`;
                            img.className = 'document-img';
                            img.alt = 'Vehicle Left';
                            document.getElementById('vehicle-images').appendChild(img);
                        }
                        
                        if (app.vehicle_photo_right) {
                            const img = document.createElement('img');
                            img.src = `../../public/uploads/${app.vehicle_photo_right}`;
                            img.className = 'document-img';
                            img.alt = 'Vehicle Right';
                            document.getElementById('vehicle-images').appendChild(img);
                        }
                        
                        document.getElementById('driver-modal').style.display = 'flex';
                    }
                })
                .catch(error => {
                    console.error('Error loading driver details:', error);
                    alert('Error loading driver details');
                });
        }

        // Close driver modal
        function closeDriverModal() {
            document.getElementById('driver-modal').style.display = 'none';
        }

        // Open action modal
        function openActionModal(applicationId, action) {
            document.getElementById('application-id').value = applicationId;
            document.getElementById('action-type').value = action;
            document.getElementById('action-remarks').value = '';
            toggleRemarksField();
            document.getElementById('action-modal-title').textContent = `${action.charAt(0).toUpperCase() + action.slice(1)} Driver Application`;
            document.getElementById('action-modal').style.display = 'flex';
        }

        // Close action modal
        function closeActionModal() {
            document.getElementById('action-modal').style.display = 'none';
        }

        // Toggle remarks field based on action
        function toggleRemarksField() {
            const action = document.getElementById('action-type').value;
            const remarksField = document.getElementById('remarks-field');
            remarksField.style.display = (action === 'reject') ? 'block' : 'none';
        }

        // Perform action
        function performAction() {
            const applicationId = document.getElementById('application-id').value;
            const action = document.getElementById('action-type').value;
            const remarks = document.getElementById('action-remarks').value;
            
            // Validate required fields
            if (!applicationId || !action) {
                alert('Please select an application and action');
                return;
            }
            
            if (action === 'reject' && !remarks) {
                alert('Remarks are required for rejection');
                return;
            }
            
            fetch('../../src/api/admin/manage_driver_applications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    application_id: applicationId,
                    action: action,
                    remarks: remarks
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.message && data.message.includes('successfully')) {
                    alert(data.message);
                    closeActionModal();
                    loadDrivers();
                } else {
                    alert(data.message || 'Error performing action');
                }
            })
            .catch(error => {
                console.error('Error performing action:', error);
                alert('Error performing action');
            });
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

        // Close modals when clicking outside
        window.onclick = function(event) {
            const driverModal = document.getElementById('driver-modal');
            const actionModal = document.getElementById('action-modal');
            
            if (event.target === driverModal) {
                closeDriverModal();
            } else if (event.target === actionModal) {
                closeActionModal();
            }
        }
    </script>
</body>
</html>