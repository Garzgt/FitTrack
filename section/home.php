<?php
require_once '../config/db.php';

// Fetch real-time statistics
try {
    $totalMembers = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn();
    $activeMembers = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'member' AND status = 'active'")->fetchColumn();
    $totalPlans = $conn->query("SELECT COUNT(*) FROM membership_plans")->fetchColumn();
    $todayAttendance = $conn->query("SELECT COUNT(DISTINCT user_id) FROM attendance WHERE DATE(scan_time) = CURDATE()")->fetchColumn();
} catch (Exception $e) {
    $totalMembers = 0;
    $activeMembers = 0;
    $totalPlans = 0;
    $todayAttendance = 0;
}
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6 hero-text-col">
                    <div class="hero-badge" data-aos="fade-down">
                        <i class="bi bi-award-fill me-2"></i>
                        <span>Transform Your Fitness Journey</span>
                    </div>
                    <h1 class="hero-title" data-aos="fade-up" data-aos-delay="100">
                        Welcome to <span class="gradient-text">FitTrack</span>
                    </h1>
                    <p class="hero-subtitle" data-aos="fade-up" data-aos-delay="200">
                        The ultimate gym membership and attendance management system. 
                        Track your progress, manage your membership, and achieve your fitness goals with ease.
                    </p>
                    <div class="hero-stats-mini" data-aos="fade-up" data-aos-delay="300">
                        <div class="stat-mini">
                            <i class="bi bi-people-fill"></i>
                            <span><?= $totalMembers ?>+ Members</span>
                        </div>
                        <div class="stat-mini">
                            <i class="bi bi-graph-up-arrow"></i>
                            <span><?= $activeMembers ?> Active Today</span>
                        </div>
                        <div class="stat-mini">
                            <i class="bi bi-trophy-fill"></i>
                            <span><?= $totalPlans ?> Plans Available</span>
                        </div>
                    </div>
                    <div class="hero-buttons" data-aos="fade-up" data-aos-delay="400">
                        <button class="btn btn-primary-hero" data-section="login">
                            <i class="bi bi-person-plus-fill me-2"></i>Get Started
                        </button>
                        <button class="btn btn-secondary-hero" data-section="pricing">
                            <i class="bi bi-card-list me-2"></i>View Plans
                        </button>
                    </div>
                </div>
                <div class="col-lg-6 hero-image-col" data-aos="fade-left" data-aos-delay="500">
                    <div class="hero-image-wrapper">
                        <div class="floating-card card-1">
                            <i class="bi bi-qr-code-scan"></i>
                            <span>QR Check-In</span>
                        </div>
                        <div class="floating-card card-2">
                            <i class="bi bi-graph-up"></i>
                            <span>Track Progress</span>
                        </div>
                        <div class="floating-card card-3">
                            <i class="bi bi-calendar-check"></i>
                            <span>Smart Attendance</span>
                        </div>
                        <div class="hero-mockup">
                            <div class="mockup-screen">
                                <div class="mockup-header">
                                    <div class="mockup-dot"></div>
                                    <div class="mockup-dot"></div>
                                    <div class="mockup-dot"></div>
                                </div>
                                <div class="mockup-content">
                                    <div class="mockup-stat">
                                        <i class="bi bi-activity"></i>
                                        <span>Real-time Analytics</span>
                                    </div>
                                    <div class="progress-bar-mockup">
                                        <div class="progress-fill"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="scroll-indicator" data-aos="fade-up" data-aos-delay="600">
        <div class="mouse">
            <div class="wheel"></div>
        </div>
        <p>Scroll to explore</p>
    </div>
</section>

