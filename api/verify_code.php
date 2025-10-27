<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

include '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $email = $_POST['email'] ?? '';
    $code = $_POST['code'] ?? '';

    error_log("=== VERIFICATION ATTEMPT ===");
    error_log("Email: " . $email);
    error_log("Code: " . $code);

    if (!$email || !$code) {
        echo json_encode(['success' => false, 'message' => 'Email and code are required.']);
        exit;
    }

    // Find verification record
    $stmt = $conn->prepare("SELECT * FROM email_verifications WHERE email = ? AND code = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$email, $code]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        error_log("Verification record not found for email: " . $email . ", code: " . $code);
        
        // Check if email exists
        $stmt = $conn->prepare("SELECT code FROM email_verifications WHERE email = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$email]);
        $emailCheck = $stmt->fetch();
        if ($emailCheck) {
            error_log("Email exists but code mismatch. Expected: " . $emailCheck['code']);
        } else {
            error_log("No verification record found for email at all");
        }
        
        echo json_encode(['success' => false, 'message' => 'Invalid or expired code.']);
        exit;
    }

    error_log("Verification record found, ID: " . $row['id']);
    error_log("Raw user_data length: " . strlen($row['user_data']));
    error_log("First 200 chars of user_data: " . substr($row['user_data'], 0, 200));

    // Decode user data
    $userData = json_decode($row['user_data'], true);
    $jsonError = json_last_error();
    
    if ($jsonError !== JSON_ERROR_NONE) {
        error_log("JSON decode error: " . json_last_error_msg());
        error_log("Full user_data content: " . $row['user_data']);
        echo json_encode(['success' => false, 'message' => 'Invalid user data stored. JSON error: ' . json_last_error_msg()]);
        exit;
    }

    if (!$userData || !is_array($userData)) {
        error_log("userData is not an array after decode");
        echo json_encode(['success' => false, 'message' => 'Invalid user data format.']);
        exit;
    }

    error_log("UserData decoded successfully");
    error_log("Keys in userData: " . implode(', ', array_keys($userData)));
    error_log("Username: " . ($userData['username'] ?? 'MISSING'));
    error_log("Email: " . ($userData['email'] ?? 'MISSING'));
    error_log("Plan ID: " . ($userData['plan_id'] ?? 'MISSING'));
    error_log("Plan ID type: " . gettype($userData['plan_id'] ?? null));

    // Validate required fields
    $required = ['username', 'email', 'full_name', 'phone', 'address', 'password_hash', 'plan_id'];
    $missing = [];
    foreach ($required as $field) {
        if (!isset($userData[$field]) || $userData[$field] === '' || $userData[$field] === null) {
            $missing[] = $field;
        }
    }

    if (!empty($missing)) {
        error_log("Missing required fields: " . implode(', ', $missing));
        echo json_encode(['success' => false, 'message' => 'Missing required fields: ' . implode(', ', $missing)]);
        exit;
    }

    // Decode profile picture
    $profile_picture = null;
    if (!empty($userData['profile_picture'])) {
        $profile_picture = base64_decode($userData['profile_picture']);
        error_log("Profile picture decoded: " . strlen($profile_picture) . " bytes");
    } else {
        error_log("No profile picture in userData");
    }

    // Start transaction
    $conn->beginTransaction();

    try {
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, full_name, phone, address, profile_picture, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'member', 'pending')");
        
        $result = $stmt->execute([
            $userData['username'],
            $userData['email'],
            $userData['password_hash'],
            $userData['full_name'],
            $userData['phone'],
            $userData['address'],
            $profile_picture
        ]);

        if (!$result) {
            error_log("User insert failed: " . print_r($stmt->errorInfo(), true));
            throw new Exception('Failed to create user account.');
        }

        $user_id = $conn->lastInsertId();
        
        if (!$user_id) {
            throw new Exception('Failed to get user ID after insert.');
        }

        error_log("User created successfully with ID: " . $user_id);

        // Validate plan_id
        $plan_id = intval($userData['plan_id']);
        if ($plan_id <= 0) {
            throw new Exception('Invalid plan ID: ' . $userData['plan_id']);
        }

        // Verify plan exists
        $stmt = $conn->prepare("SELECT id, name FROM membership_plans WHERE id = ?");
        $stmt->execute([$plan_id]);
        $plan = $stmt->fetch();
        if (!$plan) {
            throw new Exception('Membership plan not found with ID: ' . $plan_id);
        }

        error_log("Plan validated: ID=" . $plan_id . ", Name=" . $plan['name']);

        // Create membership record
        $stmt = $conn->prepare("INSERT INTO memberships (user_id, plan_id, status, payment_status) VALUES (?, ?, 'pending', 'pending')");
        $result = $stmt->execute([$user_id, $plan_id]);
        
        if (!$result) {
            error_log("Membership insert failed: " . print_r($stmt->errorInfo(), true));
            throw new Exception('Failed to create membership record.');
        }

        $membership_id = $conn->lastInsertId();
        error_log("Membership created successfully with ID: " . $membership_id);

        // Delete verification record
        $stmt = $conn->prepare("DELETE FROM email_verifications WHERE email = ?");
        $stmt->execute([$email]);
        error_log("Verification record deleted");

        // Commit transaction
        $conn->commit();
        error_log("=== VERIFICATION SUCCESS ===");

        echo json_encode([
            'success' => true,
            'message' => 'Account created successfully! Please visit the gym to make your payment.',
            'user_id' => $user_id,
            'membership_id' => $membership_id
        ]);

    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Transaction rolled back: " . $e->getMessage());
        throw $e;
    }

} catch (Exception $e) {
    error_log("Verification error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>