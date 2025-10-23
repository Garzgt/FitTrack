<div class="ft-login-section">
    <!-- Subtle animated SVG background -->
    <div class="ft-login-bg-anim"></div>
    <div class="container d-flex justify-content-center align-items-center min-vh-100">
        <div class="ft-login-card">
            <div class="ft-login-avatar mb-2">
                <img src="img/logo.png" alt="FitTrack Logo">
            </div>
            <div class="ft-login-welcome text-center mb-1">
                Welcome back!
            </div>
            <div class="ft-login-quote mb-4 text-center">
                "Ready to crush your fitness goals?"
            </div>
            <form id="ft-login-form" autocomplete="off">
                <div class="mb-3">
                    <label for="ft-login-username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="ft-login-username" placeholder="Enter your username" required>
                </div>
                <div class="mb-3 position-relative">
                    <label for="ft-login-password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="ft-login-password" placeholder="Enter your password" required>
                    <span class="ft-login-showpass" id="ft-login-showpass" title="Show/Hide Password">
                        <i class="bi bi-eye"></i>
                    </span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="ft-login-remember">
                        <label class="form-check-label" for="ft-login-remember">Remember Me</label>
                    </div>
                    <a href="#" class="ft-login-forgot text-decoration-none">Forgot password?</a>
                </div>
                <button type="submit" class="btn ft-login-btn w-100 mb-2">Login</button>
              
                <div class="ft-login-progressbar mb-2">
                    <div class="ft-login-progress" style="width: 80%"></div>
                </div>
                <div class="ft-login-funfact text-center mb-2">
                    <i class="bi bi-bar-chart-line"></i> 80% of FitTrack users check in 3x a week!
                </div>
            </form>
            <div class="text-center mt-3">
                <span class="ft-login-register-text">Don't have an account?</span>
                <button class="btn btn-link ft-login-register-btn" id="ft-login-register-btn">Register</button>
            </div>
        </div>
    </div>

    <!-- Register Modal -->
    <div class="ft-register-modal" id="ft-register-modal">
        <div class="ft-register-modal-content">
            <span class="ft-register-modal-close" id="ft-register-modal-close">&times;</span>
            <h3 class="mb-3 text-center">Register as Member</h3>
            <form id="ft-register-form" autocomplete="off">
                <div class="mb-2">
                    <label for="ft-register-username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="ft-register-username" placeholder="Choose a username" required>
                </div>
                <div class="mb-2">
                    <label for="ft-register-email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="ft-register-email" placeholder="Enter your email" required>
                </div>
                <div class="mb-2 position-relative">
                    <label for="ft-register-password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="ft-register-password" placeholder="Create a password" required>
                    <span class="ft-login-showpass" id="ft-register-showpass" title="Show/Hide Password">
                        <i class="bi bi-eye"></i>
                    </span>
                </div>
                <div class="mb-3 position-relative">
                    <label for="ft-register-confirm" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control" id="ft-register-confirm" placeholder="Confirm your password" required>
                    <span class="ft-login-showpass" id="ft-register-showpass2" title="Show/Hide Password">
                        <i class="bi bi-eye"></i>
                    </span>
                </div>
                <button type="submit" class="btn ft-login-btn w-100">Register</button>
            </form>
        </div>
    </div>
</div>