<!-- Live Statistics Section -->
<section class="stats-section" data-aos="fade-up">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-box" data-aos="zoom-in" data-aos-delay="100">
                <div class="stat-icon stat-icon-blue">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-number" data-target="<?= $totalMembers ?>">0</h3>
                    <p class="stat-label">Total Members</p>
                </div>
            </div>
            <div class="stat-box" data-aos="zoom-in" data-aos-delay="200">
                <div class="stat-icon stat-icon-green">
                    <i class="bi bi-person-check-fill"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-number" data-target="<?= $activeMembers ?>">0</h3>
                    <p class="stat-label">Active Members</p>
                </div>
            </div>
            <div class="stat-box" data-aos="zoom-in" data-aos-delay="300">
                <div class="stat-icon stat-icon-orange">
                    <i class="bi bi-card-checklist"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-number" data-target="<?= $totalPlans ?>">0</h3>
                    <p class="stat-label">Membership Plans</p>
                </div>
            </div>
            <div class="stat-box" data-aos="zoom-in" data-aos-delay="400">
                <div class="stat-icon stat-icon-purple">
                    <i class="bi bi-calendar-check-fill"></i>
                </div>
                <div class="stat-info">
                    <h3 class="stat-number" data-target="<?= $todayAttendance ?>">0</h3>
                    <p class="stat-label">Today's Check-ins</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Preview Section -->
