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
    <title>TODA Management - TriGO Admin</title>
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

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #2ecc71;
            color: white;
        }

        .btn-primary:hover {
            background: #27ae60;
        }

        .btn-success {
            background: #2ecc71;
            color: white;
        }

        .btn-success:hover {
            background: #27ae60;
        }

        .todas-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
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

        .btn-edit {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
        }

        .btn-edit:hover {
            background: #3498db;
            color: white;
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
            max-width: 600px;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: 'Poppins', sans-serif;
        }

        .modal-footer {
            padding: 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .routes-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-top: 20px;
        }

        .routes-section h4 {
            margin-bottom: 15px;
            color: #333;
        }

        .routes-table {
            width: 100%;
            border-collapse: collapse;
        }

        .routes-table th, .routes-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .routes-table th {
            background: #f8f9fa;
            font-weight: 600;
        }

        .route-actions {
            display: flex;
            gap: 5px;
        }

        .route-action-btn {
            padding: 4px 8px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 11px;
        }

        .btn-add-route {
            background: rgba(46, 204, 113, 0.1);
            color: #2ecc71;
            border: 1px solid #2ecc71;
        }

        .btn-add-route:hover {
            background: #2ecc71;
            color: white;
        }

        .btn-delete-route {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
            border: 1px solid #e74c3c;
        }

        .btn-delete-route:hover {
            background: #e74c3c;
            color: white;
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
                <li><a href="manage_todas.php" class="active"><i class="fas fa-building"></i> TODA Management</a></li>
                <li><a href="manage_drivers.php"><i class="fas fa-car"></i> Driver Management</a></li>
                <li><a href="monitor_operations.php"><i class="fas fa-chart-line"></i> Operations Monitor</a></li>
                <li><a href="system_settings.php"><i class="fas fa-cog"></i> System Settings</a></li>
                <li><a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
                <li><a href="generate_chairman_codes.php"><i class="fas fa-key"></i> Chairman Codes</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-title">
                <h2>TODA Management</h2>
                <button class="btn btn-primary" onclick="openTODAModal()">
                    <i class="fas fa-plus"></i> Add New TODA
                </button>
            </div>

            <div class="todas-table">
                <div class="table-header">
                    <h3>All TODAs</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Barangay</th>
                            <th>Contact Number</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="todas-table-body">
                        <tr>
                            <td colspan="7" style="text-align: center;">Loading TODAs...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TODA Modal -->
    <div class="modal" id="toda-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="toda-modal-title">Add New TODA</h3>
                <button class="close-modal" onclick="closeTODAModal()">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="toda-id">
                <div class="form-group">
                    <label for="toda-name">TODA Name *</label>
                    <input type="text" id="toda-name" placeholder="Enter TODA name">
                </div>
                <div class="form-group">
                    <label for="barangay">Barangay Location in Mamburao *</label>
                    <select id="barangay" required>
                        <option value="">Select Barangay</option>
                        <option value="balansay">Balansay</option>
                        <option value="fatima">Fatima (Tii)</option>
                        <option value="payompon">Payompon</option>
                        <option value="poblacion1">Poblacion 1 (Barangay 1)</option>
                        <option value="poblacion2">Poblacion 2 (Barangay 2)</option>
                        <option value="poblacion3">Poblacion 3 (Barangay 3)</option>
                        <option value="poblacion4">Poblacion 4 (Barangay 4)</option>
                        <option value="poblacion5">Poblacion 5 (Barangay 5)</option>
                        <option value="poblacion6">Poblacion 6 (Barangay 6)</option>
                        <option value="poblacion7">Poblacion 7 (Barangay 7)</option>
                        <option value="poblacion8">Poblacion 8 (Barangay 8)</option>
                        <option value="sanjose">San Jose</option>
                        <option value="santacruz">Santa Cruz</option>
                        <option value="tayamaan">Tayamaan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="contact-number">Contact Number *</label>
                    <input type="text" id="contact-number" placeholder="Enter contact number" required>
                </div>
                <div class="form-group">
                    <label for="toda-email">Email</label>
                    <input type="email" id="toda-email" placeholder="Enter email address">
                </div>
                <div class="form-group">
                    <label for="toda-status">Status</label>
                    <select id="toda-status">
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                
                <!-- Routes Section -->
                <div class="routes-section">
                    <h4>TODA Routes</h4>
                    <button class="btn btn-add-route" onclick="addRouteField()">
                        <i class="fas fa-plus"></i> Add Route
                    </button>
                    <div id="routes-container">
                        <!-- Route fields will be added here dynamically -->
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeTODAModal()">Cancel</button>
                <button class="btn btn-primary" onclick="saveTODA()">Save TODA</button>
            </div>
        </div>
    </div>

    <script>
        // Load TODAs when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadTODAs();
        });

        // Load TODAs from API
        function loadTODAs() {
            fetch('../../src/api/admin/manage_todas.php')
                .then(response => response.json())
                .then(data => {
                    if (data.todas && data.todas.length > 0) {
                        displayTODAs(data.todas);
                    } else {
                        document.getElementById('todas-table-body').innerHTML = '<tr><td colspan="7" style="text-align: center;">No TODAs found</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error loading TODAs:', error);
                    document.getElementById('todas-table-body').innerHTML = '<tr><td colspan="7" style="text-align: center;">Error loading TODAs</td></tr>';
                });
        }

        // Display TODAs in table
        function displayTODAs(todas) {
            const tbody = document.getElementById('todas-table-body');
            tbody.innerHTML = '';
            
            todas.forEach(toda => {
                const row = document.createElement('tr');
                
                // Determine status badge class and text
                let statusText = toda.status || 'Pending';
                let statusClass = 'status-pending';
                
                if (statusText === 'approved') {
                    statusClass = 'status-approved';
                    statusText = 'Approved';
                } else if (statusText === 'rejected') {
                    statusClass = 'status-rejected';
                    statusText = 'Rejected';
                } else {
                    statusClass = 'status-pending';
                    statusText = 'Pending';
                }
                
                row.innerHTML = `
                    <td>${toda.name || 'N/A'}</td>
                    <td>${toda.address || 'N/A'}</td>
                    <td>${toda.contact_number || 'N/A'}</td>
                    <td>${toda.email || 'N/A'}</td>
                    <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                    <td>${toda.created_at ? new Date(toda.created_at).toLocaleDateString() : 'N/A'}</td>
                    <td class="action-buttons">
                        <button class="action-btn btn-edit" onclick="editTODA(${toda.id})">Edit</button>
                        <button class="action-btn btn-approve" onclick="updateTODAStatus(${toda.id}, 'approved')">Approve</button>
                        <button class="action-btn btn-reject" onclick="updateTODAStatus(${toda.id}, 'rejected')">Reject</button>
                    </td>
                `;
                
                tbody.appendChild(row);
            });
        }

        // Open TODA modal for adding new
        function openTODAModal() {
            document.getElementById('toda-id').value = '';
            document.getElementById('toda-name').value = '';
            document.getElementById('barangay').value = '';
            document.getElementById('contact-number').value = '';
            document.getElementById('toda-email').value = '';
            document.getElementById('toda-status').value = 'pending';
            document.getElementById('routes-container').innerHTML = '';
            document.getElementById('toda-modal-title').textContent = 'Add New TODA';
            document.getElementById('toda-modal').style.display = 'flex';
        }

        // Edit existing TODA
        function editTODA(todaId) {
            fetch(`../../src/api/admin/manage_todas.php?id=${todaId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.toda) {
                        const toda = data.toda;
                        document.getElementById('toda-id').value = toda.id;
                        document.getElementById('toda-name').value = toda.name;
                        document.getElementById('barangay').value = toda.address || ''; // Load address as barangay
                        document.getElementById('contact-number').value = toda.contact_number || '';
                        document.getElementById('toda-email').value = toda.email || '';
                        document.getElementById('toda-status').value = toda.status || 'pending';
                        document.getElementById('routes-container').innerHTML = '';
                        document.getElementById('toda-modal-title').textContent = 'Edit TODA';
                        document.getElementById('toda-modal').style.display = 'flex';
                    }
                })
                .catch(error => {
                    console.error('Error loading TODA:', error);
                    alert('Error loading TODA details');
                });
        }

        // Close TODA modal
        function closeTODAModal() {
            document.getElementById('toda-modal').style.display = 'none';
        }

        // Add route field
        function addRouteField() {
            const routesContainer = document.getElementById('routes-container');
            const routeCount = routesContainer.children.length + 1;
            
            const routeDiv = document.createElement('div');
            routeDiv.className = 'route-field';
            routeDiv.innerHTML = `
                <div style="display: flex; gap: 10px; margin-bottom: 10px; align-items: flex-end;">
                    <div class="form-group" style="flex: 1;">
                        <label>Route Name *</label>
                        <input type="text" class="route-name" placeholder="Enter route name">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label>Start Point</label>
                        <input type="text" class="route-start" placeholder="Enter start point">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label>End Point</label>
                        <input type="text" class="route-end" placeholder="Enter end point">
                    </div>
                    <button class="route-action-btn btn-delete-route" onclick="removeRouteField(this)">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                    <div class="form-group" style="flex: 1;">
                        <label>Distance (km)</label>
                        <input type="number" class="route-distance" placeholder="Enter distance" step="0.01">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label>Base Fare</label>
                        <input type="number" class="route-base-fare" placeholder="Enter base fare" step="0.01">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label>Fare per km</label>
                        <input type="number" class="route-fare-per-km" placeholder="Enter fare per km" step="0.01">
                    </div>
                </div>
            `;
            
            routesContainer.appendChild(routeDiv);
        }

        // Remove route field
        function removeRouteField(button) {
            button.closest('.route-field').remove();
        }

        // Save TODA
        function saveTODA() {
            const id = document.getElementById('toda-id').value;
            const name = document.getElementById('toda-name').value;
            const barangay = document.getElementById('barangay').value;
            const contactNumber = document.getElementById('contact-number').value;
            const email = document.getElementById('toda-email').value;
            const status = document.getElementById('toda-status').value;
            
            // Validation
            if (!name) {
                alert('TODA name is required');
                return;
            }
            
            if (!barangay) {
                alert('Barangay location is required');
                return;
            }
            
            if (!contactNumber) {
                alert('Contact number is required');
                return;
            }
            
            const data = {
                name: name,
                address: barangay, // Store barangay in address field
                contact_number: contactNumber,
                email: email,
                status: status
            };
            
            if (id) {
                data.id = id;
            }
            
            const method = id ? 'PUT' : 'POST';
            const url = '../../src/api/admin/manage_todas.php';
            
            fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    alert(data.message);
                    if (data.message.includes('successfully')) {
                        closeTODAModal();
                        loadTODAs();
                    }
                } else {
                    alert('Error saving TODA');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error saving TODA');
            });
        }

        // Update TODA status
        function updateTODAStatus(todaId, status) {
            if (!confirm(`Are you sure you want to ${status} this TODA?`)) {
                return;
            }
            
            fetch('../../src/api/admin/manage_todas.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id: todaId,
                    status: status
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.message && data.message.includes('successfully')) {
                    alert(data.message);
                    loadTODAs();
                } else {
                    alert(data.message || 'Error updating TODA status');
                }
            })
            .catch(error => {
                console.error('Error updating TODA status:', error);
                alert('Error updating TODA status');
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

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('toda-modal');
            if (event.target === modal) {
                closeTODAModal();
            }
        }
    </script>
</body>
</html>