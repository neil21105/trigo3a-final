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
    <title>System Settings - TriGO Admin</title>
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

        .settings-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .section-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .section-header h3 {
            font-size: 20px;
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
            color: #333;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: 'Poppins', sans-serif;
        }

        .form-group .description {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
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
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5a6fd8;
        }

        .btn-success {
            background: #2ecc71;
            color: white;
        }

        .btn-success:hover {
            background: #27ae60;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .setting-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            border: 1px solid #eee;
        }

        .setting-card h4 {
            margin-bottom: 15px;
            color: #333;
            font-size: 18px;
        }

        .setting-card .form-group {
            margin-bottom: 15px;
        }

        .setting-card .form-group:last-child {
            margin-bottom: 0;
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

            .settings-grid {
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
                <li><a href="monitor_operations.php"><i class="fas fa-chart-line"></i> Operations Monitor</a></li>
                <li><a href="system_settings.php" class="active"><i class="fas fa-cog"></i> System Settings</a></li>
                <li><a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
                <li><a href="generate_chairman_codes.php"><i class="fas fa-key"></i> Chairman Codes</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-title">
                <h2>System Settings</h2>
                <button class="btn btn-success" onclick="saveAllSettings()">
                    <i class="fas fa-save"></i> Save All Settings
                </button>
            </div>

            <div id="alert" class="alert"></div>

            <div class="settings-section">
                <div class="section-header">
                    <h3><i class="fas fa-money-bill-wave"></i> Fare Settings</h3>
                </div>
                <div class="settings-grid">
                    <div class="setting-card">
                        <h4>Base Fare</h4>
                        <div class="form-group">
                            <label for="base-fare">Base Fare (₱)</label>
                            <input type="number" id="base-fare" step="0.01" min="0">
                            <div class="description">The base fare charged for all trips</div>
                        </div>
                    </div>
                    <div class="setting-card">
                        <h4>Distance-Based Fare</h4>
                        <div class="form-group">
                            <label for="fare-per-km">Fare per Kilometer (₱)</label>
                            <input type="number" id="fare-per-km" step="0.01" min="0">
                            <div class="description">Additional fare charged per kilometer</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="settings-section">
                <div class="section-header">
                    <h3><i class="fas fa-map-marker-alt"></i> Service Area Settings</h3>
                </div>
                <div class="settings-grid">
                    <div class="setting-card">
                        <h4>Geographic Bounds</h4>
                        <div class="form-group">
                            <label for="max-booking-distance">Max Booking Distance (km)</label>
                            <input type="number" id="max-booking-distance" step="0.1" min="0">
                            <div class="description">Maximum distance for booking requests</div>
                        </div>
                    </div>
                    <div class="setting-card">
                        <h4>Service Area</h4>
                        <div class="form-group">
                            <label for="service-area-barangays">Service Area Barangays</label>
                            <select id="service-area-barangays" multiple size="8">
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
                            <div class="description">Select the barangays where TriGO services are available</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="settings-section">
                <div class="section-header">
                    <h3><i class="fas fa-cogs"></i> General Settings</h3>
                </div>
                <div class="settings-grid">
                    <div class="setting-card">
                        <h4>System Configuration</h4>
                        <div class="form-group">
                            <label for="system-timezone">System Timezone</label>
                            <select id="system-timezone">
                                <option value="Asia/Manila">Asia/Manila</option>
                                <option value="UTC">UTC</option>
                                <option value="America/New_York">America/New_York</option>
                                <option value="Europe/London">Europe/London</option>
                            </select>
                            <div class="description">System timezone for all timestamps</div>
                        </div>
                        <div class="form-group">
                            <label for="maintenance-mode">Maintenance Mode</label>
                            <select id="maintenance-mode">
                                <option value="0">Disabled</option>
                                <option value="1">Enabled</option>
                            </select>
                            <div class="description">Enable maintenance mode for system updates</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Load settings when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadSettings();
        });

        // Load settings from API
        function loadSettings() {
            fetch('../../src/api/admin/manage_system_settings.php')
                .then(response => response.json())
                .then(data => {
                    if (data.settings) {
                        // Create a map of settings for easy access
                        const settingsMap = {};
                        data.settings.forEach(setting => {
                            settingsMap[setting.setting_key] = setting.setting_value;
                        });
                        
                        // Populate form fields
                        document.getElementById('base-fare').value = settingsMap['base_fare'] || '';
                        document.getElementById('fare-per-km').value = settingsMap['fare_per_km'] || '';
                        document.getElementById('max-booking-distance').value = settingsMap['max_booking_distance'] || '';
                        
                        // Load service area barangays
                        if (settingsMap['service_area_barangays']) {
                            const selectedBarangays = settingsMap['service_area_barangays'].split(',');
                            const selectElement = document.getElementById('service-area-barangays');
                            for (let i = 0; i < selectElement.options.length; i++) {
                                if (selectedBarangays.includes(selectElement.options[i].value)) {
                                    selectElement.options[i].selected = true;
                                }
                            }
                        }
                        // System timezone and maintenance mode would be loaded here if they existed
                    }
                })
                .catch(error => {
                    console.error('Error loading settings:', error);
                    showAlert('Error loading settings', 'error');
                });
        }

        // Save all settings
        function saveAllSettings() {
            // Get selected barangays
            const selectedBarangays = Array.from(document.getElementById('service-area-barangays').selectedOptions)
                .map(option => option.value);
            
            const settings = [
                { setting_key: 'base_fare', setting_value: document.getElementById('base-fare').value },
                { setting_key: 'fare_per_km', setting_value: document.getElementById('fare-per-km').value },
                { setting_key: 'max_booking_distance', setting_value: document.getElementById('max-booking-distance').value },
                { setting_key: 'service_area_barangays', setting_value: selectedBarangays.join(',') }
            ];
            
            fetch('../../src/api/admin/manage_system_settings.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ settings: settings })
            })
            .then(response => response.json())
            .then(data => {
                if (data.message && data.message.includes('successfully')) {
                    showAlert('Settings saved successfully', 'success');
                } else {
                    showAlert(data.message || 'Error saving settings', 'error');
                }
            })
            .catch(error => {
                console.error('Error saving settings:', error);
                showAlert('Error saving settings', 'error');
            });
        }

        // Show alert message
        function showAlert(message, type) {
            const alertDiv = document.getElementById('alert');
            alertDiv.textContent = message;
            alertDiv.className = 'alert alert-' + type;
            alertDiv.style.display = 'block';
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                alertDiv.style.display = 'none';
            }, 5000);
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