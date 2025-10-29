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
          <label for="ft-login-username" class="form-label">Username/Email</label>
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
      </form>
      <div class="text-center mt-3">
        <span class="ft-login-register-text">Don't have an account?</span>
        <button class="btn btn-link ft-login-register-btn" id="ft-login-register-btn">Register</button>
      </div>
    </div>
  </div>

  <!-- ========================================= -->
  <!-- REGISTER MODAL -->
  <!-- ========================================= -->
  <div class="ft-register-modal" id="ft-register-modal">
    <div class="ft-register-modal-content">
      <span class="ft-register-modal-close" id="ft-register-modal-close">&times;</span>
      <h3 class="mb-3 text-center">Register as Member</h3>
      <form id="ft-register-form" autocomplete="off" enctype="multipart/form-data">
        <div class="row g-3">
          <div class="col-md-6">
            <label for="ft-register-username" class="form-label">Username</label>
            <input type="text" class="form-control" id="ft-register-username" name="username" required>
          </div>
          <div class="col-md-6">
            <label for="ft-register-email" class="form-label">Email</label>
            <input type="email" class="form-control" id="ft-register-email" name="email" required>
          </div>
          <div class="col-md-6">
            <label for="ft-register-fullname" class="form-label">Full Name</label>
            <input type="text" class="form-control" id="ft-register-fullname" name="full_name" required>
          </div>
          <div class="col-md-6">
            <label for="ft-register-phone" class="form-label">Phone</label>
            <input type="text" class="form-control" id="ft-register-phone" name="phone" required>
          </div>
          <div class="col-md-6">
            <label for="ft-register-address" class="form-label">Address</label>
            <input type="text" class="form-control" id="ft-register-address" name="address" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Profile Picture</label>
            <div class="custom-file-upload w-100">
              <input type="file" id="ft-register-profile" name="profile_picture" accept="image/*" hidden>
              <label for="ft-register-profile" id="ft-register-profile-label" class="w-100">Upload Profile Picture</label>
              <div id="ft-register-profile-filename" class="file-name-text">No file chosen</div>
            </div>
          </div>
          <div class="col-12">
            <label for="ft-register-plan" class="form-label">Membership Plan</label>
            <select class="form-select" id="ft-register-plan" name="plan_id" required>
              <option value="">Select a plan...</option>
              <!-- Plans will be loaded here by JS -->
            </select>
          </div>
          <div class="col-12 position-relative">
            <label for="ft-register-password" class="form-label">Password</label>
            <input type="password" class="form-control" id="ft-register-password" name="password" required>
            <span class="ft-login-showpass" id="ft-register-showpass" title="Show/Hide Password">
              <i class="bi bi-eye"></i>
            </span>
          </div>
          <div class="col-12 position-relative">
            <label for="ft-register-confirm" class="form-label">Confirm Password</label>
            <input type="password" class="form-control" id="ft-register-confirm" name="confirm" required>
            <span class="ft-login-showpass" id="ft-register-showpass2" title="Show/Hide Password">
              <i class="bi bi-eye"></i>
            </span>
          </div>
        </div>
        <button type="submit" class="btn ft-login-btn w-100 mt-4">Register</button>
      </form>
    </div>
  </div>

  <!-- ========================================= -->
  <!-- EMAIL VERIFICATION MODAL (After Registration) -->
  <!-- ========================================= -->
  <div class="ft-verify-modal" id="ft-verify-modal" style="display:none;">
    <div class="ft-verify-modal-content">
      <h4 class="text-center mb-3">Enter Confirmation Code</h4>
      <p class="text-center text-muted mb-4">We sent a code to your email. Please enter it below:</p>
      <form id="ft-verify-form">
        <input type="hidden" id="ft-verify-email" name="email">
        <div class="mb-3">
          <input 
            type="text" 
            class="form-control text-center" 
            id="ft-verify-code" 
            name="code" 
            placeholder="Enter code" 
            required
            style="letter-spacing: 5px; font-size: 1.3rem; font-weight: bold;"
          >
        </div>
        <button type="submit" class="btn ft-login-btn w-100">Verify</button>
      </form>
    </div>
  </div>

  <!-- ========================================= -->
  <!-- FORGOT PASSWORD MODALS (3 STEPS) -->
  <!-- ========================================= -->

  <!-- STEP 1: EMAIL INPUT MODAL -->
  <div class="ft-forgot-modal" id="ft-forgot-modal">
    <div class="ft-forgot-modal-content">
      <span class="ft-forgot-modal-close" id="ft-forgot-modal-close">&times;</span>
      <h4 class="text-center mb-3">Reset Your Password</h4>
      <p class="text-muted text-center mb-4">Enter your email address and we'll send you a verification code.</p>
      <form id="ft-forgot-email-form">
        <div class="mb-3">
          <label for="ft-forgot-email" class="form-label">Email Address</label>
          <input 
            type="email" 
            class="form-control" 
            id="ft-forgot-email" 
            placeholder="your@email.com" 
            required 
            autocomplete="email"
          >
        </div>
        <button type="submit" class="btn ft-login-btn w-100">Send Verification Code</button>
      </form>
    </div>
  </div>

  <!-- STEP 2: CODE VERIFICATION MODAL -->
  <div class="ft-forgot-verify-modal" id="ft-forgot-verify-modal">
    <div class="ft-forgot-modal-content">
      <span class="ft-forgot-verify-close" id="ft-forgot-verify-close">&times;</span>
      <h4 class="text-center mb-3">Verify Your Email</h4>
      <p class="text-muted text-center mb-2">
        We sent a 6-digit code to<br>
        <span id="ft-forgot-email-display" class="fw-bold"></span>
      </p>
      <form id="ft-forgot-verify-form">
        <input type="hidden" id="ft-forgot-verify-email">
        <div class="mb-3">
          <label for="ft-forgot-code" class="form-label">Verification Code</label>
          <input 
            type="text" 
            class="form-control text-center" 
            id="ft-forgot-code" 
            placeholder="000000" 
            maxlength="6" 
            required
            style="letter-spacing: 8px; font-size: 1.5rem; font-weight: bold;"
          >
        </div>
        <button type="submit" class="btn ft-login-btn w-100 mb-2">Verify Code</button>
        <div class="text-center">
          <button type="button" class="btn btn-link" id="ft-resend-code">Resend Code</button>
        </div>
      </form>
    </div>
  </div>

  <!-- STEP 3: NEW PASSWORD MODAL -->
  <div class="ft-forgot-reset-modal" id="ft-forgot-reset-modal">
    <div class="ft-forgot-modal-content">
      <span class="ft-forgot-reset-close" id="ft-forgot-reset-close">&times;</span>
      <h4 class="text-center mb-3">Create New Password</h4>
      <p class="text-muted text-center mb-4">Enter your new password below.</p>
      <form id="ft-forgot-reset-form">
        <input type="hidden" id="ft-forgot-reset-email">
        <input type="hidden" id="ft-forgot-reset-code">
        
        <div class="mb-3 position-relative">
          <label for="ft-forgot-new-password" class="form-label">New Password</label>
          <input 
            type="password" 
            class="form-control" 
            id="ft-forgot-new-password" 
            placeholder="Minimum 6 characters" 
            required
            autocomplete="new-password"
          >
          <span class="ft-login-showpass" id="ft-forgot-showpass1" title="Show/Hide Password">
            <i class="bi bi-eye"></i>
          </span>
        </div>

        <div class="mb-3 position-relative">
          <label for="ft-forgot-confirm-password" class="form-label">Confirm Password</label>
          <input 
            type="password" 
            class="form-control" 
            id="ft-forgot-confirm-password" 
            placeholder="Re-enter password" 
            required
            autocomplete="new-password"
          >
          <span class="ft-login-showpass" id="ft-forgot-showpass2" title="Show/Hide Password">
            <i class="bi bi-eye"></i>
          </span>
        </div>

        <button type="submit" class="btn ft-login-btn w-100">Reset Password</button>
      </form>
    </div>
  </div>

</div>