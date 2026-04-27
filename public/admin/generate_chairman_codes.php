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
    <title>Generate Chairman Codes - TriGO Admin</title>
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
        }

        .page-title h2 {
            font-size: 28px;
            color: #333;
            font-weight: 600;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .card-title {
            font-size: 20px;
            margin-bottom: 20px;
            color: #333;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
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

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .generated-code {
            background: #f8f9fa;
            border: 1px dashed #2ecc71;
            padding: 20px;
            text-align: center;
            border-radius: 5px;
            margin-top: 20px;
            display: none;
        }

        .code-display {
            font-size: 24px;
            font-weight: 700;
            color: #2ecc71;
            letter-spacing: 2px;
            margin: 10px 0;
        }

        .recent-codes {
            margin-top: 30px;
        }

        .codes-table {
            width: 100%;
            border-collapse: collapse;
        }

        .codes-table th, .codes-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .codes-table th {
            background: #f8f9fa;
            font-weight: 600;
        }

        .status-used {
            color: #e74c3c;
            font-weight: 500;
        }

        .status-available {
            color: #2ecc71;
            font-weight: 500;
        }

        .status-expired {
            color: #f39c12;
            font-weight: 500;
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
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">
            <h1>TriGO <span>Admin</span></h1>
        </div>
        <div class="user-info">
            <div class="role"><?php 
                $display_role = str_replace('_', ' ', $admin_role);
                $display_role = str_replace('super ', '', $display_role);
                $display_role = str_replace('Super ', '', $display_role);
                echo ucfirst($display_role);
            ?></div>
            <div><?php echo $admin_name; ?></div>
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
                <li><a href="monitor_operations.php"><i class="fas fa-chart-line"></i> Operations Monitor</a></li>
                <li><a href="system_settings.php"><i class="fas fa-cog"></i> System Settings</a></li>
                <li><a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
                <li><a href="generate_chairman_codes.php" class="active"><i class="fas fa-key"></i> Chairman Codes</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-title">
                <h2>Generate Chairman Invitation Codes</h2>
            </div>

            <div class="card">
                <h3 class="card-title"><i class="fas fa-plus-circle"></i> Generate New Code</h3>
                
                <div id="success-alert" class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <span id="success-message"></span>
                </div>
                
                <div id="error-alert" class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <span id="error-message"></span>
                </div>
                
                <form id="generate-code-form">
                    <div class="form-group">
                        <label for="code-count">Number of Codes to Generate</label>
                        <input type="number" id="code-count" class="form-control" min="1" max="10" value="1" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-key"></i> Generate Invitation Code(s)
                    </button>
                </form>
                
                <div id="generated-code-section" class="generated-code">
                    <h4>Generated Invitation Code</h4>
                    <div class="code-display" id="generated-code"></div>
                    <p>Please provide this code to the chairman for registration.</p>
                </div>
            </div>
            
            <div class="card recent-codes">
                <h3 class="card-title"><i class="fas fa-history"></i> Recently Generated Codes</h3>
                <div class="table-responsive">
                    <table class="codes-table">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Status</th>
                                <th>Created At</th>
                                <th>Expires At</th>
                                <th>Used By</th>
                                <th>Used At</th>
                            </tr>
                        </thead>
                        <tbody id="codes-table-body">
                            <tr>
                                <td colspan="5" style="text-align: center;">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Generate invitation code
        document.getElementById('generate-code-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const count = document.getElementById('code-count').value;
            
            fetch('../../src/api/admin/generate_chairman_invitation.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({count: parseInt(count)}),
                credentials: 'same-origin' // Include cookies with the request
            })
            .then(response => response.json())
            .then(data => {
                if (data.code) {
                    // Single code generation
                    document.getElementById('success-alert').style.display = 'block';
                    document.getElementById('success-message').textContent = data.message;
                    document.getElementById('error-alert').style.display = 'none';
                    document.getElementById('generated-code').textContent = data.code;
                    document.getElementById('generated-code-section').style.display = 'block';
                    loadRecentCodes();
                } else if (data.codes) {
                    // Multiple codes generation
                    document.getElementById('success-alert').style.display = 'block';
                    document.getElementById('success-message').textContent = `${data.codes.length} codes generated successfully.`;
                    document.getElementById('error-alert').style.display = 'none';
                    document.getElementById('generated-code').textContent = data.codes.join(', ');
                    document.getElementById('generated-code-section').style.display = 'block';
                    loadRecentCodes();
                } else {
                    document.getElementById('error-alert').style.display = 'block';
                    document.getElementById('error-message').textContent = data.message || 'Failed to generate code.';
                    document.getElementById('success-alert').style.display = 'none';
                }
            })
            .catch(error => {
                document.getElementById('error-alert').style.display = 'block';
                document.getElementById('error-message').textContent = 'An error occurred while generating the code.';
                document.getElementById('success-alert').style.display = 'none';
                console.error('Error:', error);
            });
        });

        // Load recent codes
        function loadRecentCodes() {
            fetch('../../src/api/admin/get_recent_chairman_codes.php', {
                credentials: 'same-origin' // Include cookies with the request
            })
            .then(response => response.json())
            .then(data => {
                const tbody = document.getElementById('codes-table-body');
                tbody.innerHTML = '';
                
                if (data.codes && data.codes.length > 0) {
                    data.codes.forEach(code => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${code.code}</td>
                            <td class="${code.status === 'Used' ? 'status-used' : (code.status === 'Expired' ? 'status-expired' : 'status-available')}">
                                ${code.status}
                            </td>
                            <td>${code.created_at}</td>
                            <td>${code.expires_at}</td>
                            <td>${code.used_by || 'Not used yet'}</td>
                            <td>${code.used_at || 'Not used yet'}</td>
                        `;
                        tbody.appendChild(row);
                    });
                } else {
                    const row = document.createElement('tr');
                    row.innerHTML = '<td colspan="5" style="text-align: center;">No codes generated yet.</td>';
                    tbody.appendChild(row);
                }
            })
            .catch(error => {
                console.error('Error loading recent codes:', error);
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

        // Load data when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadRecentCodes();
        });
    </script>
</body>
</html>