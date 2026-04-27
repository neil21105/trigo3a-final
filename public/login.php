<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TriGO</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <script>
        // Global callback for Google Sign-In
        function handleCredentialResponse(response) {
            console.log('=== Google Sign-In Callback Fired ===');
            
            if (!response || !response.credential) {
                console.error('No credential received');
                return;
            }
            
            try {
                // Decode JWT token
                const base64Url = response.credential.split('.')[1];
                const base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
                const jsonPayload = decodeURIComponent(
                    atob(base64)
                        .split('')
                        .map((c) => '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2))
                        .join('')
                );
                const payload = JSON.parse(jsonPayload);
                const email = payload.email;
                
                console.log('Email from Google:', email);
                loginWithGoogle(email);
            } catch(e) {
                console.error('JWT decode error:', e);
            }
        }
        
        // Make callback global
        window.handleCredentialResponse = handleCredentialResponse;
        
        function loginWithGoogle(email) {
            console.log('Logging in with email:', email);
            console.log('Calling API: ../src/api/google_auth.php');
            
            fetch('../src/api/google_auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email })
            })
            .then(res => {
                console.log('API response status:', res.status);
                return res.json();
            })
            .then(data => {
                console.log('API response data:', data);
                
                if (data.redirect_url) {
                    console.log('SUCCESS! Redirecting to:', data.redirect_url);
                    window.location.href = data.redirect_url;
                } else if (data.message) {
                    console.log('Error message:', data.message);
                    showModal(data.message, false);
                } else {
                    showModal('Login failed', false);
                }
            })
            .catch(err => {
                console.error('Fetch error:', err);
                showModal('Network error: ' + err.message, false);
            });
        }
        
        window.onload = function() {
            console.log('=== Page loaded, initializing Google ===');
            try {
                if (typeof google !== 'undefined') {
                    console.log('Google API found, initializing...');
                    google.accounts.id.initialize({
                        client_id: '253800946290-l668mlv74rbtuvd7ta9tnm3pclbif56u.apps.googleusercontent.com',
                        callback: handleCredentialResponse
                    });
                    
                    console.log('Rendering Google button...');
                    const buttonDiv = document.getElementById('googleSignInButton');
                    if (buttonDiv) {
                        google.accounts.id.renderButton(buttonDiv, {
                            theme: 'outline',
                            size: 'large',
                            width: '280'
                        });
                        console.log('Button rendered successfully');
                    }
                } else {
                    console.log('Google API not available');
                }
            } catch(e) {
                console.error('Init error:', e);
            }
        };
    </script>
