<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

include '../config/db.php';
header('Content-Type: application/json');

try {
    $email = $_POST['email'] ?? '';
    $code = $_POST['code'] ?? '';

    if (!$email || !$code) {
        echo json_encode(['success' => false, 'message' => 'Email and code are required.']);
        exit;
    }

    $stmt = $conn->prepare("SELECT * FROM email_verifications WHERE email=? AND code=? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$email, $code]);
    $row = $stmt->fetch();

    if ($row) {
        $userData = json_decode($row['user_data'], true);
        
        // DEBUG: Log what we got
        error_log("UserData from DB: " . print_r($userData, true));
        
        // Validate userData
        if (!$userData || !isset($userData['username']) || !isset($userData['plan_id'])) {
            throw new Exception('Invalid user data stored. Missing required fields.');
        }

        // Decode profile picture (handle empty case)
        $profile_picture = null;
        if (!empty($userData['profile_picture'])) {
            $profile_picture = base64_decode($userData['profile_picture']);
        }

        // Insert user as pending
        $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, full_name, phone, address, profile_picture, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'member', 'pending')");
        
        $stmt->bindParam(1, $userData['username'], PDO::PARAM_STR);
        $stmt->bindParam(2, $userData['email'], PDO::PARAM_STR);
        $stmt->bindParam(3, $userData['password_hash'], PDO::PARAM_STR);
        $stmt->bindParam(4, $userData['full_name'], PDO::PARAM_STR);
        $stmt->bindParam(5, $userData['phone'], PDO::PARAM_STR);
        $stmt->bindParam(6, $userData['address'], PDO::PARAM_STR);
        $stmt->bindParam(7, $profile_picture, PDO::PARAM_LOB);
        
        $stmt->execute();

        $user_id = $conn->lastInsertId();
        
        // DEBUG: Log user_id
        error_log("Created user_id: " . $user_id);
        error_log("Plan_id to insert: " . $userData['plan_id']);

        if (!$user_id) {
            throw new Exception('Failed to create user account.');
        }

        // Validate plan_id exists
        if (empty($userData['plan_id'])) {
            throw new Exception('Plan ID is missing from user data.');
        }

        // Create membership record
        $stmt = $conn->prepare("INSERT INTO memberships (user_id, plan_id, status, payment_status) VALUES (?, ?, 'pending', 'pending')");
        $result = $stmt->execute([$user_id, $userData['plan_id']]);
        
        if (!$result) {
            error_log("Membership insert failed: " . print_r($stmt->errorInfo(), true));
            throw new Exception('Failed to create membership record.');
        }

        // Delete the verification record
        $conn->prepare("DELETE FROM email_verifications WHERE email=?")->execute([$email]);

        echo json_encode(['success' => true, 'message' => 'Account created! Please pay at the gym to activate your membership.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid or expired code.']);
    }
} catch (Exception $e) {
    // Log the actual error for debugging
    error_log("Verification error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
?>