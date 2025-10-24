<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include '../config/db.php';
header('Content-Type: application/json');

$email = $_POST['email'] ?? '';
$code = $_POST['code'] ?? '';

$stmt = $conn->prepare("SELECT * FROM email_verifications WHERE email=? AND code=? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$email, $code]);
$row = $stmt->fetch();

if ($row) {
    $userData = json_decode($row['user_data'], true);

    // Insert user as pending
    $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, full_name, phone, address, profile_picture, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'member', 'pending')");
    $profile_picture = base64_decode($userData['profile_picture']);
    $stmt->bindParam(1, $userData['username']);
    $stmt->bindParam(2, $userData['email']);
    $stmt->bindParam(3, $userData['password_hash']);
    $stmt->bindParam(4, $userData['full_name']);
    $stmt->bindParam(5, $userData['phone']);
    $stmt->bindParam(6, $userData['address']);
    $stmt->bindParam(7, $profile_picture, PDO::PARAM_LOB);
    $stmt->execute();

    $user_id = $conn->lastInsertId();

    // Create membership record
    $stmt = $conn->prepare("INSERT INTO memberships (user_id, plan_id, status, payment_status) VALUES (?, ?, 'pending', 'pending')");
    $stmt->execute([$user_id, $userData['plan_id']]);

    // Delete the verification record
    $conn->prepare("DELETE FROM email_verifications WHERE email=?")->execute([$email]);

    echo json_encode(['success'=>true, 'message'=>'Account created! Please pay at the gym to activate your membership.']);
} else {
    echo json_encode(['success'=>false, 'message'=>'Invalid or expired code.']);
}
?>