</head>
<body class="login-body">
    <!-- Animated Background -->
    <div class="animated-background">
        <div class="dot dot-1"></div>
        <div class="dot dot-2"></div>
        <div class="dot dot-3"></div>
        <div class="dot dot-4"></div>
        <div class="dot dot-5"></div>
        <div class="dot dot-6"></div>
        <div class="dot dot-7"></div>
        <div class="dot dot-8"></div>
    </div>

    <!-- Header with Logo and Back to Home Button -->
    <header class="login-header">
        <div class="header-container">
            <a href="index.php" class="logo-container">
                <img src="assets/img/whitelogo.png" alt="TriGO Logo" class="logo-img">
                <span class="logo-text"><span class="logo-go">Tri</span>GO</span>
            </a>
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
        </div>
    </header>

    <!-- Main Login Container -->
    <div class="login-container">
        <!-- Text Panel (Left) -->
        <div class="text-panel">
            <div class="text-wrapper">
                <div class="logo-container-large">
                    <img src="assets/img/whitelogo.png" alt="TriGO Logo" class="logo-img-large">
                    <div class="logo-text-large"><span class="logo-go">Tri</span>GO</div>
                </div>
                <h2 class="role-title">Welcome to TriGo</h2>
                <div class="role-description">
                    <p>Your community ride-sharing app. Fast, reliable, and easy to use — anytime, anywhere.</p>
                </div>
            </div>
        </div>

        <!-- Login Form Panel (Right) -->
        <div class="login-form-panel">
            <div class="form-container">
                <h1 class="form-title">Welcome Back</h1>
                <p class="form-subtitle">Sign in to your account</p>

                <form class="login-form">
                    <div class="form-group">
                        <label for="role">I am a:</label>
                        <select id="role" name="role" required>
                            <option value="">Select your role</option>
                            <option value="driver">Driver</option>
                            <option value="passenger">Passenger</option>
                            <option value="chairman">Chairman</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required placeholder="your@email.com">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required placeholder="••••••••">
                    </div>

                    <div class="form-group">
                        <div class="remember-forgot">
                            <label class="checkbox-container">
                                <input type="checkbox" id="remember" name="remember">
                                <span class="checkmark"></span>
                                Remember me
                            </label>
                            <a href="#" class="forgot-password">Forgot?</a>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary login-btn">Sign In</button>

                    <div class="divider">
                        <span>or</span>
                    </div>

                    <div id="googleSignInButton" style="display: flex; justify-content: center; margin: 10px 0;"></div>

                    <div class="form-footer">
                        <p>No account? <a href="register.php">Sign Up</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Create modal element
        function createModal() {
            const modal = document.createElement('div');
            modal.id = 'loginModal';
            modal.innerHTML = `
                <div class="modal-overlay">
                    <div class="modal-container">
                        <div class="modal-header">
                            <h3 id="modalTitle">Login Status</h3>
                            <span class="modal-close">&times;</span>
                        </div>
                        <div class="modal-body">
                            <p id="modalMessage"></p>
                        </div>
                        <div class="modal-footer">
                            <button id="modalOkBtn" class="btn btn-primary">OK</button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            
            // Add event listeners for closing modal
            modal.querySelector('.modal-close').addEventListener('click', closeModal);
            modal.querySelector('#modalOkBtn').addEventListener('click', closeModal);
            modal.querySelector('.modal-overlay').addEventListener('click', function(e) {
                if (e.target === this) closeModal();
            });
        }

        // Show modal with message
        function showModal(message, isSuccess = false) {
            const modal = document.getElementById('loginModal');
            const modalMessage = document.getElementById('modalMessage');
            const modalTitle = document.getElementById('modalTitle');
            
            modalMessage.textContent = message;
            modalTitle.textContent = isSuccess ? 'Success!' : 'Login Status';
            
            if (isSuccess) {
                modalTitle.style.color = '#2ecc71';
            } else {
                modalTitle.style.color = '#e74c3c';
            }
            
            modal.style.display = 'block';
        }

        // Close modal
        function closeModal() {
            const modal = document.getElementById('loginModal');
            modal.style.display = 'none';
        }
        
        // Form validation and submission
        document.querySelector('.login-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Get form data
            const formData = new FormData(this);
            
            const email = (formData.get('email') || '').trim();
            const password = (formData.get('password') || '').trim();
            const role = (formData.get('role') || '').trim();
            
            // Prepare login data for API
            const loginData = {
                email,
                password,
                role
            };
            
            // Validate required fields
            if (!loginData.email || !loginData.password || !loginData.role) {
                showModal('Please fill in all fields.', false);
                return;
            }
            
            // Send login data to API
            fetch('../src/api/login.php', {
                method: 'POST',
                body: JSON.stringify(loginData),
                headers: {
                    'Content-Type': 'application/json'
                }
            })
            .then(response => {
                // Always attempt to parse JSON
                return response.json().then(data => ({ ok: response.ok, status: response.status, data }));
            })
            .then(result => {
                const { ok, data } = result;
                if (!ok) {
                    // Show API-provided error details when available
                    showModal(data && data.message ? data.message : 'Invalid email, password, or role.', false);
                    return;
                }
                if (data && data.message) {
                    showModal(data.message, true);
                    // Redirect to role-specific homepage after successful login with a delay
                    setTimeout(() => {
                        // Redirect to the appropriate homepage based on role
                        if (data.redirect_url) {
                            window.location.href = data.redirect_url;
                        } else {
                            window.location.href = 'index.php';
                        }
                    }, 1500);
                }
            })
            .catch(error => {
                console.error('Login Error:', error);
                showModal('An unexpected error occurred during login. Please try again.', false);
            });
        });
        
        // Create modal when page loads
        document.addEventListener('DOMContentLoaded', function() {
            createModal();
        });
    </script>

    <style>
        /* Login Page Specific Styles */
        .login-body {
            background: #e8f8f5;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
            position: relative;
            overflow-x: hidden;
            overflow-y: auto;
        }

        /* Animated Background */
        .animated-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .dot {
            position: absolute;
            background-color: #2ecc71;
            border-radius: 50%;
            opacity: 0.3;
            animation: float 15s infinite linear;
        }

        .dot-1 {
            width: 20px;
            height: 20px;
            top: 10%;
            left: 20%;
            animation-duration: 20s;
        }

        .dot-2 {
            width: 30px;
            height: 30px;
            top: 70%;
            left: 10%;
            animation-duration: 25s;
            animation-delay: 2s;
        }

        .dot-3 {
            width: 15px;
            height: 15px;
            top: 40%;
            left: 80%;
            animation-duration: 18s;
            animation-delay: 1s;
        }

        .dot-4 {
            width: 25px;
            height: 25px;
            top: 80%;
            left: 70%;
            animation-duration: 22s;
            animation-delay: 3s;
        }

        .dot-5 {
            width: 18px;
            height: 18px;
            top: 20%;
            left: 50%;
            animation-duration: 19s;
        }

        .dot-6 {
            width: 22px;
            height: 22px;
            top: 60%;
            left: 40%;
            animation-duration: 24s;
            animation-delay: 1.5s;
        }

        .dot-7 {
            width: 16px;
            height: 16px;
            top: 30%;
            left: 90%;
            animation-duration: 21s;
            animation-delay: 0.5s;
        }

        .dot-8 {
            width: 28px;
            height: 28px;
            top: 50%;
            left: 5%;
            animation-duration: 23s;
            animation-delay: 2.5s;
        }

        @keyframes float {
            0% {
                transform: translate(0, 0) rotate(0deg);
            }
            25% {
                transform: translate(20px, 40px) rotate(90deg);
            }
            50% {
                transform: translate(40px, 0) rotate(180deg);
            }
            75% {
                transform: translate(20px, -40px) rotate(270deg);
            }
            100% {
                transform: translate(0, 0) rotate(360deg);
            }
        }

        /* Header Styles */
        .login-header {
            background-color: rgba(46, 204, 113, 0.9);
            padding: 0.8rem 0;
            position: relative;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(46, 204, 113, 0.3);
        }

        .header-container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-secondary {
            background-color: #16a085;
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.8rem;
        }

        .btn-secondary:hover {
            background-color: #138a72;
            transform: translateY(-2px);
        }

        /* Login Container */
        .login-container {
            display: flex;
            max-width: 700px;
            margin: 1rem auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            min-height: 35vh;
            margin-top: 1rem;
            margin-bottom: 1rem;
        }

        /* Text Panel */
        .text-panel {
            flex: 1;
            background: linear-gradient(135deg, #2ecc71 0%, #1abc9c 100%);
            padding: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .text-wrapper {
            width: 100%;
            text-align: center;
        }

        .logo-container-large {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.8rem;
        }

        .logo-img-large {
            height: 80px;
            margin-bottom: 8px;
            filter: brightness(0) invert(1);
        }

        .logo-text-large {
            font-size: 1.8rem;
            font-weight: 700;
            color: white;
        }

        .logo-go {
            color: #16a085;
        }

        .role-title {
            font-size: 1.3rem;
            margin-bottom: 0.6rem;
            font-weight: 700;
        }

        .role-description p {
            font-size: 0.85rem;
            margin-bottom: 0;
            line-height: 1.4;
        }

        /* Login Form Panel */
        .login-form-panel {
            flex: 1;
            padding: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .form-container {
            width: 100%;
            max-width: 220px;
        }

        .form-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.2rem;
            color: #2c3e50;
            text-align: center;
        }

        .form-subtitle {
            font-size: 0.7rem;
            color: #7f8c8d;
            margin-bottom: 0.7rem;
            text-align: center;
        }

        .form-group {
            margin-bottom: 0.6rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.2rem;
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.7rem;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 0.4rem;
            border: 1px solid #bdc3c7;
            border-radius: 5px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.7rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #2ecc71;
            box-shadow: 0 0 0 2px rgba(46, 204, 113, 0.15);
        }

        .form-group input::placeholder {
            color: #bdc3c7;
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.65rem;
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            cursor: pointer;
            color: #7f8c8d;
        }

        .checkbox-container input {
            width: auto;
            margin-right: 0.3rem;
        }

        .forgot-password {
            color: #2ecc71;
            text-decoration: none;
            font-weight: 600;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .login-btn {
            width: 100%;
            padding: 0.4rem;
            background-color: #2ecc71;
            color: white;
            border: none;
            border-radius: 5px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 0.2rem;
        }

        .login-btn:hover {
            background-color: #27ae60;
            box-shadow: 0 3px 8px rgba(46, 204, 113, 0.3);
        }

        .divider {
            text-align: center;
            margin: 0.6rem 0;
            position: relative;
            font-size: 0.7rem;
            color: #7f8c8d;
        }

        .divider span {
            background: white;
            padding: 0 0.5rem;
            position: relative;
            z-index: 1;
        }

        .divider:before {
            content: "";
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #bdc3c7;
            z-index: 0;
        }

        .btn-google {
            width: 100%;
            padding: 0.4rem;
            background-color: white;
            color: #7f8c8d;
            border: 1px solid #bdc3c7;
            border-radius: 5px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.3rem;
        }

        .btn-google:hover {
            background-color: #f8f9fa;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
        }

        .google-icon {
            background: linear-gradient(45deg, #4285F4, #EA4335, #FBBC05, #34A853);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: bold;
        }

        .form-footer {
            text-align: center;
            margin-top: 0.7rem;
            font-size: 0.7rem;
        }

        .form-footer a {
            color: #2ecc71;
            text-decoration: none;
            font-weight: 600;
        }

        .form-footer a:hover {
            text-decoration: underline;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .login-container {
                flex-direction: column;
                margin: 0.8rem;
                max-width: 90%;
            }

            .text-panel, .login-form-panel {
                width: 100%;
            }

            .text-panel {
                padding: 0.8rem;
            }

            .login-form-panel {
                padding: 0.8rem;
            }

            .form-container {
                max-width: 100%;
            }

            .role-title {
                font-size: 1.2rem;
            }

            .role-description p {
                font-size: 0.75rem;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 0.5rem;
            }

            .form-title {
                font-size: 1rem;
            }

            .login-container {
                margin: 0.5rem;
                margin-top: 1rem;
                margin-bottom: 1rem;
            }
        }

        @media (max-width: 480px) {
            .login-container {
                margin: 0.3rem;
                border-radius: 8px;
                margin-top: 1rem;
                margin-bottom: 1rem;
            }

            .text-panel, .login-form-panel {
                padding: 0.6rem;
            }

            .role-title {
                font-size: 1.1rem;
            }

            .role-description p {
                font-size: 0.7rem;
            }
        }

        /* Modal Styles */
        #loginModal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
            font-family: 'Poppins', sans-serif;
        }

        .modal-overlay {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .modal-container {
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

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            color: #2c3e50;
            font-size: 1.2rem;
        }

        .modal-close {
            color: #aaa;
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }

        .modal-close:hover {
            color: #2c3e50;
        }

        .modal-body {
            padding: 20px;
        }

        .modal-body p {
            margin: 0;
            color: #34495e;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #eee;
            text-align: right;
        }

        .btn-primary {
            background-color: #2ecc71;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: background-color 0.3s;
        }

        .btn-primary:hover {
            background-color: #27ae60;
        }
    </style>
</body>
</html>