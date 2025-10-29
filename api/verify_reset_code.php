<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $email = trim($_POST['email'] ?? '');
    $code = trim($_POST['code'] ?? '');

    if (!$email || !$code) {
        echo json_encode(['success' => false, 'message' => 'Email and code are required.']);
        exit;
    }

    // Check if code exists and is valid (within 15 minutes)
    $stmt = $conn->prepare("
        SELECT * FROM password_resets 
        WHERE email = ? 
        AND code = ? 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$email, $code]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reset) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid or expired verification code.'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Code verified successfully.'
    ]);

} catch (Exception $e) {
    error_log("Verify reset code error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again.'
    ]);
}
?>