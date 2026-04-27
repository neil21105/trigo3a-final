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
    <title>Reports - TriGO Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .report-types {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .report-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-color: #667eea;
        }

        .report-card.active {
            border-color: #667eea;
            background: #f0f4ff;
        }

        .report-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }

        .report-icon.blue {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .report-icon.green {
            background: rgba(46, 204, 113, 0.1);
            color: #2ecc71;
        }

        .report-icon.orange {
            background: rgba(243, 156, 18, 0.1);
            color: #f39c12;
        }

        .report-icon.red {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
        }

        .report-icon.purple {
            background: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
        }

        .report-card h3 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #333;
        }

        .report-card p {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }

        .report-filters {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            display: none;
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
            margin-top: 15px;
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

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-success {
            background: #2ecc71;
            color: white;
        }

        .btn-success:hover {
            background: #27ae60;
        }

        .report-content {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: none;
        }

        .chart-container {
            height: 400px;
            margin-bottom: 30px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 600;
            color: #667eea;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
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

        .export-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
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

            .report-types {
                grid-template-columns: 1fr;
            }

            .stats-grid {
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
                <li><a href="system_settings.php"><i class="fas fa-cog"></i> System Settings</a></li>
                <li><a href="reports.php" class="active"><i class="fas fa-file-alt"></i> Reports</a></li>
                <li><a href="generate_chairman_codes.php"><i class="fas fa-key"></i> Chairman Codes</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-title">
                <h2>Reports & Analytics</h2>
            </div>

            <div class="report-types">
                <div class="report-card" onclick="selectReportType('trip_statistics')">
                    <div class="report-icon blue">
                        <i class="fas fa-route"></i>
                    </div>
                    <h3>Trip Statistics</h3>
                    <p>Overview of all trips, including counts, revenue, and trends over time.</p>
                </div>

                <div class="report-card" onclick="selectReportType('toda_performance')">
                    <div class="report-icon green">
                        <i class="fas fa-building"></i>
                    </div>
                    <h3>TODA Performance</h3>
                    <p>Performance metrics for each TODA, including trips and revenue.</p>
                </div>

                <div class="report-card" onclick="selectReportType('driver_performance')">
                    <div class="report-icon orange">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h3>Driver Performance</h3>
                    <p>Individual driver performance metrics, ratings, and earnings.</p>
                </div>

                <div class="report-card" onclick="selectReportType('complaints_by_category')">
                    <div class="report-icon red">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3>Complaints Report</h3>
                    <p>Complaints categorized by type and frequency.</p>
                </div>

                <div class="report-card" onclick="selectReportType('revenue_report')">
                    <div class="report-icon purple">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>Revenue Report</h3>
                    <p>Daily, weekly, and monthly revenue analysis.</p>
                </div>
            </div>

            <div class="report-filters" id="report-filters">
                <h3>Report Filters</h3>
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="date-from">From Date</label>
                        <input type="date" id="date-from">
                    </div>
                    <div class="filter-group">
                        <label for="date-to">To Date</label>
                        <input type="date" id="date-to">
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
                    <button class="btn btn-primary" onclick="generateReport()">
                        <i class="fas fa-chart-bar"></i> Generate Report
                    </button>
                    <button class="btn btn-secondary" onclick="resetFilters()">
                        <i class="fas fa-undo"></i> Reset Filters
                    </button>
                </div>
            </div>

            <div class="report-content" id="report-content">
                <div class="export-buttons">
                    <button class="btn btn-success" onclick="exportReport('pdf')">
                        <i class="fas fa-file-pdf"></i> Export to PDF
                    </button>
                    <button class="btn btn-primary" onclick="exportReport('excel')">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </button>
                </div>
                <div id="report-data">
                    <!-- Report data will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentReportType = null;
        let chartInstance = null;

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

        // Select report type
        function selectReportType(type) {
            currentReportType = type;
            
            // Update active state for report cards
            document.querySelectorAll('.report-card').forEach(card => {
                card.classList.remove('active');
            });
            event.currentTarget.classList.add('active');
            
            // Show filters
            document.getElementById('report-filters').style.display = 'block';
            
            // Hide report content
            document.getElementById('report-content').style.display = 'none';
            
            // Reset filters
            resetFilters();
        }

        // Generate report
        function generateReport() {
            if (!currentReportType) {
                alert('Please select a report type first');
                return;
            }
            
            const dateFrom = document.getElementById('date-from').value;
            const dateTo = document.getElementById('date-to').value;
            const toda = document.getElementById('toda-filter').value;
            
            // Show loading state
            document.getElementById('report-content').style.display = 'block';
            document.getElementById('report-data').innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 48px; margin-bottom: 15px;"></i><p>Generating report...</p></div>';
            
            let url = `../../src/api/admin/generate_reports.php?type=${currentReportType}`;
            const params = new URLSearchParams();
            
            if (dateFrom) params.append('date_from', dateFrom);
            if (dateTo) params.append('date_to', dateTo);
            if (toda) params.append('toda_id', toda);
            
            if (params.toString()) {
                url += '&' + params.toString();
            }
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    displayReport(data);
                })
                .catch(error => {
                    console.error('Error generating report:', error);
                    document.getElementById('report-data').innerHTML = '<div style="text-align: center; padding: 40px; color: #e74c3c;"><i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i><p>Error generating report</p></div>';
                });
        }

        // Display report
        function displayReport(data) {
            const reportData = document.getElementById('report-data');
            
            switch (currentReportType) {
                case 'trip_statistics':
                    displayTripStatistics(data);
                    break;
                case 'toda_performance':
                    displayTODAPerformance(data);
                    break;
                case 'driver_performance':
                    displayDriverPerformance(data);
                    break;
                case 'complaints_by_category':
                    displayComplaintsReport(data);
                    break;
                case 'revenue_report':
                    displayRevenueReport(data);
                    break;
                default:
                    reportData.innerHTML = '<p>Unknown report type</p>';
            }
        }

        // Display trip statistics
        function displayTripStatistics(data) {
            const reportData = document.getElementById('report-data');
            
            if (!data.statistics) {
                reportData.innerHTML = '<p>No data available</p>';
                return;
            }
            
            const stats = data.statistics;
            
            reportData.innerHTML = `
                <h3>Trip Statistics Report</h3>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value">${stats.overview?.total_trips || 0}</div>
                        <div class="stat-label">Total Trips</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">₱${parseFloat(stats.overview?.total_revenue || 0).toFixed(2)}</div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">₱${parseFloat(stats.overview?.average_fare || 0).toFixed(2)}</div>
                        <div class="stat-label">Average Fare</div>
                    </div>
                </div>
                
                <div class="chart-container">
                    <canvas id="tripChart"></canvas>
                </div>
                
                <h4>Trip Status Distribution</h4>
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            `;
            
            // Create charts
            createTripChart(stats.by_date || []);
            createStatusChart(stats.by_status || []);
        }

        // Create trip chart
        function createTripChart(data) {
            const ctx = document.getElementById('tripChart').getContext('2d');
            
            // Destroy existing chart if it exists
            if (chartInstance) {
                chartInstance.destroy();
            }
            
            chartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.map(item => item.date),
                    datasets: [{
                        label: 'Number of Trips',
                        data: data.map(item => item.count),
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Trips'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Date'
                            }
                        }
                    }
                }
            });
        }

        // Create status chart
        function createStatusChart(data) {
            const ctx = document.getElementById('statusChart').getContext('2d');
            
            const statusColors = {
                'completed': '#2ecc71',
                'cancelled': '#e74c3c',
                'pending': '#f39c12',
                'accepted': '#3498db',
                'in_progress': '#9b59b6'
            };
            
            const labels = data.map(item => item.status.charAt(0).toUpperCase() + item.status.slice(1));
            const counts = data.map(item => item.count);
            const backgroundColors = data.map(item => statusColors[item.status] || '#95a5a6');
            
            // Destroy existing chart if it exists
            if (chartInstance) {
                chartInstance.destroy();
            }
            
            chartInstance = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: counts,
                        backgroundColor: backgroundColors,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right'
                        }
                    }
                }
            });
        }

        // Display TODA performance
        function displayTODAPerformance(data) {
            const reportData = document.getElementById('report-data');
            
            if (!data.performance || data.performance.length === 0) {
                reportData.innerHTML = '<p>No data available</p>';
                return;
            }
            
            let tableHtml = `
                <h3>TODA Performance Report</h3>
                <table>
                    <thead>
                        <tr>
                            <th>TODA Name</th>
                            <th>Total Trips</th>
                            <th>Total Revenue</th>
                            <th>Average Fare</th>
                            <th>Average Rating</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            data.performance.forEach(toda => {
                tableHtml += `
                    <tr>
                        <td>${toda.toda_name || 'N/A'}</td>
                        <td>${toda.total_trips || 0}</td>
                        <td>₱${parseFloat(toda.total_revenue || 0).toFixed(2)}</td>
                        <td>₱${parseFloat(toda.average_fare || 0).toFixed(2)}</td>
                        <td>${parseFloat(toda.average_rating || 0).toFixed(2)}</td>
                    </tr>
                `;
            });
            
            tableHtml += `
                    </tbody>
                </table>
            `;
            
            reportData.innerHTML = tableHtml;
        }

        // Display driver performance
        function displayDriverPerformance(data) {
            const reportData = document.getElementById('report-data');
            
            if (!data.performance || data.performance.length === 0) {
                reportData.innerHTML = '<p>No data available</p>';
                return;
            }
            
            let tableHtml = `
                <h3>Driver Performance Report</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Driver Name</th>
                            <th>Total Trips</th>
                            <th>Total Earnings</th>
                            <th>Average Rating</th>
                            <th>Total Ratings</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            data.performance.forEach(driver => {
                tableHtml += `
                    <tr>
                        <td>${driver.driver_name || 'N/A'}</td>
                        <td>${driver.total_trips || 0}</td>
                        <td>₱${parseFloat(driver.total_earnings || 0).toFixed(2)}</td>
                        <td>${parseFloat(driver.average_rating || 0).toFixed(2)}</td>
                        <td>${driver.total_ratings || 0}</td>
                    </tr>
                `;
            });
            
            tableHtml += `
                    </tbody>
                </table>
            `;
            
            reportData.innerHTML = tableHtml;
        }

        // Display complaints report
        function displayComplaintsReport(data) {
            const reportData = document.getElementById('report-data');
            
            if (!data.complaints || data.complaints.length === 0) {
                reportData.innerHTML = '<p>No data available</p>';
                return;
            }
            
            let tableHtml = `
                <h3>Complaints Report</h3>
                <div class="chart-container">
                    <canvas id="complaintsChart"></canvas>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Complaint Category</th>
                            <th>Number of Complaints</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            data.complaints.forEach(complaint => {
                tableHtml += `
                    <tr>
                        <td>${complaint.category || 'N/A'}</td>
                        <td>${complaint.count || 0}</td>
                    </tr>
                `;
            });
            
            tableHtml += `
                    </tbody>
                </table>
            `;
            
            reportData.innerHTML = tableHtml;
            
            // Create complaints chart
            createComplaintsChart(data.complaints);
        }

        // Create complaints chart
        function createComplaintsChart(data) {
            const ctx = document.getElementById('complaintsChart').getContext('2d');
            
            const labels = data.map(item => item.category);
            const counts = data.map(item => item.count);
            
            // Destroy existing chart if it exists
            if (chartInstance) {
                chartInstance.destroy();
            }
            
            chartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Number of Complaints',
                        data: counts,
                        backgroundColor: '#e74c3c',
                        borderColor: '#c0392b',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Complaints'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Complaint Category'
                            }
                        }
                    }
                }
            });
        }

        // Display revenue report
        function displayRevenueReport(data) {
            const reportData = document.getElementById('report-data');
            
            if (!data.report) {
                reportData.innerHTML = '<p>No data available</p>';
                return;
            }
            
            const report = data.report;
            
            reportData.innerHTML = `
                <h3>Revenue Report</h3>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value">₱${parseFloat(report.total_revenue || 0).toFixed(2)}</div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">${report.total_trips || 0}</div>
                        <div class="stat-label">Total Trips</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">₱${(parseFloat(report.total_revenue || 0) / (report.total_trips || 1)).toFixed(2)}</div>
                        <div class="stat-label">Avg Revenue per Trip</div>
                    </div>
                </div>
                
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
                
                <h4>Daily Revenue Details</h4>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Daily Revenue</th>
                            <th>Daily Trips</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            if (report.daily_data && report.daily_data.length > 0) {
                report.daily_data.forEach(day => {
                    reportData.innerHTML += `
                        <tr>
                            <td>${day.date || 'N/A'}</td>
                            <td>₱${parseFloat(day.daily_revenue || 0).toFixed(2)}</td>
                            <td>${day.daily_trips || 0}</td>
                        </tr>
                    `;
                });
            }
            
            reportData.innerHTML += `
                    </tbody>
                </table>
            `;
            
            // Create revenue chart
            createRevenueChart(report.daily_data || []);
        }

        // Create revenue chart
        function createRevenueChart(data) {
            const ctx = document.getElementById('revenueChart').getContext('2d');
            
            // Destroy existing chart if it exists
            if (chartInstance) {
                chartInstance.destroy();
            }
            
            chartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.map(item => item.date),
                    datasets: [{
                        label: 'Daily Revenue',
                        data: data.map(item => item.daily_revenue),
                        borderColor: '#2ecc71',
                        backgroundColor: 'rgba(46, 204, 113, 0.1)',
                        fill: true,
                        tension: 0.4
                    }, {
                        label: 'Daily Trips',
                        data: data.map(item => item.daily_trips),
                        borderColor: '#3498db',
                        backgroundColor: 'rgba(52, 152, 219, 0.1)',
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y1'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Revenue (₱)'
                            }
                        },
                        y1: {
                            beginAtZero: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Number of Trips'
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Date'
                            }
                        }
                    }
                }
            });
        }

        // Reset filters
        function resetFilters() {
            document.getElementById('date-from').value = '';
            document.getElementById('date-to').value = '';
            document.getElementById('toda-filter').value = '';
        }

        // Export report
        function exportReport(format) {
            if (!currentReportType) {
                alert('Please generate a report first');
                return;
            }
            
            alert(`Exporting report as ${format.toUpperCase()}. In a real implementation, this would download the report file.`);
            
            // In a real implementation, this would make an API call to generate and download the report
            // fetch(`../../src/api/admin/export_report.php?type=${currentReportType}&format=${format}`)
            //     .then(response => response.blob())
            //     .then(blob => {
            //         const url = window.URL.createObjectURL(blob);
            //         const a = document.createElement('a');
            //         a.href = url;
            //         a.download = `report.${format}`;
            //         document.body.appendChild(a);
            //         a.click();
            //         window.URL.revokeObjectURL(url);
            //         document.body.removeChild(a);
            //     });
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
            loadTODAs();
        });
    </script>
</body>
</html>