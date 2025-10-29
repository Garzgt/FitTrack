<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get member info
$stmt = $conn->prepare("
    SELECT u.*, 
           m.start_date, 
           m.end_date, 
           m.status as membership_status,
           mp.name as plan_name
    FROM users u
    LEFT JOIN memberships m ON u.id = m.user_id AND m.status != 'expired'
    LEFT JOIN membership_plans mp ON m.plan_id = mp.id
    WHERE u.id = ?
    ORDER BY m.created_at DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$member = $stmt->fetch();

if (!$member) {
    echo '<div class="alert alert-danger">Member not found.</div>';
    exit;
}
?>

<div class="profile-container">
    <div class="container-fluid">
        
        <!-- Page Header -->
        <div class="page-header mb-4">
            <div>
                <h1 class="page-title">
                    <i class="bi bi-person-circle"></i>
                    My Profile
                </h1>
                <p class="page-subtitle">Manage your personal information and account settings</p>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Column - Profile Picture & Quick Info -->
            <div class="col-12 col-lg-4">
                <!-- Profile Picture Card -->
                <div class="profile-card">
                    <div class="profile-card-header">
                        <h5><i class="bi bi-image"></i> Profile Picture</h5>
                    </div>
                    <div class="profile-card-body text-center">
                        <div class="profile-picture-wrapper">
                            <?php if ($member['profile_picture']): ?>
                                <img src="data:image/jpeg;base64,<?php echo base64_encode($member['profile_picture']); ?>" 
                                     alt="Profile Picture" 
                                     class="profile-picture" 
                                     id="profilePicturePreview">
                            <?php else: ?>
                                <div class="profile-picture-placeholder" id="profilePicturePreview">
                                    <i class="bi bi-person-circle"></i>
                                </div>
                            <?php endif; ?>
                            <button class="btn-edit-picture" id="btnEditPicture">
                                <i class="bi bi-camera-fill"></i>
                            </button>
                        </div>
                        <h4 class="profile-name mt-3"><?php echo htmlspecialchars($member['full_name']); ?></h4>
                        <p class="profile-username">@<?php echo htmlspecialchars($member['username']); ?></p>
                        <div class="profile-status mt-3">
                            <?php if ($member['status'] === 'active'): ?>
                                <span class="badge bg-success">
                                    <i class="bi bi-check-circle"></i> Active Member
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo ucfirst($member['status']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Upload Form (Hidden) -->
                        <form id="profilePictureForm" style="display: none;">
                            <input type="file" 
                                   id="profilePictureInput" 
                                   name="profile_picture" 
                                   accept="image/jpeg,image/jpg,image/png" 
                                   style="display: none;">
                        </form>
                    </div>
                </div>

                <!-- Account Info Card -->
                <div class="profile-card mt-3">
                    <div class="profile-card-header">
                        <h5><i class="bi bi-info-circle"></i> Account Info</h5>
                    </div>
                    <div class="profile-card-body">
                        <div class="info-row">
                            <span class="info-label">Member Since</span>
                            <span class="info-value"><?php echo date('M d, Y', strtotime($member['created_at'])); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Account Status</span>
                            <span class="info-value">
                                <span class="badge bg-<?php echo $member['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($member['status']); ?>
                                </span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Current Plan</span>
                            <span class="info-value"><?php echo htmlspecialchars($member['plan_name'] ?? 'No active plan'); ?></span>
                        </div>
                        <?php if ($member['end_date']): ?>
                        <div class="info-row">
                            <span class="info-label">Plan Expires</span>
                            <span class="info-value"><?php echo date('M d, Y', strtotime($member['end_date'])); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column - Forms -->
            <div class="col-12 col-lg-8">
                <!-- Personal Information -->
                <div class="profile-card">
                    <div class="profile-card-header">
                        <h5><i class="bi bi-person-vcard"></i> Personal Information</h5>
                    </div>
                    <div class="profile-card-body">
                        <form id="personalInfoForm">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="fullName" class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="fullName" 
                                           name="full_name" 
                                           value="<?php echo htmlspecialchars($member['full_name']); ?>" 
                                           required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="username" 
                                           name="username" 
                                           value="<?php echo htmlspecialchars($member['username']); ?>" 
                                           required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" 
                                           class="form-control" 
                                           id="email" 
                                           name="email" 
                                           value="<?php echo htmlspecialchars($member['email']); ?>" 
                                           required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" 
                                           class="form-control" 
                                           id="phone" 
                                           name="phone" 
                                           value="<?php echo htmlspecialchars($member['phone'] ?? ''); ?>" 
                                           placeholder="+63 XXX XXX XXXX">
                                </div>
                                <div class="col-12">
                                    <label for="address" class="form-label">Address</label>
                                    <textarea class="form-control" 
                                              id="address" 
                                              name="address" 
                                              rows="3" 
                                              placeholder="Enter your complete address"><?php echo htmlspecialchars($member['address'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            <div class="form-actions mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Save Changes
                                </button>
                                <button type="button" class="btn btn-secondary" id="btnCancelPersonalInfo">
                                    <i class="bi bi-x-circle"></i> Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="profile-card mt-3">
                    <div class="profile-card-header">
                        <h5><i class="bi bi-shield-lock"></i> Change Password</h5>
                    </div>
                    <div class="profile-card-body">
                        <form id="changePasswordForm">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="currentPassword" class="form-label">Current Password <span class="text-danger">*</span></label>
                                    <div class="password-input-wrapper">
                                        <input type="password" 
                                               class="form-control" 
                                               id="currentPassword" 
                                               name="current_password" 
                                               required>
                                        <button type="button" class="btn-toggle-password" data-target="currentPassword">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="newPassword" class="form-label">New Password <span class="text-danger">*</span></label>
                                    <div class="password-input-wrapper">
                                        <input type="password" 
                                               class="form-control" 
                                               id="newPassword" 
                                               name="new_password" 
                                               minlength="6"
                                               required>
                                        <button type="button" class="btn-toggle-password" data-target="newPassword">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                    <small class="text-muted">Minimum 6 characters</small>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="confirmPassword" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                    <div class="password-input-wrapper">
                                        <input type="password" 
                                               class="form-control" 
                                               id="confirmPassword" 
                                               name="confirm_password" 
                                               minlength="6"
                                               required>
                                        <button type="button" class="btn-toggle-password" data-target="confirmPassword">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="password-strength mt-3" id="passwordStrength" style="display: none;">
                                <div class="strength-bar">
                                    <div class="strength-bar-fill" id="strengthBarFill"></div>
                                </div>
                                <p class="strength-text" id="strengthText"></p>
                            </div>
                            <div class="form-actions mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-key"></i> Update Password
                                </button>
                                <button type="button" class="btn btn-secondary" id="btnCancelPassword">
                                    <i class="bi bi-x-circle"></i> Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Danger Zone -->
                <div class="profile-card mt-3 danger-zone">
                    <div class="profile-card-header bg-danger">
                        <h5><i class="bi bi-exclamation-triangle"></i> Danger Zone</h5>
                    </div>
                    <div class="profile-card-body">
                        <p class="text-muted mb-3">
                            <i class="bi bi-info-circle"></i> 
                            Need to update critical account information? Contact gym administration.
                        </p>
                        <button class="btn btn-outline-danger" disabled>
                            <i class="bi bi-trash"></i> Delete Account (Contact Admin)
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>