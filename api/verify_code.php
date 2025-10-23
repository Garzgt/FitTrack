<?php
include '../config/db.php';
header('Content-Type: application/json');

$email = $_POST['email'] ?? '';
$code = $_POST['code'] ?? '';

$stmt = $conn->prepare("SELECT * FROM email_verifications WHERE email=? AND code=? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$email, $code]);
if ($stmt->fetch()) {
    // Activate user
    $conn->prepare("UPDATE users SET status='active' WHERE email=?")->execute([$email]);
    // Optionally delete the code
    $conn->prepare("DELETE FROM email_verifications WHERE email=?")->execute([$email]);
    echo json_encode(['success'=>true, 'message'=>'Account verified! You can now log in.']);
} else {
    echo json_encode(['success'=>false, 'message'=>'Invalid or expired code.']);
}
?>