<section class="features-preview-section">
    <div class="container">
        <div class="section-header text-center" data-aos="fade-up">
            <span class="section-badge">Why Choose FitTrack</span>
            <h2 class="section-title">Everything You Need in One Place</h2>
            <p class="section-subtitle">Powerful features designed to enhance your gym experience</p>
        </div>

        <div class="features-grid">
            <!-- Feature 1 -->
            <div class="feature-card" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-icon-wrapper icon-gradient-1">
                    <i class="bi bi-qr-code-scan"></i>
                </div>
                <h3 class="feature-title">QR Code Check-In</h3>
                <p class="feature-description">
                    Scan and go! Our contactless QR system makes checking in and out lightning fast.
                </p>
                <div class="feature-highlight">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Instant Access</span>
                </div>
            </div>

            <!-- Feature 2 -->
            <div class="feature-card" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-icon-wrapper icon-gradient-2">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <h3 class="feature-title">Progress Tracking</h3>
                <p class="feature-description">
                    Monitor your attendance history and stay motivated with detailed analytics.
                </p>
                <div class="feature-highlight">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Real-time Stats</span>
                </div>
            </div>

            <!-- Feature 3 -->
            <div class="feature-card" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-icon-wrapper icon-gradient-3">
                    <i class="bi bi-credit-card-fill"></i>
                </div>
                <h3 class="feature-title">Easy Payments</h3>
                <p class="feature-description">
                    Manage your membership payments seamlessly with transparent pricing and history.
                </p>
                <div class="feature-highlight">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Secure & Simple</span>
                </div>
            </div>

            <!-- Feature 4 -->
            <div class="feature-card" data-aos="fade-up" data-aos-delay="400">
                <div class="feature-icon-wrapper icon-gradient-4">
                    <i class="bi bi-calendar-event-fill"></i>
                </div>
                <h3 class="feature-title">Flexible Plans</h3>
                <p class="feature-description">
                    Choose from multiple membership plans that fit your schedule and budget.
                </p>
                <div class="feature-highlight">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Custom Options</span>
                </div>
            </div>

            <!-- Feature 5 -->
            <div class="feature-card" data-aos="fade-up" data-aos-delay="500">
                <div class="feature-icon-wrapper icon-gradient-5">
                    <i class="bi bi-shield-check"></i>
                </div>
                <h3 class="feature-title">Secure & Private</h3>
                <p class="feature-description">
                    Your data is protected with industry-standard security and encryption.
                </p>
                <div class="feature-highlight">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>100% Safe</span>
                </div>
            </div>

            <!-- Feature 6 -->
            <div class="feature-card" data-aos="fade-up" data-aos-delay="600">
                <div class="feature-icon-wrapper icon-gradient-6">
                    <i class="bi bi-phone-fill"></i>
                </div>
                <h3 class="feature-title">Mobile Friendly</h3>
                <p class="feature-description">
                    Access your account anytime, anywhere on any device - fully responsive.
                </p>
                <div class="feature-highlight">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>On-the-Go</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="how-it-works-section">
    <div class="container">
        <div class="section-header text-center" data-aos="fade-up">
            <span class="section-badge">Simple Process</span>
            <h2 class="section-title">Get Started in 3 Easy Steps</h2>
            <p class="section-subtitle">Join FitTrack and transform your fitness journey today</p>
        </div>

        <div class="steps-container">
            <div class="step-item" data-aos="fade-right" data-aos-delay="100">
                <div class="step-number">01</div>
                <div class="step-content">
                    <div class="step-icon">
                        <i class="bi bi-person-plus-fill"></i>
                    </div>
                    <h3 class="step-title">Create Account</h3>
                    <p class="step-description">
                        Sign up with your email, choose a membership plan, and verify your account instantly.
                    </p>
                </div>
                <div class="step-line"></div>
            </div>

            <div class="step-item" data-aos="fade-right" data-aos-delay="200">
                <div class="step-number">02</div>
                <div class="step-content">
                    <div class="step-icon">
                        <i class="bi bi-credit-card-2-front-fill"></i>
                    </div>
                    <h3 class="step-title">Choose Your Plan</h3>
                    <p class="step-description">
                        Select the perfect membership plan and complete payment at the gym counter.
                    </p>
                </div>
                <div class="step-line"></div>
            </div>

            <div class="step-item" data-aos="fade-right" data-aos-delay="300">
                <div class="step-number">03</div>
                <div class="step-content">
                    <div class="step-icon">
                        <i class="bi bi-qr-code"></i>
                    </div>
                    <h3 class="step-title">Start Training</h3>
                    <p class="step-description">
                        Use your QR code to check-in, track attendance, and enjoy all gym facilities!
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section" data-aos="zoom-in">
    <div class="container">
        <div class="cta-box">
            <div class="cta-content">
                <h2 class="cta-title">Ready to Start Your Fitness Journey?</h2>
                <p class="cta-subtitle">Join hundreds of members who trust FitTrack for their gym management</p>
            </div>
            <div class="cta-buttons">
                <button class="btn btn-cta-primary" data-section="login">
                    <i class="bi bi-rocket-takeoff-fill me-2"></i>Join Now
                </button>
                <button class="btn btn-cta-secondary" data-section="pricing">
                    <i class="bi bi-info-circle-fill me-2"></i>Learn More
                </button>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials-section">
    <div class="container">
        <div class="section-header text-center" data-aos="fade-up">
            <span class="section-badge">What Our Members Say</span>
            <h2 class="section-title">Success Stories</h2>
        </div>

        <div class="testimonials-grid">
            <div class="testimonial-card" data-aos="flip-left" data-aos-delay="100">
                <div class="testimonial-rating">
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                </div>
                <p class="testimonial-text">
                    "FitTrack made managing my gym membership so easy! The QR check-in is super fast and I love tracking my progress."
                </p>
                <div class="testimonial-author">
                    <div class="author-avatar">
                        <i class="bi bi-person-circle"></i>
                    </div>
                    <div class="author-info">
                        <h4 class="author-name">Sarah Johnson</h4>
                        <p class="author-role">Premium Member</p>
                    </div>
                </div>
            </div>

            <div class="testimonial-card" data-aos="flip-left" data-aos-delay="200">
                <div class="testimonial-rating">
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                </div>
                <p class="testimonial-text">
                    "The payment tracking and membership management features are incredible. Everything I need in one place!"
                </p>
                <div class="testimonial-author">
                    <div class="author-avatar">
                        <i class="bi bi-person-circle"></i>
                    </div>
                    <div class="author-info">
                        <h4 class="author-name">Mike Chen</h4>
                        <p class="author-role">Annual Member</p>
                    </div>
                </div>
            </div>

            <div class="testimonial-card" data-aos="flip-left" data-aos-delay="300">
                <div class="testimonial-rating">
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                </div>
                <p class="testimonial-text">
                    "Best gym management system I've used. Clean interface, responsive design, and excellent customer support!"
                </p>
                <div class="testimonial-author">
                    <div class="author-avatar">
                        <i class="bi bi-person-circle"></i>
                    </div>
                    <div class="author-info">
                        <h4 class="author-name">Emily Rodriguez</h4>
                        <p class="author-role">Monthly Member</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- AOS Animation Library -->
<link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css">
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>