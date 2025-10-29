<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once '../config/db.php';
require_once '../config/email.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $email = trim($_POST['email'] ?? '');

    if (!$email) {
        echo json_encode(['success' => false, 'message' => 'Email is required.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
        exit;
    }

    // Check if user exists
    $stmt = $conn->prepare("SELECT id, full_name FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'No account found with this email address.']);
        exit;
    }

    // Generate 6-digit code
    $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

    // Delete old reset codes for this email
    $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
    $stmt->execute([$email]);

    // Store reset code (expires in 15 minutes)
    $stmt = $conn->prepare("
        INSERT INTO password_resets (email, code, created_at) 
        VALUES (?, ?, NOW())
    ");
    $stmt->execute([$email, $code]);

    // Send email
    $subject = "Password Reset Code - FitTrack";
    $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;'>
            <div style='background: #ff7f50; padding: 20px; text-align: center; border-radius: 10px 10px 0 0;'>
                <h1 style='color: white; margin: 0;'>FitTrack Gym</h1>
            </div>
            <div style='background: white; padding: 30px; border-radius: 0 0 10px 10px;'>
                <h2 style='color: #333;'>Password Reset Request</h2>
                <p style='color: #666; font-size: 16px;'>Hello {$user['full_name']},</p>
                <p style='color: #666; font-size: 16px;'>You requested to reset your password. Use the code below to continue:</p>
                <div style='background: #f5f5f5; padding: 20px; text-align: center; margin: 20px 0; border-radius: 8px;'>
                    <h1 style='color: #ff7f50; margin: 0; font-size: 36px; letter-spacing: 5px;'>{$code}</h1>
                </div>
                <p style='color: #666; font-size: 14px;'>This code will expire in 15 minutes.</p>
                <p style='color: #666; font-size: 14px;'>If you didn't request this, please ignore this email.</p>
                <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                <p style='color: #999; font-size: 12px; text-align: center;'>FitTrack Gym Management System</p>
            </div>
        </div>
    ";

    if (sendEmail($email, $subject, $body)) {
        echo json_encode([
            'success' => true,
            'message' => 'Verification code sent to your email. Please check your inbox.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to send email. Please try again later.'
        ]);
    }

} catch (Exception $e) {
    error_log("Forgot password error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again.'
    ]);
}
?>