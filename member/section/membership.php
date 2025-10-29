<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get current active membership
$stmt = $conn->prepare("
    SELECT m.*, 
           mp.name as plan_name,
           mp.description as plan_description,
           mp.duration_days,
           mp.price as plan_price,
           p.status as payment_status,
           p.amount as payment_amount
    FROM memberships m
    JOIN membership_plans mp ON m.plan_id = mp.id
    LEFT JOIN payments p ON m.id = p.membership_id
    WHERE m.user_id = ? AND m.status != 'expired'
    ORDER BY m.created_at DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$current_membership = $stmt->fetch();

// Calculate days remaining
$days_remaining = 0;
$days_used = 0;
$progress_percentage = 0;

if ($current_membership && $current_membership['end_date']) {
    $start = new DateTime($current_membership['start_date']);
    $end = new DateTime($current_membership['end_date']);
    $now = new DateTime();
    
    $total_days = $start->diff($end)->days;
    $used = $start->diff($now)->days;
    $remaining = $now->diff($end);
    
    $days_remaining = ($end > $now) ? $remaining->days : 0;
    $days_used = min($used, $total_days);
    $progress_percentage = $total_days > 0 ? ($days_used / $total_days) * 100 : 0;
}

// Get all available membership plans
$stmt = $conn->prepare("
    SELECT * FROM membership_plans 
    ORDER BY price ASC
");
$stmt->execute();
$available_plans = $stmt->fetchAll();

// Get membership history
$stmt = $conn->prepare("
    SELECT m.*, 
           mp.name as plan_name,
           mp.duration_days,
           mp.price as plan_price,
           p.status as payment_status,
           p.payment_date
    FROM memberships m
    JOIN membership_plans mp ON m.plan_id = mp.id
    LEFT JOIN payments p ON m.id = p.membership_id
    WHERE m.user_id = ?
    ORDER BY m.created_at DESC
    LIMIT 10
");
$stmt->execute([$user_id]);
$membership_history = $stmt->fetchAll();
?>

<div class="membership-container">
    <div class="container-fluid">
        
        <!-- Page Header -->
        <div class="page-header mb-4">
            <div>
                <h1 class="page-title">
                    <i class="bi bi-card-checklist"></i>
                    My Membership
                </h1>
                <p class="page-subtitle">Manage your gym membership and view available plans</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-primary" id="btnViewPlans">
                    <i class="bi bi-grid-3x3-gap"></i> View All Plans
                </button>
            </div>
        </div>

        <!-- Current Membership Status -->
        <?php if ($current_membership): ?>
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="membership-card current-membership">
                    <div class="membership-card-header">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h4 class="membership-plan-name">
                                    <i class="bi bi-star-fill"></i>
                                    <?php echo htmlspecialchars($current_membership['plan_name']); ?>
                                </h4>
                                <p class="membership-description">
                                    <?php echo htmlspecialchars($current_membership['plan_description']); ?>
                                </p>
                            </div>
                            <div class="membership-status-badge">
                                <?php if ($current_membership['status'] === 'active'): ?>
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle"></i> Active
                                    </span>
                                <?php elseif ($current_membership['status'] === 'pending'): ?>
                                    <span class="badge bg-warning">
                                        <i class="bi bi-clock"></i> Pending
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($current_membership['payment_status'] === 'pending'): ?>
                                    <span class="badge bg-danger ms-2">
                                        <i class="bi bi-exclamation-circle"></i> Payment Pending
                                    </span>
                                <?php elseif ($current_membership['payment_status'] === 'confirmed'): ?>
                                    <span class="badge bg-success ms-2">
                                        <i class="bi bi-check2-all"></i> Paid
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="membership-card-body">
                        <div class="row g-3">
                            <!-- Membership Details -->
                            <div class="col-12 col-md-6 col-lg-3">
                                <div class="membership-info-box">
                                    <i class="bi bi-calendar-check info-icon"></i>
                                    <div class="info-content">
                                        <span class="info-label">Start Date</span>
                                        <span class="info-value">
                                            <?php echo $current_membership['start_date'] ? date('M d, Y', strtotime($current_membership['start_date'])) : 'N/A'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-12 col-md-6 col-lg-3">
                                <div class="membership-info-box">
                                    <i class="bi bi-calendar-x info-icon"></i>
                                    <div class="info-content">
                                        <span class="info-label">End Date</span>
                                        <span class="info-value">
                                            <?php echo $current_membership['end_date'] ? date('M d, Y', strtotime($current_membership['end_date'])) : 'N/A'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-12 col-md-6 col-lg-3">
                                <div class="membership-info-box">
                                    <i class="bi bi-hourglass-split info-icon"></i>
                                    <div class="info-content">
                                        <span class="info-label">Days Remaining</span>
                                        <span class="info-value text-warning"><?php echo $days_remaining; ?> days</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-12 col-md-6 col-lg-3">
                                <div class="membership-info-box">
                                    <i class="bi bi-cash-coin info-icon"></i>
                                    <div class="info-content">
                                        <span class="info-label">Plan Price</span>
                                        <span class="info-value text-success">₱<?php echo number_format($current_membership['plan_price'], 2); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Progress Bar -->
                        <div class="membership-progress mt-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="progress-label">Membership Progress</span>
                                <span class="progress-percentage"><?php echo number_format($progress_percentage, 1); ?>%</span>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar-fill" style="width: <?php echo $progress_percentage; ?>%"></div>
                            </div>
                            <div class="d-flex justify-content-between mt-2">
                                <small class="text-muted"><?php echo $days_used; ?> days used</small>
                                <small class="text-muted"><?php echo $current_membership['duration_days']; ?> days total</small>
                            </div>
                        </div>

                        <!-- Pending Payment Alert -->
                        <?php if ($current_membership['payment_status'] === 'pending'): ?>
                        <div class="alert alert-warning mt-3 mb-0">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <strong>Payment Required:</strong> Please visit the gym counter to complete your payment of 
                            <strong>₱<?php echo number_format($current_membership['payment_amount'], 2); ?></strong> 
                            to activate your membership.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <!-- No Active Membership -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="no-membership-card">
                    <i class="bi bi-inbox"></i>
                    <h3>No Active Membership</h3>
                    <p>You don't have an active membership plan. Choose from our available plans below to get started!</p>
                    <button class="btn btn-primary btn-lg" id="btnBrowsePlans">
                        <i class="bi bi-search"></i> Browse Available Plans
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Available Plans -->
        <div class="row g-4 mb-4" id="availablePlansSection">
            <div class="col-12">
                <div class="section-header">
                    <h3><i class="bi bi-grid-3x3-gap"></i> Available Membership Plans</h3>
                    <p>Choose the plan that fits your fitness goals</p>
                </div>
            </div>

            <?php foreach ($available_plans as $plan): ?>
            <?php 
                // Determine if this is a best value plan
                $isBestValue = ($plan['duration_days'] >= 90);
                $isPopular = ($plan['duration_days'] == 30); // Monthly plans are usually popular
                $dailyRate = $plan['price'] / $plan['duration_days'];
            ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="plan-card" data-plan-id="<?php echo $plan['id']; ?>">
                    <?php if ($isPopular): ?>
                        <div class="plan-badge badge-popular">
                            <i class="bi bi-star-fill"></i> Most Popular
                        </div>
                    <?php elseif ($isBestValue): ?>
                        <div class="plan-badge badge-value">
                            <i class="bi bi-gem"></i> Best Value
                        </div>
                    <?php endif; ?>
                    
                    <div class="plan-card-header">
                        <h4 class="plan-name"><?php echo htmlspecialchars($plan['name']); ?></h4>
                        <div class="plan-price">
                            <span class="price-currency">₱</span>
                            <span class="price-amount"><?php echo number_format($plan['price'], 0); ?></span>
                        </div>
                        <div class="plan-duration">
                            <i class="bi bi-calendar3"></i>
                            <?php echo $plan['duration_days']; ?> Days
                        </div>
                    </div>
                    <div class="plan-card-body">
                        <p class="plan-description"><?php echo htmlspecialchars($plan['description']); ?></p>
                        
                        <ul class="plan-features">
                            <!-- Base features for all plans -->
                            <li><i class="bi bi-check-circle-fill"></i> Full Gym Access</li>
                            <li><i class="bi bi-check-circle-fill"></i> Locker Room</li>
                            <li><i class="bi bi-check-circle-fill"></i> Free WiFi</li>
                            <li><i class="bi bi-check-circle-fill"></i> <?php echo $plan['duration_days']; ?> Days Validity</li>
                            
                            <!-- Additional features based on duration -->
                            <?php if ($plan['duration_days'] >= 90): ?>
                                <li class="premium-feature">
                                    <i class="bi bi-check-circle-fill text-success"></i> 
                                    <strong>Free Personal Training</strong>
                                </li>
                            <?php endif; ?>
                            
                            <?php if ($plan['duration_days'] >= 180): ?>
                                <li class="premium-feature">
                                    <i class="bi bi-check-circle-fill text-success"></i> 
                                    <strong>Nutrition Plan</strong>
                                </li>
                            <?php endif; ?>
                        </ul>

                        <div class="plan-value-indicator">
                            <small class="text-muted">
                                <i class="bi bi-tag"></i>
                                Only ₱<?php echo number_format($dailyRate, 2); ?>/day
                            </small>
                        </div>
                    </div>
                    <div class="plan-card-footer">
                        <button class="btn btn-select-plan" 
                                data-plan-id="<?php echo $plan['id']; ?>"
                                data-plan-name="<?php echo htmlspecialchars($plan['name']); ?>"
                                data-plan-price="<?php echo $plan['price']; ?>"
                                data-plan-duration="<?php echo $plan['duration_days']; ?>">
                            <i class="bi bi-cart-plus"></i> Select This Plan
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Membership History -->
        <div class="row g-4">
            <div class="col-12">
                <div class="membership-card">
                    <div class="membership-card-header">
                        <h4><i class="bi bi-clock-history"></i> Membership History</h4>
                    </div>
                    <div class="membership-card-body p-0">
                        <?php if (count($membership_history) > 0): ?>
                        <div class="table-responsive">
                            <table class="table membership-history-table">
                                <thead>
                                    <tr>
                                        <th>Plan</th>
                                        <th>Duration</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Amount</th>
                                        <th>Payment Status</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($membership_history as $history): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo htmlspecialchars($history['plan_name']); ?></td>
                                        <td><?php echo $history['duration_days']; ?> days</td>
                                        <td><?php echo date('M d, Y', strtotime($history['start_date'])); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($history['end_date'])); ?></td>
                                        <td class="text-success fw-bold">₱<?php echo number_format($history['plan_price'], 2); ?></td>
                                        <td>
                                            <?php if ($history['payment_status'] === 'confirmed'): ?>
                                                <span class="badge bg-success">Paid</span>
                                            <?php elseif ($history['payment_status'] === 'pending'): ?>
                                                <span class="badge bg-warning">Pending</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($history['status'] === 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php elseif ($history['status'] === 'expired'): ?>
                                                <span class="badge bg-secondary">Expired</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p>No membership history found</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>