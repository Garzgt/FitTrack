<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/db.php';

error_log("=== SETTINGS PAGE LOADED ===");

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo '<div class="alert alert-danger">Session expired. Please login again.</div>';
    exit;
}

try {
    $userId = $_SESSION['user_id'];
    
    // Get admin user details
    $userQuery = "
        SELECT 
            id,
            username,
            email,
            full_name,
            phone,
            address,
            profile_picture,
            created_at
        FROM users
        WHERE id = ? AND role = 'admin'
    ";
    
    $stmt = $conn->prepare($userQuery);
    $stmt->execute([$userId]);
    $adminUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if user exists
    if (!$adminUser) {
        throw new Exception("Admin user not found");
    }
    
    // Get system statistics
    $statsQuery = "
        SELECT 
            (SELECT COUNT(*) FROM users WHERE role = 'member') as total_members,
            (SELECT COUNT(*) FROM attendance) as total_attendance,
            (SELECT COUNT(*) FROM payments) as total_payments,
            (SELECT COUNT(*) FROM membership_plans) as total_plans
    ";
    $systemStats = $conn->query($statsQuery)->fetch(PDO::FETCH_ASSOC);
    
    // Ensure systemStats has values
    if (!$systemStats) {
        $systemStats = [
            'total_members' => 0,
            'total_attendance' => 0,
            'total_payments' => 0,
            'total_plans' => 0
        ];
    }
    
    // Get recent activity logs (last 10 actions)
    $activityQuery = "
        SELECT 
            'Payment Confirmed' as activity,
            CONCAT('Payment of ₱', FORMAT(amount, 2), ' confirmed') as description,
            payment_date as activity_time
        FROM payments
        WHERE confirmed_by = ?
        ORDER BY payment_date DESC
        LIMIT 10
    ";
    
    $stmt = $conn->prepare($activityQuery);
    $stmt->execute([$userId]);
    $recentActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Ensure recentActivity is array
    if (!$recentActivity) {
        $recentActivity = [];
    }
    
    // Get database size (optional, may not work on all servers)
    try {
        $dbName = 'fittrack'; // Change to your database name
        $dbSizeQuery = "
            SELECT 
                ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb
            FROM information_schema.TABLES
            WHERE table_schema = ?
        ";
        $stmt = $conn->prepare($dbSizeQuery);
        $stmt->execute([$dbName]);
        $dbSize = $stmt->fetchColumn();
        
        if (!$dbSize) {
            $dbSize = 'N/A';
        }
    } catch (Exception $e) {
        $dbSize = 'N/A';
    }
    
    error_log("✅ Settings loaded for user: " . $adminUser['username']);

} catch (Exception $e) {
    error_log("❌ ERROR in settings.php: " . $e->getMessage());
    
    // Initialize with default values
    $adminUser = [
        'id' => 0,
        'username' => 'Unknown',
        'email' => '',
        'full_name' => 'Admin User',
        'phone' => '',
        'address' => '',
        'profile_picture' => null,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    $systemStats = [
        'total_members' => 0,
        'total_attendance' => 0,
        'total_payments' => 0,
        'total_plans' => 0
    ];
    
    $recentActivity = [];
    $dbSize = 'N/A';
    
    echo '<div class="alert alert-warning">Some data could not be loaded. Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>

<link rel="stylesheet" href="section/style/settings.css">

<div class="settings-container px-4 px-md-5">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="settings-header">
                <div class="header-content">
                    <h2 class="header-title">
                        <i class="bi bi-gear-fill me-2"></i>
                        System Settings
                    </h2>
                    <p class="header-subtitle">Manage your account, gym information, and system preferences</p>
                </div>
                <div class="header-badge">
                    <i class="bi bi-shield-check"></i>
                    <span>Admin Access</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Settings Tabs Navigation -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="settings-tabs">
                <button class="tab-btn active" data-tab="profile">
                    <i class="bi bi-person-circle"></i>
                    <span>Profile</span>
                </button>
                <button class="tab-btn" data-tab="security">
                    <i class="bi bi-lock-fill"></i>
                    <span>Security</span>
                </button>
                <button class="tab-btn" data-tab="gym-info">
                    <i class="bi bi-building"></i>
                    <span>Gym Info</span>
                </button>
                <button class="tab-btn" data-tab="system">
                    <i class="bi bi-cpu"></i>
                    <span>System</span>
                </button>
                <button class="tab-btn" data-tab="activity">
                    <i class="bi bi-clock-history"></i>
                    <span>Activity Log</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Tab Content -->
    <div class="settings-content">
        
        <!-- PROFILE TAB -->
        <div class="tab-content active" id="profile-tab">
            <div class="row g-3">
                <!-- Profile Picture Card -->
                <div class="col-12 col-lg-4">
                    <div class="settings-panel">
                        <div class="panel-header">
                            <h5 class="panel-title">
                                <i class="bi bi-image me-2"></i>Profile Picture
                            </h5>
                        </div>
                        <div class="profile-picture-section">
                            <div class="profile-picture-wrapper">
                                <?php if (!empty($adminUser['profile_picture'])): ?>
                                    <img src="data:image/jpeg;base64,<?= base64_encode($adminUser['profile_picture']) ?>" 
                                         alt="Profile" class="profile-picture" id="profilePreview">
                                <?php else: ?>
                                    <div class="profile-placeholder" id="profilePreview">
                                        <i class="bi bi-person-circle"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="profile-overlay">
                                    <i class="bi bi-camera-fill"></i>
                                </div>
                            </div>
                            <button class="btn btn-upload" onclick="document.getElementById('profilePictureInput').click()">
                                <i class="bi bi-upload me-2"></i>Upload Photo
                            </button>
                            <input type="file" id="profilePictureInput" accept="image/*" hidden>
                            <p class="upload-hint">JPG, PNG or GIF (Max 2MB)</p>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="settings-panel mt-3">
                        <div class="panel-header">
                            <h5 class="panel-title">
                                <i class="bi bi-bar-chart me-2"></i>Your Stats
                            </h5>
                        </div>
                        <div class="quick-stats">
                            <div class="stat-item">
                                <i class="bi bi-calendar-check text-success"></i>
                                <div class="stat-details">
                                    <span class="stat-label">Member Since</span>
                                    <span class="stat-value"><?= date('M d, Y', strtotime($adminUser['created_at'])) ?></span>
                                </div>
                            </div>
                            <div class="stat-item">
                                <i class="bi bi-activity text-primary"></i>
                                <div class="stat-details">
                                    <span class="stat-label">Recent Actions</span>
                                    <span class="stat-value"><?= count($recentActivity) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Profile Information Form -->
                <div class="col-12 col-lg-8">
                    <div class="settings-panel">
                        <div class="panel-header">
                            <h5 class="panel-title">
                                <i class="bi bi-person-lines-fill me-2"></i>Personal Information
                            </h5>
                        </div>
                        <form id="profileForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Full Name <span class="required">*</span></label>
                                        <input type="text" class="form-control" id="fullName" 
                                               value="<?= htmlspecialchars($adminUser['full_name']) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Username <span class="required">*</span></label>
                                        <input type="text" class="form-control" id="username" 
                                               value="<?= htmlspecialchars($adminUser['username']) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Email Address <span class="required">*</span></label>
                                        <input type="email" class="form-control" id="email" 
                                               value="<?= htmlspecialchars($adminUser['email']) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Phone Number</label>
                                        <input type="tel" class="form-control" id="phone" 
                                               value="<?= htmlspecialchars($adminUser['phone'] ?? '') ?>" 
                                               placeholder="09XX XXX XXXX">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label>Address</label>
                                        <textarea class="form-control" id="address" rows="3" 
                                                  placeholder="Enter your address"><?= htmlspecialchars($adminUser['address'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="form-actions">
                                <button type="button" class="btn btn-secondary" onclick="resetProfileForm()">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle me-1"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECURITY TAB -->
        <div class="tab-content" id="security-tab">
            <div class="row g-3">
                <!-- Change Password -->
                <div class="col-12 col-lg-6">
                    <div class="settings-panel">
                        <div class="panel-header">
                            <h5 class="panel-title">
                                <i class="bi bi-key-fill me-2"></i>Change Password
                            </h5>
                        </div>
                        <form id="passwordForm">
                            <div class="form-group">
                                <label>Current Password <span class="required">*</span></label>
                                <div class="password-input-wrapper">
                                    <input type="password" class="form-control" id="currentPassword" 
                                           placeholder="Enter current password" required>
                                    <i class="bi bi-eye-slash toggle-password" data-target="currentPassword"></i>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>New Password <span class="required">*</span></label>
                                <div class="password-input-wrapper">
                                    <input type="password" class="form-control" id="newPassword" 
                                           placeholder="Enter new password" required>
                                    <i class="bi bi-eye-slash toggle-password" data-target="newPassword"></i>
                                </div>
                                <div class="password-strength" id="passwordStrength">
                                    <div class="strength-bar"></div>
                                    <span class="strength-text">Password strength</span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Confirm New Password <span class="required">*</span></label>
                                <div class="password-input-wrapper">
                                    <input type="password" class="form-control" id="confirmPassword" 
                                           placeholder="Confirm new password" required>
                                    <i class="bi bi-eye-slash toggle-password" data-target="confirmPassword"></i>
                                </div>
                            </div>
                            <div class="password-requirements">
                                <p class="mb-2"><strong>Password Requirements:</strong></p>
                                <ul>
                                    <li id="req-length">At least 8 characters</li>
                                    <li id="req-uppercase">One uppercase letter</li>
                                    <li id="req-lowercase">One lowercase letter</li>
                                    <li id="req-number">One number</li>
                                </ul>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-shield-check me-1"></i>Update Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Security Settings -->
                <div class="col-12 col-lg-6">
                    <div class="settings-panel">
                        <div class="panel-header">
                            <h5 class="panel-title">
                                <i class="bi bi-shield-lock me-2"></i>Security Preferences
                            </h5>
                        </div>
                        <div class="security-options">
                            <div class="security-item">
                                <div class="security-info">
                                    <i class="bi bi-clock text-warning"></i>
                                    <div class="security-details">
                                        <h6>Session Timeout</h6>
                                        <p>Automatically log out after inactivity</p>
                                    </div>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="sessionTimeout" checked>
                                </div>
                            </div>
                            <div class="security-item">
                                <div class="security-info">
                                    <i class="bi bi-bell text-info"></i>
                                    <div class="security-details">
                                        <h6>Login Notifications</h6>
                                        <p>Email notifications for new logins</p>
                                    </div>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="loginNotifications">
                                </div>
                            </div>
                            <div class="security-item">
                                <div class="security-info">
                                    <i class="bi bi-question-circle text-secondary"></i>
                                    <div class="security-details">
                                        <h6>Remember Me</h6>
                                        <p>Stay logged in on this device</p>
                                    </div>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="rememberMe">
                                </div>
                            </div>
                        </div>

                        <!-- Danger Zone -->
                        <div class="danger-zone">
                            <h6 class="danger-title">
                                <i class="bi bi-exclamation-triangle me-2"></i>Danger Zone
                            </h6>
                            <p class="danger-text">Once you delete your account, there is no going back. Please be certain.</p>
                            <button class="btn btn-danger" onclick="confirmDeleteAccount()">
                                <i class="bi bi-trash me-1"></i>Delete Account
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- GYM INFO TAB -->
        <div class="tab-content" id="gym-info-tab">
            <div class="row g-3">
                <div class="col-12">
                    <div class="settings-panel">
                        <div class="panel-header">
                            <h5 class="panel-title">
                                <i class="bi bi-building me-2"></i>Gym Information
                            </h5>
                        </div>
                        <form id="gymInfoForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Gym Name <span class="required">*</span></label>
                                        <input type="text" class="form-control" id="gymName" 
                                               value="FitTrack Gym" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Contact Number <span class="required">*</span></label>
                                        <input type="tel" class="form-control" id="gymContact" 
                                               value="(02) 1234-5678" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Email Address <span class="required">*</span></label>
                                        <input type="email" class="form-control" id="gymEmail" 
                                               value="info@fittrackgym.com" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Website</label>
                                        <input type="url" class="form-control" id="gymWebsite" 
                                               value="www.fittrackgym.com" placeholder="https://">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label>Address <span class="required">*</span></label>
                                        <textarea class="form-control" id="gymAddress" rows="2" required>123 Fitness Street, Quezon City, Metro Manila</textarea>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Opening Time <span class="required">*</span></label>
                                        <input type="time" class="form-control" id="openingTime" value="05:00" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Closing Time <span class="required">*</span></label>
                                        <input type="time" class="form-control" id="closingTime" value="23:00" required>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label>Description</label>
                                        <textarea class="form-control" id="gymDescription" rows="4" 
                                                  placeholder="Brief description of your gym">Your premier fitness destination with state-of-the-art equipment and professional trainers.</textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="form-actions">
                                <button type="button" class="btn btn-secondary">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle me-1"></i>Save Gym Info
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- SYSTEM TAB -->
        <div class="tab-content" id="system-tab">
            <div class="row g-3">
                <!-- System Information -->
                <div class="col-12 col-lg-6">
                    <div class="settings-panel">
                        <div class="panel-header">
                            <h5 class="panel-title">
                                <i class="bi bi-info-circle me-2"></i>System Information
                            </h5>
                        </div>
                        <div class="system-info">
                            <div class="info-row">
                                <span class="info-label">System Version</span>
                                <span class="info-value">FitTrack v1.0.0</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Database Status</span>
                                <span class="info-value">
                                    <span class="status-badge status-online">
                                        <i class="bi bi-check-circle"></i> Connected
                                    </span>
                                </span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Database Size</span>
                                <span class="info-value"><?= $dbSize ?> MB</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Total Members</span>
                                <span class="info-value"><?= number_format($systemStats['total_members']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Total Attendance Records</span>
                                <span class="info-value"><?= number_format($systemStats['total_attendance']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Total Payments</span>
                                <span class="info-value"><?= number_format($systemStats['total_payments']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Membership Plans</span>
                                <span class="info-value"><?= $systemStats['total_plans'] ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Last Updated</span>
                                <span class="info-value"><?= date('F d, Y g:i A') ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Maintenance Actions -->
                <div class="col-12 col-lg-6">
                    <div class="settings-panel">
                        <div class="panel-header">
                            <h5 class="panel-title">
                                <i class="bi bi-tools me-2"></i>Maintenance
                            </h5>
                        </div>
                        <div class="maintenance-actions">
                            <div class="action-card">
                                <div class="action-icon bg-primary">
                                    <i class="bi bi-arrow-clockwise"></i>
                                </div>
                                <div class="action-content">
                                    <h6>Refresh System</h6>
                                    <p>Clear cache and reload data</p>
                                </div>
                                <button class="btn btn-sm btn-primary" onclick="refreshSystem()">
                                    Refresh
                                </button>
                            </div>
                            <div class="action-card">
                                <div class="action-icon bg-success">
                                    <i class="bi bi-database-check"></i>
                                </div>
                                <div class="action-content">
                                    <h6>Backup Database</h6>
                                    <p>Create a backup of all data</p>
                                </div>
                                <button class="btn btn-sm btn-success" onclick="backupDatabase()">
                                    Backup
                                </button>
                            </div>
                            <div class="action-card">
                                <div class="action-icon bg-warning">
                                    <i class="bi bi-download"></i>
                                </div>
                                <div class="action-content">
                                    <h6>Export Data</h6>
                                    <p>Download all records as CSV</p>
                                </div>
                                <button class="btn btn-sm btn-warning" onclick="exportAllData()">
                                    Export
                                </button>
                            </div>
                            <div class="action-card">
                                <div class="action-icon bg-danger">
                                    <i class="bi bi-exclamation-triangle"></i>
                                </div>
                                <div class="action-content">
                                    <h6>Clear Old Records</h6>
                                    <p>Remove records older than 1 year</p>
                                </div>
                                <button class="btn btn-sm btn-danger" onclick="clearOldRecords()">
                                    Clear
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ACTIVITY LOG TAB -->
        <div class="tab-content" id="activity-tab">
            <div class="row g-3">
                <div class="col-12">
                    <div class="settings-panel">
                        <div class="panel-header">
                            <h5 class="panel-title">
                                <i class="bi bi-clock-history me-2"></i>Recent Activity
                            </h5>
                            <button class="btn btn-sm btn-outline" onclick="refreshActivity()">
                                <i class="bi bi-arrow-clockwise"></i> Refresh
                            </button>
                        </div>
                        <div class="activity-timeline">
                            <?php if (empty($recentActivity)): ?>
                                <div class="empty-state">
                                    <i class="bi bi-inbox"></i>
                                    <p>No recent activity</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($recentActivity as $activity): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-marker"></div>
                                        <div class="timeline-content">
                                            <div class="timeline-header">
                                                <h6 class="timeline-title"><?= htmlspecialchars($activity['activity']) ?></h6>
                                                <span class="timeline-time">
                                                    <?= date('M d, Y g:i A', strtotime($activity['activity_time'])) ?>
                                                </span>
                                            </div>
                                            <p class="timeline-description"><?= htmlspecialchars($activity['description']) ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
// Initialize settings page
if (typeof window.initSettingsPage === 'function') {
    window.initSettingsPage();
}
</script>