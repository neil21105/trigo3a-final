<?php
// Test page for modern location alert popup
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Modern Location Alert Popup</title>
    <style>
        :root {
            --primary-green: #2ecc71;
            --primary-green-dark: #27ae60;
            --white: #ffffff;
            --gray-light: #f1f5f9;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        h1 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
        }

        .test-section {
            margin: 25px 0;
            padding: 20px;
            border: 1px solid #e1e8ed;
            border-radius: 8px;
            background-color: #f8f9fa;
        }

        .test-button {
            background: var(--primary-green);
            color: var(--white);
            border: none;
            padding: 12px 25px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-block;
            margin: 10px;
        }

        .test-button:hover {
            background: var(--primary-green-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .result {
            margin-top: 20px;
            padding: 15px;
            border-radius: 5px;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
            animation: fadeIn 0.3s ease-out;
        }

        .modal-content {
            background: linear-gradient(135deg, #1f9e62 0%, #2ecc71 100%);
            color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 400px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            position: relative;
            overflow: hidden;
            animation: slideIn 0.3s ease-out;
            text-align: center;
        }

        .modal-header {
            background: rgba(0,0,0,0.2);
            padding: 20px;
        }

        .modal-header h2 {
            margin: 0;
            color: white;
            font-weight: 600;
        }

        .modal-body {
            padding: 30px 20px;
            background: white;
            color: #333;
        }

        .alert-icon {
            font-size: 3rem;
            margin-bottom: 20px;
        }

        #location-alert-message {
            font-size: 1.1rem;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        #location-alert-close {
            background: var(--primary-green);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        #location-alert-close:hover {
            background: var(--primary-green-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideIn {
            from { 
                opacity: 0;
                transform: translateY(-50px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Modern Location Alert Popup Test</h1>
        <p>This page tests the new modern popup for location alerts.</p>
        
        <div class="test-section">
            <h2>Test Location Alert Modal</h2>
            <p>Click the button below to test the modern location alert popup:</p>
            
            <button class="test-button" onclick="showTestAlert()">Show Location Alert</button>
            
            <div id="test-result" style="margin-top: 20px;"></div>
        </div>
    </div>

    <!-- Location Alert Modal -->
    <div id="location-alert-modal" class="modal">
        <div class="modal-content location-alert-modal">
            <div class="modal-header">
                <h2>Location Alert</h2>
            </div>
            <div class="modal-body">
                <div class="alert-icon">⚠️</div>
                <p id="location-alert-message">Location is non-serviceable. Please choose a location within Mamburao.</p>
                <button id="location-alert-close" class="btn btn-primary">OK</button>
            </div>
        </div>
    </div>

    <script>
        // Location Alert Modal Functions
        function showLocationAlert() {
            const modal = document.getElementById('location-alert-modal');
            modal.style.display = 'block';
        }
        
        function hideLocationAlert() {
            const modal = document.getElementById('location-alert-modal');
            modal.style.display = 'none';
        }
        
        // Close modal when close button is clicked
        document.getElementById('location-alert-close').addEventListener('click', hideLocationAlert);
        
        // Close modal when clicking outside
        document.getElementById('location-alert-modal').addEventListener('click', function(event) {
            if (event.target === this) {
                hideLocationAlert();
            }
        });
        
        // Test function
        function showTestAlert() {
            showLocationAlert();
            document.getElementById('test-result').innerHTML = '<div class="result success">✅ Modern popup displayed successfully!</div>';
        }
    </script>
</body>
</html>