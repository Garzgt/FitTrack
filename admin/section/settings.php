<?php
// Start session first if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authorization first
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo '<div class="alert alert-danger">Unauthorized access</div>';
    exit;
}

// Then connect to database
require_once __DIR__ . '/../../config/db.php';

// Your db.php uses $conn, not $pdo
$pdo = $conn;

$user_id = $_SESSION['user_id'];

try {
    // Fetch admin info
    $stmt = $pdo->prepare("SELECT username, email, full_name, phone, address, profile_picture FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        echo '<div class="alert alert-danger">Admin not found</div>';
        exit;
    }

    // Convert profile picture to base64 if exists
    $profilePicture = '';
    if (!empty($admin['profile_picture'])) {
        $profilePicture = 'data:image/jpeg;base64,' . base64_encode($admin['profile_picture']);
    }
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit;
}
?>

<link rel="stylesheet" href="section/style/settings.css">

<div class="settings-container">
    <br><br><br>

    <div class="row g-4">
        <!-- Profile Picture Card -->
        <div class="col-lg-4">
            <div class="settings-card">
                <h5 class="card-title"><i class="bi bi-person-circle"></i> Profile Picture</h5>
                <div class="profile-picture-section">
                    <div class="profile-picture-wrapper">
                        <img src="<?php echo $profilePicture ?: 'https://via.placeholder.com/200?text=No+Photo'; ?>" 
                             alt="Profile" 
                             class="profile-picture" 
                             id="profilePicturePreview">
                        <div class="profile-picture-overlay">
                            <i class="bi bi-camera-fill"></i>
                        </div>
                    </div>
                    <input type="file" id="profilePictureInput" accept="image/*" style="display: none;">
                    <button class="btn btn-orange w-100 mt-3" id="uploadPictureBtn">
                        <i class="bi bi-upload"></i> Upload New Photo
                    </button>
                    <?php if ($profilePicture): ?>
                    <button class="btn btn-outline-danger w-100 mt-2" id="removePictureBtn">
                        <i class="bi bi-trash"></i> Remove Photo
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Account Information Card -->
        <div class="col-lg-8">
            <div class="settings-card">
                <h5 class="card-title"><i class="bi bi-person-fill"></i> Personal Information</h5>
                <form id="updateInfoForm">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($admin['username']); ?>" disabled>
                            <small class="text-muted">Username cannot be changed</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="full_name" id="fullName" 
                                   value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" id="email" 
                                   value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="phone" id="phone" 
                                   value="<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" id="address" rows="2"><?php echo htmlspecialchars($admin['address'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-orange">
                                <i class="bi bi-check-circle"></i> Update Information
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change Password Card -->
        <div class="col-lg-12">
            <div class="settings-card">
                <h5 class="card-title"><i class="bi bi-shield-lock-fill"></i> Change Password</h5>
                <form id="changePasswordForm">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Current Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="current_password" id="currentPassword" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="new_password" id="newPassword" required>
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="confirm_password" id="confirmPassword" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-orange">
                                <i class="bi bi-key-fill"></i> Change Password
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>