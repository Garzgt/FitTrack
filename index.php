<?php
require_once 'config/db.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="FitTrack - Modern Gym Membership and Attendance Management System">
    <meta name="keywords" content="gym, fitness, membership, attendance, tracking">
    <meta name="author" content="FitTrack Team">
    <meta name="theme-color" content="#ff7f50">
    
    <title>FitTrack - Gym Membership & Attendance Management</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="img/logo.png">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- SweetAlert2 Dark Theme -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-dark@5/dark.min.css">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Custom Styles -->
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="section/css/home.css">
    <link rel="stylesheet" href="section/css/features.css">
    <link rel="stylesheet" href="section/css/howitworks.css">
    <link rel="stylesheet" href="section/css/pricing.css">
    <link rel="stylesheet" href="section/css/aboutus.css">
    <link rel="stylesheet" href="section/css/login.css">
</head>

<body class="fittrack-body">
    
    <!-- Loading Screen -->
    <div id="loading-screen" class="loading-screen">
        <div class="loading-spinner">
            <div class="spinner-border text-warning" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-white">Loading FitTrack...</p>
        </div>
    </div>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fittrack-navbar fixed-top" id="mainNavbar">
        <div class="container-fluid px-4">
            <a class="navbar-brand d-flex align-items-center" href="#" id="nav-home">
                <img src="img/logo.png" alt="FitTrack Logo" width="40" height="40" class="me-2 navbar-logo">
                <span class="fw-bold fs-4 brand-text">FitTrack</span>
            </a>
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item">
                        <a class="nav-link active" href="#" data-section="home">
                            <i class="bi bi-house-door me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="features">
                            <i class="bi bi-stars me-1"></i>Features
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="howitworks">
                            <i class="bi bi-gear me-1"></i>How it Works
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="pricing">
                            <i class="bi bi-tag me-1"></i>Pricing
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="aboutus">
                            <i class="bi bi-info-circle me-1"></i>About Us
                        </a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a class="nav-link btn-login" href="#" data-section="login">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div id="main-content" class="main-content">
        <!-- Dynamic content loaded here -->
    </div>

    <!-- Scroll to Top Button -->
    <button id="scrollToTop" class="scroll-to-top" title="Back to top">
        <i class="bi bi-arrow-up"></i>
    </button>

    <!-- Footer -->
    <footer class="fittrack-footer">
        <div class="container py-4">
            <div class="row">
                <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                    <p class="mb-0 text-light">
                        &copy; 2024 <strong class="text-warning">FitTrack</strong>. All rights reserved.
                    </p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <a href="#" class="text-light me-3 footer-link">Privacy Policy</a>
                    <a href="#" class="text-light me-3 footer-link">Terms of Service</a>
                    <a href="#" class="text-light footer-link" data-section="aboutus">Contact</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <!-- Custom Scripts -->
    <script src="script.js"></script>
    <script src="section/script/home.js"></script>
    <script src="section/script/features.js"></script>
    <script src="section/script/howitworks.js"></script>
    <script src="section/script/pricing.js"></script>
    <script src="section/script/aboutus.js"></script>
    <script src="section/script/login.js"></script>
</body>
</html>