<?php
// Initialize variables with default values
$totalMembers = 150;
$activeMembers = 120;
$todayAttendance = 45;
$totalPlans = 4;
$recentMembers = [];
$dbConnected = false;

// Try to connect to database (but don't break if it fails)
try {
    if (file_exists(__DIR__ . '/../config/db.php')) {
        require_once __DIR__ . '/../config/db.php';
        
        if (isset($conn)) {
            $totalMembers = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn();
            $activeMembers = (int)$conn->query("SELECT COUNT(*) FROM memberships WHERE status = 'active'")->fetchColumn();
            $todayAttendance = (int)$conn->query("SELECT COUNT(DISTINCT user_id) FROM attendance WHERE DATE(scan_time) = CURDATE()")->fetchColumn();
            $totalPlans = (int)$conn->query("SELECT COUNT(*) FROM membership_plans")->fetchColumn();
            
            $recentMembers = $conn->query("
                SELECT u.full_name, u.created_at, mp.name as plan_name
                FROM users u
                LEFT JOIN memberships m ON u.id = m.user_id
                LEFT JOIN membership_plans mp ON m.plan_id = mp.id
                WHERE u.role = 'member'
                ORDER BY u.created_at DESC
                LIMIT 3
            ")->fetchAll(PDO::FETCH_ASSOC);
            
            $dbConnected = true;
        }
    }
} catch (Exception $e) {
    // Silently fail and use default values
    error_log("Home page DB error: " . $e->getMessage());
}
?>

<!-- Hero Section -->
<section class="fittrack-hero" style="position: relative; min-height: 100vh; display: flex; align-items: center; background: linear-gradient(135deg, #1a1b1e 0%, #23252a 100%); overflow: hidden;">
    <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: url('img/gym-bg.jpg') center/cover; opacity: 0.15; z-index: 0;"></div>
    
    <div class="container" style="position: relative; z-index: 1;">
        <div class="row align-items-center min-vh-100 py-5">
            <!-- Logo Column -->
            <div class="col-12 col-lg-4 text-center mb-5 mb-lg-0" data-aos="fade-right">
                <div style="position: relative; display: inline-block;">
                    <img src="img/logo.png" alt="FitTrack Logo" style="width: 100%; max-width: 350px; filter: drop-shadow(0 10px 40px rgba(255, 127, 80, 0.6)); animation: floatLogo 3s ease-in-out infinite;">
                </div>
            </div>
            
            <!-- Content Column -->
            <div class="col-12 col-lg-8 text-center text-lg-start" data-aos="fade-left" data-aos-delay="200">
                <h1 style="font-size: clamp(2rem, 5vw, 3.5rem); font-weight: 800; color: white; margin-bottom: 1.5rem;">
                    Track Your <span style="background: linear-gradient(135deg, #ff7f50 0%, #ff6347 50%, #ff4500 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Fitness Journey</span> Effortlessly
                </h1>
                
                <p style="font-size: clamp(1rem, 2vw, 1.25rem); color: #ccc; margin-bottom: 2rem;">
                    FitTrack helps you manage your gym membership, attendance, and payments—all in one powerful platform.
                </p>
                
                <!-- Mini Stats -->
                <div style="display: flex; gap: 2rem; flex-wrap: wrap; justify-content: center; justify-content-lg-start; margin-bottom: 2rem;">
                    <div style="display: flex; flex-direction: column; align-items: center;">
                        <i class="bi bi-people-fill" style="font-size: 2rem; color: #ff7f50; margin-bottom: 0.5rem;"></i>
                        <span style="font-size: 1.8rem; font-weight: 700; color: #fff;"><?= number_format($totalMembers) ?>+</span>
                        <small style="color: #888;">Members</small>
                    </div>
                    <div style="display: flex; flex-direction: column; align-items: center;">
                        <i class="bi bi-check-circle-fill" style="font-size: 2rem; color: #27ae60; margin-bottom: 0.5rem;"></i>
                        <span style="font-size: 1.8rem; font-weight: 700; color: #fff;"><?= number_format($activeMembers) ?></span>
                        <small style="color: #888;">Active</small>
                    </div>
                    <div style="display: flex; flex-direction: column; align-items: center;">
                        <i class="bi bi-calendar-check" style="font-size: 2rem; color: #3498db; margin-bottom: 0.5rem;"></i>
                        <span style="font-size: 1.8rem; font-weight: 700; color: #fff;"><?= number_format($todayAttendance) ?></span>
                        <small style="color: #888;">Today</small>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div style="display: flex; gap: 1rem; flex-wrap: wrap; justify-content: center; justify-content-lg-start;">
                    <a href="#" class="btn btn-lg" data-section="login" 
                       style="background: linear-gradient(135deg, #ff7f50, #ff6347); border: none; color: white; padding: 0.9rem 2.5rem; border-radius: 30px; font-weight: 600; text-decoration: none; box-shadow: 0 4px 15px rgba(255, 127, 80, 0.3); transition: all 0.3s;">
                        <i class="bi bi-rocket-takeoff me-2"></i>Get Started Now
                    </a>
                    <a href="#" class="btn btn-lg" data-section="pricing" 
                       style="background: #23252a; border: 2px solid #2a2c30; color: white; padding: 0.9rem 2.5rem; border-radius: 30px; font-weight: 600; text-decoration: none; transition: all 0.3s;">
                        <i class="bi bi-tag me-2"></i>View Pricing
                    </a>
                    <a href="#" class="btn btn-outline-light btn-lg" data-section="aboutus" 
                       style="padding: 0.9rem 2.5rem; border-radius: 30px; font-weight: 600; text-decoration: none;">
                        <i class="bi bi-info-circle me-2"></i>Learn More
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scroll Indicator -->
    <div style="position: absolute; bottom: 30px; left: 50%; transform: translateX(-50%); animation: bounce 2s infinite;">
        <i class="bi bi-chevron-down" style="font-size: 2rem; color: #ff7f50;"></i>
    </div>
</section>

<!-- Stats Counter Section -->
<section style="background: linear-gradient(135deg, #23252a 0%, #1a1b1e 100%); padding: 4rem 0;">
    <div class="container py-4">
        <div class="row g-4">
            <div class="col-6 col-md-3" data-aos="fade-up" data-aos-delay="100">
                <div style="background: linear-gradient(145deg, #2a2c30, #1e1f22); border: 2px solid rgba(255, 127, 80, 0.2); border-radius: 20px; padding: 2.5rem 1.5rem; text-align: center; transition: all 0.4s;">
                    <i class="bi bi-people" style="font-size: 3.5rem; color: #ff7f50; margin-bottom: 1rem; display: block;"></i>
                    <div class="stat-number" data-target="<?= $totalMembers ?>" style="font-size: 3rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">0</div>
                    <div style="font-size: 1rem; color: #888; font-weight: 500;">Total Members</div>
                </div>
            </div>
            
            <div class="col-6 col-md-3" data-aos="fade-up" data-aos-delay="200">
                <div style="background: linear-gradient(145deg, #2a2c30, #1e1f22); border: 2px solid rgba(39, 174, 96, 0.2); border-radius: 20px; padding: 2.5rem 1.5rem; text-align: center; transition: all 0.4s;">
                    <i class="bi bi-person-check" style="font-size: 3.5rem; color: #27ae60; margin-bottom: 1rem; display: block;"></i>
                    <div class="stat-number" data-target="<?= $activeMembers ?>" style="font-size: 3rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">0</div>
                    <div style="font-size: 1rem; color: #888; font-weight: 500;">Active Members</div>
                </div>
            </div>
            
            <div class="col-6 col-md-3" data-aos="fade-up" data-aos-delay="300">
                <div style="background: linear-gradient(145deg, #2a2c30, #1e1f22); border: 2px solid rgba(52, 152, 219, 0.2); border-radius: 20px; padding: 2.5rem 1.5rem; text-align: center; transition: all 0.4s;">
                    <i class="bi bi-calendar-event" style="font-size: 3.5rem; color: #3498db; margin-bottom: 1rem; display: block;"></i>
                    <div class="stat-number" data-target="<?= $todayAttendance ?>" style="font-size: 3rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">0</div>
                    <div style="font-size: 1rem; color: #888; font-weight: 500;">Today's Attendance</div>
                </div>
            </div>
            
            <div class="col-6 col-md-3" data-aos="fade-up" data-aos-delay="400">
                <div style="background: linear-gradient(145deg, #2a2c30, #1e1f22); border: 2px solid rgba(243, 156, 18, 0.2); border-radius: 20px; padding: 2.5rem 1.5rem; text-align: center; transition: all 0.4s;">
                    <i class="bi bi-card-list" style="font-size: 3.5rem; color: #f39c12; margin-bottom: 1rem; display: block;"></i>
                    <div class="stat-number" data-target="<?= $totalPlans ?>" style="font-size: 3rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">0</div>
                    <div style="font-size: 1rem; color: #888; font-weight: 500;">Membership Plans</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section style="background: #18191c; padding: 5rem 0;">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 style="font-size: clamp(2rem, 4vw, 3rem); font-weight: 700; margin-bottom: 1rem; color: white;">
                Why Choose <span style="background: linear-gradient(135deg, #ff7f50 0%, #ff6347 50%, #ff4500 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">FitTrack</span>?
            </h2>
            <p style="font-size: 1.1rem; color: #888;">Experience the future of gym management with our cutting-edge features</p>
        </div>
        
        <div class="row g-4">
            <div class="col-12 col-sm-6 col-lg-3" data-aos="zoom-in" data-aos-delay="100">
                <div style="background: linear-gradient(145deg, #23252a, #1e1f22); border: 2px solid #2a2c30; border-radius: 16px; padding: 2.5rem 1.5rem; text-align: center; height: 100%; transition: all 0.4s;">
                    <div style="width: 80px; height: 80px; margin: 0 auto 1.5rem; background: linear-gradient(135deg, rgba(255, 127, 80, 0.2), rgba(255, 99, 71, 0.2)); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-qr-code-scan" style="font-size: 2.5rem; color: #ff7f50;"></i>
                    </div>
                    <h5 style="font-size: 1.3rem; font-weight: 700; color: #fff; margin-bottom: 1rem;">QR Check-in</h5>
                    <p style="font-size: 0.95rem; color: #aaa; margin: 0;">Fast, contactless entry and exit with your phone. No more waiting in lines!</p>
                </div>
            </div>
            
            <div class="col-12 col-sm-6 col-lg-3" data-aos="zoom-in" data-aos-delay="200">
                <div style="background: linear-gradient(145deg, #23252a, #1e1f22); border: 2px solid #2a2c30; border-radius: 16px; padding: 2.5rem 1.5rem; text-align: center; height: 100%; transition: all 0.4s;">
                    <div style="width: 80px; height: 80px; margin: 0 auto 1.5rem; background: linear-gradient(135deg, rgba(39, 174, 96, 0.2), rgba(46, 204, 113, 0.2)); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-credit-card" style="font-size: 2.5rem; color: #27ae60;"></i>
                    </div>
                    <h5 style="font-size: 1.3rem; font-weight: 700; color: #fff; margin-bottom: 1rem;">Payment Tracking</h5>
                    <p style="font-size: 0.95rem; color: #aaa; margin: 0;">Monitor your payment status and history with ease and transparency.</p>
                </div>
            </div>
            
            <div class="col-12 col-sm-6 col-lg-3" data-aos="zoom-in" data-aos-delay="300">
                <div style="background: linear-gradient(145deg, #23252a, #1e1f22); border: 2px solid #2a2c30; border-radius: 16px; padding: 2.5rem 1.5rem; text-align: center; height: 100%; transition: all 0.4s;">
                    <div style="width: 80px; height: 80px; margin: 0 auto 1.5rem; background: linear-gradient(135deg, rgba(52, 152, 219, 0.2), rgba(41, 128, 185, 0.2)); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-bar-chart-line" style="font-size: 2.5rem; color: #3498db;"></i>
                    </div>
                    <h5 style="font-size: 1.3rem; font-weight: 700; color: #fff; margin-bottom: 1rem;">Progress Reports</h5>
                    <p style="font-size: 0.95rem; color: #aaa; margin: 0;">Track your attendance and membership progress with detailed analytics.</p>
                </div>
            </div>
            
            <div class="col-12 col-sm-6 col-lg-3" data-aos="zoom-in" data-aos-delay="400">
                <div style="background: linear-gradient(145deg, #23252a, #1e1f22); border: 2px solid #2a2c30; border-radius: 16px; padding: 2.5rem 1.5rem; text-align: center; height: 100%; transition: all 0.4s;">
                    <div style="width: 80px; height: 80px; margin: 0 auto 1.5rem; background: linear-gradient(135deg, rgba(155, 89, 182, 0.2), rgba(142, 68, 173, 0.2)); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-shield-check" style="font-size: 2.5rem; color: #9b59b6;"></i>
                    </div>
                    <h5 style="font-size: 1.3rem; font-weight: 700; color: #fff; margin-bottom: 1rem;">Secure & Reliable</h5>
                    <p style="font-size: 0.95rem; color: #aaa; margin: 0;">Your data is protected with enterprise-level security measures.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Recent Members Section -->
<?php if (!empty($recentMembers)): ?>
<section style="background: linear-gradient(135deg, #23252a 0%, #1a1b1e 100%); padding: 5rem 0;">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 style="font-size: clamp(2rem, 4vw, 3rem); font-weight: 700; color: white; margin-bottom: 1rem;">
                Recent <span style="background: linear-gradient(135deg, #ff7f50 0%, #ff6347 50%, #ff4500 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Joiners</span>
            </h2>
            <p style="font-size: 1.1rem; color: #888;">Welcome our newest members to the FitTrack family!</p>
        </div>
        
        <div class="row g-4 justify-content-center">
            <?php foreach ($recentMembers as $index => $member): ?>
            <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= ($index + 1) * 100 ?>">
                <div style="background: linear-gradient(145deg, #2a2c30, #1e1f22); border: 2px solid rgba(255, 127, 80, 0.2); border-radius: 16px; padding: 2rem; text-align: center;">
                    <i class="bi bi-person-circle" style="font-size: 5rem; color: #ff7f50; margin-bottom: 1rem; display: block;"></i>
                    <h6 style="font-size: 1.2rem; font-weight: 700; color: #fff; margin-bottom: 0.5rem;"><?= htmlspecialchars($member['full_name']) ?></h6>
                    <p style="color: #aaa; margin-bottom: 0.5rem;">
                        <i class="bi bi-award me-1"></i>
                        <?= htmlspecialchars($member['plan_name'] ?? 'No Plan') ?>
                    </p>
                    <small style="font-size: 0.85rem; color: #666;">
                        <i class="bi bi-calendar-plus me-1"></i>
                        Joined <?= date('M d, Y', strtotime($member['created_at'])) ?>
                    </small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Contact Section -->
<section style="background: #18191c; padding: 4rem 0;">
    <div class="container">
        <div data-aos="fade-up" style="background: linear-gradient(145deg, #23252a, #1e1f22); border: 2px solid rgba(255, 127, 80, 0.3); border-radius: 20px; padding: 3rem;">
            <div class="row align-items-center g-4">
                <div class="col-12 col-md-6 text-center text-md-start">
                    <h3 style="font-size: 2rem; font-weight: 700; color: white; margin-bottom: 0.5rem;">
                        Need Help? <span style="background: linear-gradient(135deg, #ff7f50 0%, #ff6347 50%, #ff4500 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Contact Us</span>
                    </h3>
                    <p style="color: #888; margin: 0;">Our support team is here to assist you 24/7</p>
                </div>
                <div class="col-12 col-md-6">
                    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                        <div style="display: flex; align-items: center; gap: 1.5rem; background: rgba(255, 127, 80, 0.1); padding: 1.5rem; border-radius: 12px;">
                            <i class="bi bi-envelope-fill" style="font-size: 2rem; color: #ff7f50;"></i>
                            <div>
                                <strong style="display: block; color: #fff; font-size: 1.1rem; margin-bottom: 0.3rem;">Email</strong>
                                <p style="margin: 0; color: #aaa;">support@fittrack.com</p>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 1.5rem; background: rgba(255, 127, 80, 0.1); padding: 1.5rem; border-radius: 12px;">
                            <i class="bi bi-telephone-fill" style="font-size: 2rem; color: #ff7f50;"></i>
                            <div>
                                <strong style="display: block; color: #fff; font-size: 1.1rem; margin-bottom: 0.3rem;">Phone</strong>
                                <p style="margin: 0; color: #aaa;">+1 234 567 8900</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Animations & Scripts -->
<style>
@keyframes floatLogo {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-20px); }
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% { transform: translateX(-50%) translateY(0); }
    40% { transform: translateX(-50%) translateY(-10px); }
    60% { transform: translateX(-50%) translateY(-5px); }
}

.fittrack-hero a:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(255, 127, 80, 0.5) !important;
}
</style>

<script>
console.log('✅ Home page loaded successfully');
console.log('Database connected:', <?= $dbConnected ? 'true' : 'false' ?>);

// Initialize home section
if (typeof initHomeSection === 'function') {
    initHomeSection();
} else {
    // Fallback counter animation if home.js not loaded
    document.addEventListener('DOMContentLoaded', function() {
        const counters = document.querySelectorAll('.stat-number[data-target]');
        counters.forEach(counter => {
            const target = parseInt(counter.getAttribute('data-target'));
            const duration = 2000;
            const step = target / (duration / 16);
            let current = 0;
            
            const updateCounter = () => {
                current += step;
                if (current < target) {
                    counter.textContent = Math.floor(current).toLocaleString();
                    requestAnimationFrame(updateCounter);
                } else {
                    counter.textContent = target.toLocaleString();
                }
            };
            
            // Start animation when visible
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        updateCounter();
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.5 });
            
            observer.observe(counter);
        });
    });
}
</script>