<?php
require_once '../../config/db.php';

error_log("=== PLANS PAGE LOADED ===");

try {
    // Fetch all membership plans with statistics
    $plansQuery = "
        SELECT 
            mp.id,
            mp.name,
            mp.description,
            mp.duration_days,
            mp.price,
            mp.created_at,
            COUNT(DISTINCT m.user_id) as total_members,
            COUNT(DISTINCT CASE WHEN m.status = 'active' THEN m.user_id END) as active_members,
            COALESCE(SUM(CASE WHEN p.status = 'confirmed' THEN p.amount ELSE 0 END), 0) as total_revenue
        FROM membership_plans mp
        LEFT JOIN memberships m ON mp.id = m.plan_id
        LEFT JOIN payments p ON m.id = p.membership_id
        GROUP BY mp.id
        ORDER BY mp.price ASC
    ";
    
    $plans = $conn->query($plansQuery)->fetchAll(PDO::FETCH_ASSOC);
    error_log("✅ Plans found: " . count($plans));

    // Get overall statistics
    $totalPlans = count($plans);
    $totalRevenue = $conn->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'confirmed'")->fetchColumn();
    $totalMembers = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn();
    
    // Get most popular plan
    $popularPlanQuery = "
        SELECT mp.name, COUNT(m.id) as member_count
        FROM membership_plans mp
        LEFT JOIN memberships m ON mp.id = m.plan_id
        GROUP BY mp.id
        ORDER BY member_count DESC
        LIMIT 1
    ";
    $popularPlan = $conn->query($popularPlanQuery)->fetch(PDO::FETCH_ASSOC);
    $mostPopular = $popularPlan['name'] ?? 'N/A';

    error_log("Stats - Plans: $totalPlans | Revenue: ₱$totalRevenue | Members: $totalMembers");

} catch (Exception $e) {
    error_log("❌ ERROR in plans.php: " . $e->getMessage());
    $plans = [];
    $totalPlans = 0;
    $totalRevenue = 0;
    $totalMembers = 0;
    $mostPopular = 'N/A';
}
?>
<link rel="stylesheet" href="section/style/plans.css">

