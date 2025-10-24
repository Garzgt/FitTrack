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
    <!-- Custom Admin CSS -->
    <link rel="stylesheet" href="index_admin.css">
</head>
<body>
    <!-- Header/Navbar -->
    <nav class="navbar navbar-dark bg-dark fixed-top flex-nowrap shadow">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="#" id="admin-nav-home">
                <img src="../img/logo.png" alt="Logo" width="36" height="36" class="me-2">
                <span class="fw-bold fs-4">FitTrack Admin</span>
            </a>
            <button class="navbar-toggler d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
    </nav>

    <!-- Sidebar (offcanvas for mobile) -->
    <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="adminSidebar">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title">Menu</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-0">
            <ul class="nav flex-column admin-sidebar-nav">
                <li class="nav-item"><a class="nav-link active" data-section="dashboard" href="#"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" data-section="members" href="#"><i class="bi bi-people me-2"></i>Members</a></li>
                <li class="nav-item"><a class="nav-link" data-section="payments" href="#"><i class="bi bi-cash-stack me-2"></i>Payments</a></li>
                <li class="nav-item"><a class="nav-link" data-section="plans" href="#"><i class="bi bi-card-list me-2"></i>Membership Plans</a></li>
                <li class="nav-item"><a class="nav-link" data-section="attendance" href="#"><i class="bi bi-calendar-check me-2"></i>Attendance Logs</a></li>
                <li class="nav-item"><a class="nav-link" data-section="reports" href="#"><i class="bi bi-bar-chart-line me-2"></i>Reports</a></li>
                <li class="nav-item"><a class="nav-link" data-section="settings" href="#"><i class="bi bi-gear me-2"></i>System Settings</a></li>
                <li class="nav-item mt-2"><a class="nav-link text-danger" id="admin-logout" href="#"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
        </div>
    </div>

    <!-- Main Content -->
    <main id="admin-main-content" class="admin-main-content">
        <!-- AJAX-loaded content goes here -->
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Admin AJAX JS -->
    <link rel="stylesheet" href="index_admin.js">
</body>
</html>