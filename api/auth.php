<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

session_start();
include '../config/db.php';

header('Content-Type: application/json; charset=utf-8');

function jsonResponse($success, $message, $extra = [])
{
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));
    exit;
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

        // Verify the data was stored correctly
        $stmt = $conn->prepare("SELECT user_data FROM email_verifications WHERE id = ?");
        $stmt->execute([$verifyId]);
        $checkRow = $stmt->fetch();
        if ($checkRow) {
            error_log("Stored user_data length: " . strlen($checkRow['user_data']));
            $testDecode = json_decode($checkRow['user_data'], true);
            if ($testDecode === null) {
                error_log("WARNING: Stored JSON cannot be decoded! Error: " . json_last_error_msg());
            } else {
                error_log("Stored JSON decoded successfully, plan_id: " . ($testDecode['plan_id'] ?? 'MISSING'));
            }
        }

        // Send email via SendGrid
        require_once __DIR__ . '/../vendor/autoload.php';
        $emailConfig = require __DIR__ . '/../config/email.php';
        $sendgridApiKey = $emailConfig['sendgrid_api_key'];
        $sendgrid = new \SendGrid($sendgridApiKey);

        $mail = new \SendGrid\Mail\Mail();
        $mail->setFrom("2023309289@pampangastateu.edu.ph", "FitTrack");
        $mail->setSubject("FitTrack - Email Confirmation Code");
        $mail->addTo($email, $full_name);
        $mail->addContent(
            "text/html",
            "<h2>Welcome to FitTrack!</h2>
            <p>Hi <strong>{$full_name}</strong>,</p>
            <p>Your FitTrack confirmation code is:</p>
            <h1 style='color: #ff6600; font-size: 32px;'>{$code}</h1>
            <p>Enter this code on the website to complete your registration.</p>
            <p>– FitTrack Team</p>"
        );

        try {
            $response = $sendgrid->send($mail);
            error_log("SendGrid response code: " . $response->statusCode());
            if ($response->statusCode() < 200 || $response->statusCode() >= 300) {
                error_log("SendGrid error body: " . $response->body());
                jsonResponse(false, 'Failed to send confirmation email. Status: ' . $response->statusCode());
            }
        } catch (Exception $e) {
            error_log("SendGrid exception: " . $e->getMessage());
            jsonResponse(false, 'Failed to send confirmation email: ' . $e->getMessage());
        }

        jsonResponse(true, 'Verification code sent! Please check your email.', [
            'email' => $email
        ]);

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