<div class="plans-container px-4 px-md-5">
    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="bi bi-card-list"></i></div>
                <div class="stat-label">Total Plans</div>
                <div class="stat-value"><?= $totalPlans ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-value">₱<?= number_format($totalRevenue, 0) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-orange">
                <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                <div class="stat-label">Total Members</div>
                <div class="stat-value"><?= $totalMembers ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-purple">
                <div class="stat-icon"><i class="bi bi-trophy"></i></div>
                <div class="stat-label">Most Popular</div>
                <div class="stat-value-small"><?= htmlspecialchars($mostPopular) ?></div>
            </div>
        </div>
    </div>

    <!-- Plans Management Panel -->
    <div class="row g-3">
        <div class="col-12">
            <div class="plans-panel">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="bi bi-card-checklist me-2"></i>Membership Plans
                    </h5>
                    <div class="header-actions">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="searchPlans" placeholder="Search plans..." autocomplete="off">
                        </div>
                        <button class="btn btn-add" onclick="addNewPlan()">
                            <i class="bi bi-plus-circle me-1"></i>Add Plan
                        </button>
                        <button class="btn btn-refresh" onclick="refreshPlans()">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                    </div>
                </div>

                <?php if (empty($plans)): ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <p>No membership plans found</p>
                        <button class="btn btn-primary mt-3" onclick="addNewPlan()">
                            <i class="bi bi-plus-circle me-1"></i>Create Your First Plan
                        </button>
                    </div>
                <?php else: ?>
                    <!-- Plans Grid -->
                    <div class="plans-grid" id="plansGrid">
                        <?php foreach ($plans as $index => $plan): ?>
                            <?php 
                                $isPopular = ($plan['total_members'] > 0 && $plan['total_members'] == $conn->query("SELECT MAX(member_count) FROM (SELECT COUNT(m.id) as member_count FROM memberships m GROUP BY m.plan_id) as counts")->fetchColumn());
                                $isBestValue = ($plan['duration_days'] >= 90);
                            ?>
                            <div class="plan-card" data-plan-id="<?= $plan['id'] ?>">
                                <?php if ($isPopular): ?>
                                    <div class="plan-badge badge-popular">
                                        <i class="bi bi-star-fill me-1"></i>Most Popular
                                    </div>
                                <?php elseif ($isBestValue): ?>
                                    <div class="plan-badge badge-value">
                                        <i class="bi bi-gem me-1"></i>Best Value
                                    </div>
                                <?php endif; ?>

                                <div class="plan-header">
                                    <h3 class="plan-name"><?= htmlspecialchars($plan['name']) ?></h3>
                                    <div class="plan-price">
                                        <span class="currency">₱</span>
                                        <span class="amount"><?= number_format($plan['price'], 0) ?></span>
                                    </div>
                                    <div class="plan-duration">
                                        <i class="bi bi-calendar3"></i>
                                        <?= $plan['duration_days'] ?> Days
                                    </div>
                                </div>

                                <div class="plan-body">
                                    <div class="plan-description">
                                        <?= htmlspecialchars($plan['description']) ?>
                                    </div>

                                    <div class="plan-stats">
                                        <div class="stat-item">
                                            <i class="bi bi-people"></i>
                                            <div class="stat-info">
                                                <span class="stat-value"><?= $plan['total_members'] ?></span>
                                                <span class="stat-label">Total Members</span>
                                            </div>
                                        </div>
                                        <div class="stat-item">
                                            <i class="bi bi-person-check"></i>
                                            <div class="stat-info">
                                                <span class="stat-value"><?= $plan['active_members'] ?></span>
                                                <span class="stat-label">Active</span>
                                            </div>
                                        </div>
                                        <div class="stat-item">
                                            <i class="bi bi-cash-coin"></i>
                                            <div class="stat-info">
                                                <span class="stat-value">₱<?= number_format($plan['total_revenue'], 0) ?></span>
                                                <span class="stat-label">Revenue</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="plan-features">
                                        <div class="feature-item">
                                            <i class="bi bi-check-circle-fill"></i>
                                            <span>Full Gym Access</span>
                                        </div>
                                        <div class="feature-item">
                                            <i class="bi bi-check-circle-fill"></i>
                                            <span>Locker Room</span>
                                        </div>
                                        <div class="feature-item">
                                            <i class="bi bi-check-circle-fill"></i>
                                            <span>Free WiFi</span>
                                        </div>
                                        <?php if ($plan['duration_days'] >= 90): ?>
                                            <div class="feature-item">
                                                <i class="bi bi-check-circle-fill text-success"></i>
                                                <span>Free Personal Training</span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($plan['duration_days'] >= 180): ?>
                                            <div class="feature-item">
                                                <i class="bi bi-check-circle-fill text-success"></i>
                                                <span>Nutrition Plan</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="plan-meta">
                                        <small class="text-muted">
                                            Created: <?= date('M d, Y', strtotime($plan['created_at'])) ?>
                                        </small>
                                    </div>
                                </div>

                                <div class="plan-footer">
                                    <button class="btn-action btn-edit" onclick="editPlan(<?= $plan['id'] ?>)" title="Edit Plan">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button class="btn-action btn-view" onclick="viewPlanDetails(<?= $plan['id'] ?>)" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button class="btn-action btn-duplicate" onclick="duplicatePlan(<?= $plan['id'] ?>)" title="Duplicate Plan">
                                        <i class="bi bi-files"></i>
                                    </button>
                                    <button class="btn-action btn-delete" onclick="deletePlan(<?= $plan['id'] ?>, '<?= htmlspecialchars($plan['name']) ?>')" title="Delete Plan">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Plan Modal -->
<div class="modal fade" id="planModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="planModalTitle">
                    <i class="bi bi-plus-circle me-2"></i>Add New Plan
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="planForm">
                    <input type="hidden" name="plan_id" id="plan_id">
                    
                    <div class="form-group">
                        <label>Plan Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="plan_name" placeholder="e.g., Monthly Plan" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="description" id="plan_description" rows="3" placeholder="Brief description of the plan" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Duration (Days) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="duration_days" id="plan_duration" min="1" placeholder="30" required>
                                <small class="text-muted">e.g., 30 for monthly, 90 for quarterly</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Price (₱) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="price" id="plan_price" min="0" step="0.01" placeholder="1500.00" required>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Save Plan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Plan Details Modal -->
<div class="modal fade" id="planDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>Plan Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="planDetailsContent">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize plans page
if (typeof window.initPlansPage === 'function') {
    window.initPlansPage();
}
</script>