<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

session_start();
include '../config/db.php';
require_once '../config/email.php';

header('Content-Type: application/json; charset=utf-8');

function jsonResponse($success, $message, $extra = [])
{
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));
    exit;
}

// ✅ FUNCTION TO UPDATE EXPIRED MEMBERSHIPS (Keep user active!)
function updateExpiredMemberships($conn) {
    try {
        // Update expired memberships based on end_date
        // ✅ ONLY update membership status, NOT user status
        // Users can still login to renew their membership
        $stmt = $conn->prepare("
            UPDATE memberships 
            SET status = 'expired' 
            WHERE end_date < CURDATE() 
            AND status = 'active'
        ");
        $stmt->execute();
        $expired_count = $stmt->rowCount();
        
        error_log("✅ Updated {$expired_count} expired memberships (users remain active)");
        
        return ['expired' => $expired_count];
    } catch (Exception $e) {
        error_log("❌ Error updating expired memberships: " . $e->getMessage());
        return ['expired' => 0];
    }
}

// REGISTER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    try {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        $plan_id = intval($_POST['plan_id'] ?? 0);

        error_log("=== REGISTRATION DATA ===");
        error_log("Username: " . $username);
        error_log("Email: " . $email);
        error_log("Full Name: " . $full_name);
        error_log("Phone: " . $phone);
        error_log("Address: " . $address);
        error_log("Plan ID: " . $plan_id);

        // Validate
        if (!$username || !$email || !$full_name || !$phone || !$address || !$password || !$confirm || !$plan_id) {
            jsonResponse(false, 'All fields are required.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(false, 'Invalid email address.');
        }
        if ($password !== $confirm) {
            jsonResponse(false, 'Passwords do not match.');
        }
        if (strlen($password) < 6) {
            jsonResponse(false, 'Password must be at least 6 characters.');
        }

        // Check if username/email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            jsonResponse(false, 'Username or email already exists.');
        }

        // Verify plan exists
        $stmt = $conn->prepare("SELECT id FROM membership_plans WHERE id = ?");
        $stmt->execute([$plan_id]);
        if (!$stmt->fetch()) {
            jsonResponse(false, 'Invalid membership plan selected.');
        }

        // Handle profile picture upload
        $profile_picture = '';
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['profile_picture']['tmp_name'];
            $imageData = file_get_contents($tmpName);
            $profile_picture = base64_encode($imageData);
            error_log("Profile picture uploaded: " . strlen($imageData) . " bytes, base64: " . strlen($profile_picture) . " chars");
        } else {
            error_log("No profile picture uploaded or error: " . ($_FILES['profile_picture']['error'] ?? 'N/A'));
        }

        // Hash password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Create user data array
        $userData = [
            'username' => $username,
            'email' => $email,
            'full_name' => $full_name,
            'phone' => $phone,
            'address' => $address,
            'password_hash' => $password_hash,
            'plan_id' => $plan_id,
            'profile_picture' => $profile_picture
        ];

        // Convert to JSON
        $userDataJson = json_encode($userData, JSON_UNESCAPED_UNICODE);
        
        if ($userDataJson === false) {
            error_log("JSON encoding failed: " . json_last_error_msg());
            jsonResponse(false, 'Failed to process registration data.');
        }

        error_log("User data JSON length: " . strlen($userDataJson));
        error_log("Plan ID in array: " . $userData['plan_id']);

        // Generate verification code
        $code = sprintf("%06d", rand(0, 999999));
        error_log("Generated code: " . $code);

        // Insert into email_verifications
        $stmt = $conn->prepare("INSERT INTO email_verifications (email, code, user_data) VALUES (?, ?, ?)");
        $result = $stmt->execute([$email, $code, $userDataJson]);
        
        if (!$result) {
            error_log("Failed to insert verification: " . print_r($stmt->errorInfo(), true));
            jsonResponse(false, 'Failed to create verification record.');
        }

        $verifyId = $conn->lastInsertId();
        error_log("Email verification created with ID: " . $verifyId);

        // Send email
        $subject = "FitTrack - Email Confirmation Code";
        $emailBody = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;'>
                <div style='background: #ff7f50; padding: 20px; text-align: center; border-radius: 10px 10px 0 0;'>
                    <h1 style='color: white; margin: 0;'>FitTrack Gym</h1>
                </div>
                <div style='background: white; padding: 30px; border-radius: 0 0 10px 10px;'>
                    <h2 style='color: #333;'>Welcome to FitTrack!</h2>
                    <p style='color: #666; font-size: 16px;'>Hi <strong>{$full_name}</strong>,</p>
                    <p style='color: #666; font-size: 16px;'>Your FitTrack confirmation code is:</p>
                    <div style='background: #f5f5f5; padding: 20px; text-align: center; margin: 20px 0; border-radius: 8px;'>
                        <h1 style='color: #ff7f50; margin: 0; font-size: 36px; letter-spacing: 5px;'>{$code}</h1>
                    </div>
                    <p style='color: #666; font-size: 14px;'>Enter this code on the website to complete your registration.</p>
                    <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                    <p style='color: #999; font-size: 12px; text-align: center;'>FitTrack Gym Management System</p>
                </div>
            </div>
        ";

        if (sendEmail($email, $subject, $emailBody)) {
            jsonResponse(true, 'Verification code sent! Please check your email.', [
                'email' => $email
            ]);
        } else {
            error_log("Failed to send email via sendEmail() function");
            jsonResponse(false, 'Failed to send confirmation email. Please try again.');
        }

    } catch (Exception $e) {
        error_log("Registration error: " . $e->getMessage());
        jsonResponse(false, 'An error occurred: ' . $e->getMessage());
    }
}

// LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    try {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']) && $_POST['remember'] === 'true';

        error_log("=== LOGIN ATTEMPT ===");
        error_log("Username: " . $username);
        error_log("Remember: " . ($remember ? 'true' : 'false'));

        if (!$username || !$password) {
            jsonResponse(false, 'Username and password are required.');
        }

        // ✅ UPDATE EXPIRED MEMBERSHIPS BEFORE LOGIN
        updateExpiredMemberships($conn);

        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if (!$user) {
            error_log("User not found: " . $username);
            jsonResponse(false, 'Invalid username or password.');
        }

        if (!password_verify($password, $user['password_hash'])) {
            error_log("Invalid password for user: " . $username);
            jsonResponse(false, 'Invalid username or password.');
        }

        if ($user['status'] !== 'active') {
            error_log("User status not active: " . $user['status']);
            jsonResponse(false, 'Account not active. Please wait for admin approval or verify your email.');
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['username'] = $user['username'];

        error_log("Login successful for user ID: " . $user['id'] . ", role: " . $user['role']);

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            setcookie('fittrack_remember', $token, time() + (86400 * 30), '/', '', false, true);
            $stmt = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
            $stmt->execute([$token, $user['id']]);
            error_log("Remember token set for user ID: " . $user['id']);
        }

        jsonResponse(true, 'Login successful.', [
            'role' => $user['role']
        ]);

    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        jsonResponse(false, 'An error occurred: ' . $e->getMessage());
    }
}

// REMEMBER ME AUTOLOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'autologin') {
    try {
        if (!empty($_SESSION['user_id'])) {
            jsonResponse(true, 'Already logged in.', [
                'role' => $_SESSION['role']
            ]);
        }
        if (!empty($_COOKIE['fittrack_remember'])) {
            // ✅ UPDATE EXPIRED MEMBERSHIPS BEFORE AUTOLOGIN
            updateExpiredMemberships($conn);
            
            $token = $_COOKIE['fittrack_remember'];
            $stmt = $conn->prepare("SELECT * FROM users WHERE remember_token = ?");
            $stmt->execute([$token]);
            $user = $stmt->fetch();
            if ($user && $user['status'] === 'active') {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['username'] = $user['username'];
                jsonResponse(true, 'Auto-login successful.', [
                    'role' => $user['role']
                ]);
            }
        }
        jsonResponse(false, 'Not logged in.');
    } catch (Exception $e) {
        error_log("Autologin error: " . $e->getMessage());
        jsonResponse(false, 'An error occurred: ' . $e->getMessage());
    }
}

// LOGOUT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'logout') {
    try {
        session_destroy();
        setcookie('fittrack_remember', '', time() - 3600, '/');
        jsonResponse(true, 'Logged out.');
    } catch (Exception $e) {
        error_log("Logout error: " . $e->getMessage());
        jsonResponse(false, 'An error occurred: ' . $e->getMessage());
    }
}

jsonResponse(false, 'Invalid request.');
?>