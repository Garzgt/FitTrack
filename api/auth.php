<?php
session_start();
include '../config/db.php';

header('Content-Type: application/json; charset=utf-8');

function jsonResponse($success, $message, $extra = []) {
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));
    exit;
}

// REGISTER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $plan_id = $_POST['plan_id'] ?? null;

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

    // Handle profile picture upload
    $profile_picture = null;
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['profile_picture']['tmp_name'];
        $profile_picture = file_get_contents($tmpName);
    }

    // Insert user
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, full_name, phone, address, profile_picture, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'member', 'pending')");
    $stmt->bindParam(1, $username);
    $stmt->bindParam(2, $email);
    $stmt->bindParam(3, $hash);
    $stmt->bindParam(4, $full_name);
    $stmt->bindParam(5, $phone);
    $stmt->bindParam(6, $address);
    $stmt->bindParam(7, $profile_picture, PDO::PARAM_LOB);
    $stmt->execute();

    // Get the new user's ID
    $user_id = $conn->lastInsertId();

    // Create membership record
    $stmt = $conn->prepare("INSERT INTO memberships (user_id, plan_id, status, payment_status) VALUES (?, ?, 'pending', 'pending')");
    $stmt->execute([$user_id, $plan_id]);

    jsonResponse(true, 'Registration successful! Please wait for admin approval or proceed to login.');
}

// LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) && $_POST['remember'] === 'true';

    if (!$username || !$password) {
        jsonResponse(false, 'Username and password are required.');
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(false, 'Invalid username or password.');
    }
    if ($user['status'] !== 'active') {
        jsonResponse(false, 'Account not active. Please contact the gym admin.');
    }

    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['username'] = $user['username'];

    // Remember Me
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        setcookie('fittrack_remember', $token, time() + (86400 * 30), '/', '', false, true); // 30 days, httpOnly
        $stmt = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->execute([$token, $user['id']]);
    }

    jsonResponse(true, 'Login successful.', [
        'role' => $user['role']
    ]);
}

// REMEMBER ME AUTOLOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'autologin') {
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
}

// LOGOUT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'logout') {
    session_destroy();
    setcookie('fittrack_remember', '', time() - 3600, '/');
    jsonResponse(true, 'Logged out.');
}

jsonResponse(false, 'Invalid request.');