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

    // Decode user data
    $userData = json_decode($row['user_data'], true);
    $jsonError = json_last_error();
    
    if ($jsonError !== JSON_ERROR_NONE) {
        error_log("JSON decode error: " . json_last_error_msg());
        echo json_encode(['success' => false, 'message' => 'Invalid user data stored. JSON error: ' . json_last_error_msg()]);
        exit;
    }

    if (!$userData || !is_array($userData)) {
        error_log("userData is not an array after decode");
        echo json_encode(['success' => false, 'message' => 'Invalid user data format.']);
        exit;
    }

    error_log("UserData decoded successfully");
    error_log("Username: " . ($userData['username'] ?? 'MISSING'));
    error_log("Plan ID: " . ($userData['plan_id'] ?? 'MISSING'));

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
    }

    // Start transaction
    $conn->beginTransaction();

    try {
        // 1. Insert user
        $stmt = $conn->prepare("
            INSERT INTO users (username, email, password_hash, full_name, phone, address, profile_picture, role, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'member', 'pending')
        ");
        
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

        error_log("✅ User created successfully with ID: " . $user_id);

        // 2. Validate and get plan details
        $plan_id = intval($userData['plan_id']);
        if ($plan_id <= 0) {
            throw new Exception('Invalid plan ID: ' . $userData['plan_id']);
        }

        $stmt = $conn->prepare("SELECT id, name, price, duration_days FROM membership_plans WHERE id = ?");
        $stmt->execute([$plan_id]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$plan) {
            throw new Exception('Membership plan not found with ID: ' . $plan_id);
        }

        error_log("✅ Plan validated: " . $plan['name'] . " - ₱" . $plan['price']);

        // 3. Create membership record
        $stmt = $conn->prepare("
            INSERT INTO memberships (user_id, plan_id, start_date, end_date, status, payment_status) 
            VALUES (?, ?, NULL, NULL, 'pending', 'pending')
        ");
        $result = $stmt->execute([$user_id, $plan_id]);
        
        if (!$result) {
            error_log("Membership insert failed: " . print_r($stmt->errorInfo(), true));
            throw new Exception('Failed to create membership record.');
        }

        $membership_id = $conn->lastInsertId();
        error_log("✅ Membership created successfully with ID: " . $membership_id);

        // 4. 🔥 CREATE PAYMENT RECORD - THIS WAS MISSING!
        $stmt = $conn->prepare("
            INSERT INTO payments (user_id, membership_id, amount, payment_date, payment_method, status) 
            VALUES (?, ?, ?, NOW(), 'Cash', 'pending')
        ");
        $result = $stmt->execute([$user_id, $membership_id, $plan['price']]);
        
        if (!$result) {
            error_log("Payment insert failed: " . print_r($stmt->errorInfo(), true));
            throw new Exception('Failed to create payment record.');
        }

        $payment_id = $conn->lastInsertId();
        error_log("✅ Payment created successfully with ID: " . $payment_id . " - Amount: ₱" . $plan['price']);

        // 5. Delete verification record
        $stmt = $conn->prepare("DELETE FROM email_verifications WHERE email = ?");
        $stmt->execute([$email]);
        error_log("✅ Verification record deleted");

        // Commit transaction
        $conn->commit();
        
        error_log("=== ✅ REGISTRATION COMPLETED ===");
        error_log("User ID: " . $user_id);
        error_log("Membership ID: " . $membership_id);
        error_log("Payment ID: " . $payment_id);
        error_log("Plan: " . $plan['name'] . " (" . $plan['duration_days'] . " days)");
        error_log("Amount: ₱" . $plan['price']);

        echo json_encode([
            'success' => true,
            'message' => 'Account created successfully! Please visit the gym to complete your payment of ₱' . number_format($plan['price'], 2) . ' for the ' . $plan['name'] . '.',
            'user_id' => $user_id,
            'membership_id' => $membership_id,
            'payment_id' => $payment_id,
            'plan_name' => $plan['name'],
            'amount' => $plan['price']
        ]);

    } catch (Exception $e) {
        $conn->rollBack();
        error_log("❌ Transaction rolled back: " . $e->getMessage());
        throw $e;
    }

} catch (Exception $e) {
    error_log("❌ Verification error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>