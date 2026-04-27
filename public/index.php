<?php
// This is a simple PHP file that serves as the main landing page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TriGO - Book a Tricycle Instantly</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        #homepage-map {
            width: 100%;
            height: 300px;
            border-radius: 12px;
            background: #e3e9ef;
            z-index: 1;
        }
        .map-preview {
            position: relative;
            width: 100%;
            height: 300px;
            border-radius: 12px;
            overflow: hidden;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container nav-content">
            <a href="#home" class="logo-container">
                <img src="assets/img/whitelogo.png" alt="TriGO Logo" class="logo-img">
                <span class="logo-text"><span class="logo-go">Tri</span>GO</span>
            </a>
            <ul class="nav-menu" id="navMenu">
                <li><a href="#home">Home</a></li>
                <li><a href="#features">Features</a></li>
                <li><a href="#how-it-works">How It Works</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="login.php" class="btn-nav">Sign In</a></li>
                <li><a href="register.php" class="btn-nav">Sign Up</a></li>
            </ul>
            <button class="mobile-menu-toggle" id="mobileMenuToggle">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="container">
            <div class="hero-content">
                <div class="hero-text">
                    <h1 class="hero-title">Book a Tricycle Instantly with <span class="highlight">TriGO</span></h1>
                    <p class="hero-subtitle">
                        No more waiting on the roadside. Book a tricycle instantly with just a few taps. Safe, reliable, and convenient rides for your community.
                    </p>
                    <div class="hero-buttons">
                        <a href="register.php" class="btn btn-primary">Get Started</a>
                        <a href="#how-it-works" class="btn btn-secondary">Learn More</a>
                    </div>
                    <div class="hero-stats">
                        <div class="stat-item">
                            <div class="stat-number">1500+</div>
                            <div class="stat-label">Active Users</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">5000+</div>
                            <div class="stat-label">Rides Completed</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">4.8★</div>
                            <div class="stat-label">User Rating</div>
                        </div>
                    </div>
                </div>
                <div class="hero-image">
                    <div class="phone-mockup">
                        <div class="phone-screen">
                            <div class="app-preview">
                                <!-- Add map preview here -->
                                <div class="map-preview">
                                    <div id="homepage-map" style="width: 100%; height: 300px; border-radius: 12px; background: #e3e9ef;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="hero-wave">
            <svg viewBox="0 0 1440 320" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,165.3C1248,149,1344,107,1392,85.3L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z" fill="#2ecc71" fill-opacity="0.1"/>
            </svg>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Why Choose <span class="logo-go">Tri</span>GO?</h2>
                <p class="section-subtitle">Designed for your community</p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">🚕</div>
                    <h3 class="feature-title">Tricycle Ride Booking</h3>
                    <p class="feature-description">Book a tricycle instantly with just a few taps — no need to wait along the street.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📍</div>
                    <h3 class="feature-title">Real-Time Tracking</h3>
                    <p class="feature-description">Track your tricycle on the map while it's on the way, powered by GIS mapping.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">💰</div>
                    <h3 class="feature-title">Transparent Destination Rates</h3>
                    <p class="feature-description">View fixed ride rates for each destination — no guessing and no overcharging.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">💵</div>
                    <h3 class="feature-title">Cash Payment</h3>
                    <p class="feature-description">Simple and convenient: pay directly in cash upon arrival.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">⭐</div>
                    <h3 class="feature-title">Driver Ratings & Reviews</h3>
                    <p class="feature-description">Rate drivers after every ride to help maintain service quality.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🎯</div>
                    <h3 class="feature-title">Location-Based Matching</h3>
                    <p class="feature-description">The nearest available driver receives the request for faster response time.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works" id="how-it-works">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">How <span class="logo-go">Tri</span>GO Works</h2>
                <p class="section-subtitle">Get started in three simple steps</p>
            </div>
            <div class="steps-container">
                <div class="step-card">
                    <div class="step-number">1</div>
                    <div class="step-icon">📱</div>
                    <h3 class="step-title">Sign Up</h3>
                    <p class="step-description">Create your account and choose your role - tricycle driver or commuter.</p>
                </div>
                <div class="step-connector"></div>
                <div class="step-card">
                    <div class="step-number">2</div>
                    <div class="step-icon">🎯</div>
                    <h3 class="step-title">Book a Ride</h3>
                    <p class="step-description">Enter your destination and see the transparent rate. The nearest driver will receive your request.</p>
                </div>
                <div class="step-connector"></div>
                <div class="step-card">
                    <div class="step-number">3</div>
                    <div class="step-icon">🚕</div>
                    <h3 class="step-title">Track & Pay</h3>
                    <p class="step-description">Track your tricycle in real-time, ride safely, and pay in cash upon arrival.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- About Us Section -->
    <section class="about-section" id="about">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">About <span class="logo-go">Tri</span>GO</h2>
                <p class="section-subtitle">Making transportation in your community more organized, safe, and convenient</p>
            </div>
            <div class="about-content">
                <div class="about-text">
                    <p class="about-paragraph">
                        <strong>TriGO</strong> is a locally-focused ride booking application designed especially for communities. Our goal is to make everyday commuting easier, safer, and more reliable. Instead of waiting on the roadside for a tricycle, users can book a ride instantly through the app.
                    </p>
                    <p class="about-paragraph">
                        The app displays fair and transparent rates based on destination, so passengers know exactly how much to pay — no surprises. All rides are paid in cash, keeping the system simple and accessible.
                    </p>
                    <p class="about-paragraph">
                        To ensure a comfortable and trustworthy riding experience, TriGO includes real-time tracking powered by GIS mapping, allowing passengers to see their driver's location as they approach. After each trip, passengers can rate and review drivers, helping maintain quality and support responsible service.
                    </p>
                    <p class="about-paragraph">
                        TriGO is created with the community in mind — connecting passengers to drivers in a way that is efficient, reliable, and familiar.
                    </p>
                    <div class="mission-statement">
                        <p class="mission-text">
                            <em>"We aim to make transportation in your community more organized, safe, and convenient by providing a simple digital system that connects tricycle drivers and commuters instantly."</em>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-content">
                <h2 class="cta-title">Ready to Get Started?</h2>
                <p class="cta-subtitle">Join the TriGO community and experience convenient tricycle booking</p>
                <a href="register.php" class="btn btn-primary btn-large">Sign Up Now</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2023 TriGO. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        // Mobile menu toggle
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const navMenu = document.getElementById('navMenu');

        // Initialize map when page loads
        function initializeMap() {
            // Check if map container exists
            var mapContainer = document.getElementById('homepage-map');
            if (mapContainer) {
                // Initialize the map
                var map = L.map('homepage-map').setView([13.2233, 120.5960], 14);
                
                // Add OpenStreetMap tiles
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);
                
                // Add a marker for Mamburao
                L.marker([13.2233, 120.5960]).addTo(map)
                    .bindPopup('Mamburao, Philippines')
                    .openPopup();
            }
        }

        mobileMenuToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            mobileMenuToggle.classList.toggle('active');
        });

        // Close mobile menu when clicking on a link
        document.querySelectorAll('.nav-menu a').forEach(link => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('active');
                mobileMenuToggle.classList.remove('active');
            });
        });

        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });

        // Add animation classes on scroll
        const observerOptions = {
            root: null,
            rootMargin: '0px',
            threshold: 0.1
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    // Add a small delay to ensure proper animation sequence
                    setTimeout(() => {
                        entry.target.classList.add('animate');
                    }, 100);
                }
            });
        }, observerOptions);

        document.querySelectorAll('.feature-card, .step-card, .about-text').forEach(el => {
            observer.observe(el);
        });
        
        // Fallback to ensure all step cards are visible after page load
        window.addEventListener('load', () => {
            // Check if any step cards are still hidden and make them visible
            setTimeout(() => {
                document.querySelectorAll('.step-card').forEach(card => {
                    if (!card.classList.contains('animate')) {
                        card.classList.add('animate');
                    }
                });
            }, 1500);
        });
        
        // Additional fallback for older browsers
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                document.querySelectorAll('.step-card').forEach(card => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                });
                
                // Specifically target the third step card
                const thirdStep = document.querySelector('.step-card:nth-child(3)');
                if (thirdStep) {
                    thirdStep.style.opacity = '1';
                    thirdStep.style.transform = 'translateY(0)';
                    thirdStep.classList.add('animate');
                }
            }, 2000);
        });
    </script>
</body>
</html>