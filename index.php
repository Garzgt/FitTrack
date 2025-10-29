<?php
include 'config/db.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>FitTrack - Gym Membership & Attendance Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="description" content="FitTrack - Modern gym membership and attendance management system with QR code check-in">
    <meta name="keywords" content="gym, fitness, membership, attendance, QR code, management">
    <meta name="author" content="FitTrack Team">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="img/logo.png">
    
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- SweetAlert2 CSS with Dark Theme -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-dark@5/dark.min.css">
    
    <!-- AOS Animation Library -->
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css">
    
    <!-- Custom CSS Files -->
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="section/css/home.css">
    <link rel="stylesheet" href="section/css/features.css">
    <link rel="stylesheet" href="section/css/howitworks.css">
    <link rel="stylesheet" href="section/css/pricing.css">
    <link rel="stylesheet" href="section/css/aboutus.css">
    <link rel="stylesheet" href="section/css/login.css">
    
    <!-- Preconnect for faster CDN loading -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://unpkg.com">
</head>

<body class="bg-dark">
    
    <!-- Loading Screen -->
    <div id="loading-screen">
        <div class="loading-content">
            <img src="img/logo.png" alt="FitTrack Logo" class="loading-logo">
            <div class="loading-spinner"></div>
            <p class="loading-text">Loading FitTrack...</p>
        </div>
    </div>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top" id="mainNavbar">
        <div class="container-fluid px-4">
            <!-- Brand Logo -->
            <a class="navbar-brand d-flex align-items-center" href="#" id="nav-home">
                <img src="img/logo.png" alt="FitTrack Logo" width="40" height="40" class="me-2 logo-img">
                <span class="brand-text fw-bold fs-4">Fit<span class="brand-highlight">Track</span></span>
            </a>
            
            <!-- Mobile Toggle Button -->
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <!-- Navigation Links -->
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-lg-center gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom active" href="#" data-section="home">
                            <i class="bi bi-house-door-fill me-1"></i>
                            <span>Home</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#" data-section="features">
                            <i class="bi bi-stars me-1"></i>
                            <span>Features</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#" data-section="howitworks">
                            <i class="bi bi-gear-fill me-1"></i>
                            <span>How it Works</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#" data-section="pricing">
                            <i class="bi bi-tag-fill me-1"></i>
                            <span>Pricing</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="#" data-section="aboutus">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            <span>About Us</span>
                        </a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a class="nav-link nav-link-login" href="#" data-section="login">
                            <i class="bi bi-box-arrow-in-right me-1"></i>
                            <span>Login</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content Container -->
    <div id="main-content" class="main-content-wrapper">
        <!-- Dynamic section content will be loaded here -->
        <div class="content-loader">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="container">
            <div class="row g-4">
                <!-- About Column -->
                <div class="col-lg-4 col-md-6">
                    <div class="footer-section">
                        <div class="footer-brand mb-3">
                            <img src="img/logo.png" alt="FitTrack" width="40" height="40" class="me-2">
                            <span class="fw-bold fs-4">FitTrack</span>
                        </div>
                        <p class="footer-description">
                            Modern gym membership and attendance management system. Track your fitness journey with ease.
                        </p>
                        <div class="social-links">
                            <a href="#" class="social-link" title="Facebook">
                                <i class="bi bi-facebook"></i>
                            </a>
                            <a href="#" class="social-link" title="Instagram">
                                <i class="bi bi-instagram"></i>
                            </a>
                            <a href="#" class="social-link" title="Twitter">
                                <i class="bi bi-twitter"></i>
                            </a>
                            <a href="#" class="social-link" title="LinkedIn">
                                <i class="bi bi-linkedin"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Quick Links Column -->
                <div class="col-lg-2 col-md-6">
                    <div class="footer-section">
                        <h5 class="footer-title">Quick Links</h5>
                        <ul class="footer-links">
                            <li><a href="#" data-section="home">Home</a></li>
                            <li><a href="#" data-section="features">Features</a></li>
                            <li><a href="#" data-section="pricing">Pricing</a></li>
                            <li><a href="#" data-section="aboutus">About Us</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Support Column -->
                <div class="col-lg-3 col-md-6">
                    <div class="footer-section">
                        <h5 class="footer-title">Support</h5>
                        <ul class="footer-links">
                            <li><a href="#" data-section="howitworks">How It Works</a></li>
                            <li><a href="#" data-section="login">Member Login</a></li>
                            <li><a href="#">Help Center</a></li>
                            <li><a href="#">Contact Us</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Contact Column -->
                <div class="col-lg-3 col-md-6">
                    <div class="footer-section">
                        <h5 class="footer-title">Contact Info</h5>
                        <ul class="footer-contact">
                            <li>
                                <i class="bi bi-geo-alt-fill"></i>
                                <span>123 Fitness Street, Gym City</span>
                            </li>
                            <li>
                                <i class="bi bi-envelope-fill"></i>
                                <span>support@fittrack.com</span>
                            </li>
                            <li>
                                <i class="bi bi-telephone-fill"></i>
                                <span>+1 (555) 123-4567</span>
                            </li>
                            <li>
                                <i class="bi bi-clock-fill"></i>
                                <span>Mon - Fri: 6AM - 10PM</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Footer Bottom -->
            <div class="footer-bottom">
                <div class="row align-items-center">
                    <div class="col-md-6 text-center text-md-start">
                        <p class="mb-0">
                            &copy; <?= date('Y') ?> FitTrack. All rights reserved.
                        </p>
                    </div>
                    <div class="col-md-6 text-center text-md-end">
                        <ul class="footer-bottom-links">
                            <li><a href="#">Privacy Policy</a></li>
                            <li><a href="#">Terms of Service</a></li>
                            <li><a href="#">Cookies</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scroll to Top Button -->
    <button id="scrollTopBtn" class="scroll-top-btn" title="Back to top">
        <i class="bi bi-arrow-up"></i>
    </button>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- AOS Animation Library -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <!-- Custom JavaScript Files -->
    <script src="script.js"></script>
    <script src="section/script/home.js"></script>
    <script src="section/script/features.js"></script>
    <script src="section/script/howitworks.js"></script>
    <script src="section/script/pricing.js"></script>
    <script src="section/script/aboutus.js"></script>
    <script src="section/script/login.js"></script>

</body>
</html>