<?php
include 'config/db.php'; // <-- Include your PDO connection here
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>FitTrack</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- SweetAlert2 CSS and Dark Theme -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-dark@5/dark.min.css">
    <!-- Your custom CSS -->
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="section/css/home.css">
    <link rel="stylesheet" href="section/css/features.css">
    <link rel="stylesheet" href="section/css/howitworks.css">
    <link rel="stylesheet" href="section/css/pricing.css">
    <link rel="stylesheet" href="section/css/aboutus.css">
    <link rel="stylesheet" href="section/css/login.css">
</head>

<body class="bg-dark">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3 fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="#" id="nav-home">
                <img src="img/logo.png" alt="Logo" width="36" height="36" class="me-2">
                <span class="fw-bold fs-4">FitTrack</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item">
                        <a class="nav-link active" href="#" data-section="home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="howitworks">How it Works</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="pricing">Pricing</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="aboutus">About us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="login">Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div id="main-content" class="container-fluid p-0">
        <!-- Section content will be loaded here -->
    </div>

    <!-- Bootstrap JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Your custom JS -->
    <script src="script.js"></script>
    <script src="section/script/home.js"></script>
    <script src="section/script/features.js"></script>
    <script src="section/script/howitworks.js"></script>
    <script src="section/script/pricing.js"></script>
    <script src="section/script/aboutus.js"></script>
    <script src="section/script/login.js"></script>
</body>

</html>