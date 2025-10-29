<?php
require_once '../config/db.php';

// Get all membership plans
try {
    $stmt = $conn->prepare("
        SELECT * FROM membership_plans 
        ORDER BY price ASC
    ");
    $stmt->execute();
    $plans = $stmt->fetchAll();
} catch (PDOException $e) {
    $plans = [];
}

// Find most popular plan (most members)
$popular_plan_id = null;
try {
    $stmt = $conn->prepare("
        SELECT plan_id, COUNT(*) as member_count 
        FROM memberships 
        GROUP BY plan_id 
        ORDER BY member_count DESC 
        LIMIT 1
    ");
    $stmt->execute();
    $popular = $stmt->fetch();
    $popular_plan_id = $popular['plan_id'] ?? null;
} catch (PDOException $e) {
    $popular_plan_id = null;
}
?>

<div class="ft-pricing-section">
    <div class="container py-5">
        <div class="text-center mb-5">
            <h1 class="ft-pricing-title">Choose Your Plan</h1>
            <p class="ft-pricing-subtitle">Flexible membership options to fit your fitness goals</p>
        </div>

        <div class="row justify-content-center g-4">
            <?php if (empty($plans)): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="bi bi-info-circle me-2"></i>
                        No membership plans available at the moment. Please check back later.
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($plans as $index => $plan): ?>
                    <?php 
                        $is_popular = ($plan['id'] == $popular_plan_id);
                        $daily_rate = $plan['price'] / $plan['duration_days'];
                    ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="ft-pricing-card <?php echo $is_popular ? 'ft-pricing-popular' : ''; ?>" 
                             data-plan-id="<?php echo $plan['id']; ?>"
                             style="animation-delay: <?php echo $index * 0.1; ?>s">
                            
                            <?php if ($is_popular): ?>
                                <div class="ft-popular-tag">
                                    <i class="bi bi-star-fill"></i> Most Popular
                                </div>
                            <?php endif; ?>
                            
                            <div class="ft-pricing-badge"><?php echo htmlspecialchars($plan['name']); ?></div>
                            
                            <div class="ft-pricing-price">
                                <span class="ft-pricing-currency">₱</span><?php echo number_format($plan['price'], 0); ?>
                                <span class="ft-pricing-duration">/<?php echo $plan['duration_days']; ?> days</span>
                            </div>
                            
                            <div class="ft-pricing-desc">
                                <?php echo htmlspecialchars($plan['description']); ?>
                            </div>

                            <div class="ft-pricing-value">
                                <i class="bi bi-tag"></i>
                                Only ₱<?php echo number_format($daily_rate, 2); ?>/day
                            </div>

                            <div class="ft-pricing-features">
                                <!-- Base features for ALL plans (EXACT match with admin) -->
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
                                
                                <!-- Premium features based on duration (EXACT match with admin) -->
                                <?php if ($plan['duration_days'] >= 90): ?>
                                    <div class="feature-item premium-feature">
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                        <span>Free Personal Training</span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($plan['duration_days'] >= 180): ?>
                                    <div class="feature-item premium-feature">
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                        <span>Nutrition Plan</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <button class="btn ft-pricing-btn" 
                                    onclick="choosePlan(<?php echo $plan['id']; ?>, '<?php echo htmlspecialchars($plan['name'], ENT_QUOTES); ?>', <?php echo $plan['price']; ?>)">
                                Choose Plan
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Additional Info -->
        <div class="row mt-5">
            <div class="col-12 text-center">
                <p class="ft-pricing-note">
                    <i class="bi bi-info-circle"></i>
                    All plans include unlimited access during operating hours. 
                    <a href="#" data-section="aboutus" class="ft-pricing-link">Learn more</a>
                </p>
            </div>
        </div>
    </div>
</div>