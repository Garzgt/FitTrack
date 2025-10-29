<!-- Hero Section -->
<section class="hero-section">
    <div class="hero-overlay"></div>
    <div class="hero-particles" id="particles-js"></div>
    <div class="hero-content">
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6 hero-text-col">
                    <div class="hero-badge animate-fade-down">
                        <i class="bi bi-award-fill me-2"></i>
                        <span>Transform Your Fitness Journey</span>
                    </div>
                    <h1 class="hero-title animate-fade-up">
                        Welcome to <span class="gradient-text">FitTrack</span>
                    </h1>
                    <p class="hero-subtitle animate-fade-up animation-delay-1">
                        The ultimate gym membership and attendance management system. 
                        Track your progress, manage your membership, and achieve your fitness goals with ease.
                    </p>
                    <div class="hero-stats-mini animate-fade-up animation-delay-2">
                        <div class="stat-mini">
                            <i class="bi bi-people-fill"></i>
                            <span><span class="stat-value" id="hero-total-members">0</span>+ Members</span>
                        </div>
                        <div class="stat-mini">
                            <i class="bi bi-graph-up-arrow"></i>
                            <span><span class="stat-value" id="hero-active-members">0</span> Active</span>
                        </div>
                        <div class="stat-mini">
                            <i class="bi bi-trophy-fill"></i>
                            <span><span class="stat-value" id="hero-total-plans">0</span> Plans</span>
                        </div>
                    </div>
                    <div class="hero-buttons animate-fade-up animation-delay-3">
                        <button class="btn btn-primary-hero" data-section="login">
                            <i class="bi bi-person-plus-fill me-2"></i>Get Started
                            <span class="btn-hover-effect"></span>
                        </button>
                        <button class="btn btn-secondary-hero" data-section="pricing">
                            <i class="bi bi-card-list me-2"></i>View Plans
                            <span class="btn-hover-effect"></span>
                        </button>
                    </div>
                </div>
                <div class="col-lg-6 hero-image-col animate-fade-left animation-delay-4">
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
                            <span>Attendance</span>
                        </div>
                        <div class="hero-dashboard-mockup">
                            <div class="mockup-header">
                                <div class="mockup-dots">
                                    <span></span><span></span><span></span>
                                </div>
                                <div class="mockup-title">FitTrack Dashboard</div>
                            </div>
                            <div class="mockup-content">
                                <div class="mockup-chart">
                                    <div class="chart-bar" style="height: 60%;"></div>
                                    <div class="chart-bar" style="height: 80%;"></div>
                                    <div class="chart-bar" style="height: 40%;"></div>
                                    <div class="chart-bar" style="height: 90%;"></div>
                                    <div class="chart-bar" style="height: 70%;"></div>
                                </div>
                                <div class="mockup-stats-row">
                                    <div class="mockup-stat">
                                        <i class="bi bi-activity"></i>
                                        <span>Active</span>
                                    </div>
                                    <div class="mockup-stat">
                                        <i class="bi bi-check-circle"></i>
                                        <span>Verified</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="scroll-indicator animate-bounce">
        <div class="mouse">
            <div class="wheel"></div>
        </div>
        <p>Scroll to explore</p>
    </div>
</section>

<!-- Live Statistics Section -->
<section class="stats-section">
    <div class="container">
        <div class="section-header text-center mb-5">
            <span class="section-badge">Real-Time Data</span>
            <h2 class="section-title">Live Gym Statistics</h2>
        </div>
        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-icon stat-icon-blue">
                    <i class="bi bi-people-fill"></i>
                    <div class="stat-icon-bg"></div>
                </div>
                <div class="stat-info">
                    <h3 class="stat-number" id="stat-total-members">0</h3>
                    <p class="stat-label">Total Members</p>
                    <div class="stat-progress">
                        <div class="progress-bar blue-progress"></div>
                    </div>
                </div>
            </div>
            <div class="stat-box">
                <div class="stat-icon stat-icon-green">
                    <i class="bi bi-person-check-fill"></i>
                    <div class="stat-icon-bg"></div>
                </div>
                <div class="stat-info">
                    <h3 class="stat-number" id="stat-active-members">0</h3>
                    <p class="stat-label">Active Members</p>
                    <div class="stat-progress">
                        <div class="progress-bar green-progress"></div>
                    </div>
                </div>
            </div>
            <div class="stat-box">
                <div class="stat-icon stat-icon-orange">
                    <i class="bi bi-card-checklist"></i>
                    <div class="stat-icon-bg"></div>
                </div>
                <div class="stat-info">
                    <h3 class="stat-number" id="stat-total-plans">0</h3>
                    <p class="stat-label">Membership Plans</p>
                    <div class="stat-progress">
                        <div class="progress-bar orange-progress"></div>
                    </div>
                </div>
            </div>
            <div class="stat-box">
                <div class="stat-icon stat-icon-purple">
                    <i class="bi bi-calendar-check-fill"></i>
                    <div class="stat-icon-bg"></div>
                </div>
                <div class="stat-info">
                    <h3 class="stat-number" id="stat-today-attendance">0</h3>
                    <p class="stat-label">Today's Check-ins</p>
                    <div class="stat-progress">
                        <div class="progress-bar purple-progress"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Preview Section -->
