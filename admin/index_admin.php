<?php
    session_start();
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        // Not logged in as admin, redirect to login page
        header('Location: ../index.php');
        exit;
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>FitTrack Admin Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- Custom Admin CSS -->
    <link rel="stylesheet" href="index_admin.css">
    <link rel="stylesheet" href="section/style/dashboard.css">
    <link rel="stylesheet" href="section/style/members.css">
    <link rel="stylesheet" href="section/style/payments.css">
    <link rel="stylesheet" href="section/style/plans.css">
    <link rel="stylesheet" href="section/style/attendance.css">
    <link rel="stylesheet" href="section/style/reports.css">
    <link rel="stylesheet" href="section/style/settings.css">
</head>
<body>
    <!-- Navbar/Header -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3 fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="#" id="admin-nav-home">
                <img src="../img/logo.png" alt="Logo" width="36" height="36" class="me-2">
                <span class="fw-bold fs-4">FitTrack</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="adminNavbarNav">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item">
                        <a class="nav-link active" href="#" data-section="dashboard">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="members">Members</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="payments">Payments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="plans">Plans</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="attendance">Attendance</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="reports">Reports</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-section="settings">Settings</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger" id="admin-logout" href="#"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
  <main id="admin-main-content" class="admin-main-content pt-0">
    <!-- AJAX-loaded content goes here -->
</main>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Admin AJAX JS -->
    <script src="index_admin.js"></script>
    <script src="section/script/dashboard.js"></script>
    <script src="section/script/members.js"></script>
    <script src="section/script/payments.js"></script>
    <script src="section/script/plans.js"></script>
    <script src="section/script/attendance.js"></script>
    <script src="section/script/reports.js"></script>
    <script src="section/script/settings.js"></script>

</body>
</html>