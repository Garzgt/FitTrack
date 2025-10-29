<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    // Not logged in as member, redirect to login page
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>FitTrack Member Portal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- Custom Member CSS -->
    <link rel="stylesheet" href="index_member.css">
    <link rel="stylesheet" href="style/dashboard.css">
    <link rel="stylesheet" href="style/profile.css">
    <link rel="stylesheet" href="style/membership.css">
    <link rel="stylesheet" href="style/payment.css">
    <link rel="stylesheet" href="style/attendance.css">
    <link rel="stylesheet" href="style/scanqr.css">
</head>
<body>
    <!-- Navbar/Header -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3 fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="#" id="member-nav-home">
                <img src="../img/logo.png" alt="Logo" width="36" height="36" class="me-2">
                <span class="fw-bold fs-4">FitTrack</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#memberNavbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="memberNavbarNav">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item">
                        <a class="nav-link active" href="#" data-section="dashboard">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="profile">
                            <i class="bi bi-person-circle me-1"></i>My Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="membership">
                            <i class="bi bi-card-checklist me-1"></i>Membership
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="payment">
                            <i class="bi bi-credit-card me-1"></i>Payment
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="attendance">
                            <i class="bi bi-clock-history me-1"></i>Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="scanqr">
                            <i class="bi bi-qr-code-scan me-1"></i>Scan QR
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger" id="member-logout" href="#"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main id="member-main-content" class="member-main-content pt-0">
        <!-- AJAX-loaded content goes here -->
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- QR Code Scanner Library -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

    <!-- Member AJAX JS -->
    <script src="index_member.js"></script>
    <script src="script/dashboard.js"></script>
    <script src="script/profile.js"></script>
    <script src="script/membership.js"></script>
    <script src="script/payment.js"></script>
    <script src="script/attendance.js"></script>
    <script src="script/scanqr.js"></script>

</body>
</html>