<section class="features-preview-section">
    <div class="container">
        <div class="section-header text-center">
            <span class="section-badge">Why Choose FitTrack</span>
            <h2 class="section-title">Everything You Need in One Place</h2>
            <p class="section-subtitle">Powerful features designed to enhance your gym experience</p>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon-wrapper icon-gradient-1">
                    <i class="bi bi-qr-code-scan"></i>
                </div>
                <h3 class="feature-title">QR Code Check-In</h3>
                <p class="feature-description">
                    Scan and go! Our contactless QR system makes checking in and out lightning fast.
                </p>
                <a href="#" class="feature-link" data-section="features">Learn More <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="feature-card">
                <div class="feature-icon-wrapper icon-gradient-2">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <h3 class="feature-title">Progress Tracking</h3>
                <p class="feature-description">
                    Monitor your attendance history and stay motivated with detailed analytics.
                </p>
                <a href="#" class="feature-link" data-section="features">Learn More <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="feature-card">
                <div class="feature-icon-wrapper icon-gradient-3">
                    <i class="bi bi-credit-card-fill"></i>
                </div>
                <h3 class="feature-title">Easy Payments</h3>
                <p class="feature-description">
                    Manage your membership payments seamlessly with transparent pricing and history.
                </p>
                <a href="#" class="feature-link" data-section="features">Learn More <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="feature-card">
                <div class="feature-icon-wrapper icon-gradient-4">
                    <i class="bi bi-calendar-event-fill"></i>
                </div>
                <h3 class="feature-title">Flexible Plans</h3>
                <p class="feature-description">
                    Choose from multiple membership plans that fit your schedule and budget.
                </p>
                <a href="#" class="feature-link" data-section="pricing">View Plans <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="feature-card">
                <div class="feature-icon-wrapper icon-gradient-5">
                    <i class="bi bi-shield-check"></i>
                </div>
                <h3 class="feature-title">Secure & Private</h3>
                <p class="feature-description">
                    Your data is protected with industry-standard security and encryption.
                </p>
                <a href="#" class="feature-link" data-section="features">Learn More <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="feature-card">
                <div class="feature-icon-wrapper icon-gradient-6">
                    <i class="bi bi-phone-fill"></i>
                </div>
                <h3 class="feature-title">Mobile Friendly</h3>
                <p class="feature-description">
                    Access your account anytime, anywhere on any device - fully responsive.
                </p>
                <a href="#" class="feature-link" data-section="features">Learn More <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="container">
        <div class="cta-box">
            <div class="cta-decoration">
                <div class="decoration-circle"></div>
                <div class="decoration-circle"></div>
            </div>
            <div class="cta-content">
                <h2 class="cta-title">Ready to Start Your Fitness Journey?</h2>
                <p class="cta-subtitle">Join thousands of members who trust FitTrack</p>
            </div>
            <div class="cta-buttons">
                <button class="btn btn-cta-primary" data-section="login">
                    <i class="bi bi-rocket-takeoff-fill me-2"></i>Join Now
                </button>
                <button class="btn btn-cta-secondary" data-section="pricing">
                    <i class="bi bi-info-circle me-2"></i>Learn More
                </button>
            </div>
        </div>
    </div>
</section>