<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_POST['user_id'] ?? null;
$check_type = strtolower(trim($_POST['check_type'] ?? ''));
$qr_code_value = $_POST['qr_code_value'] ?? '';

// Validate user
if ($user_id != $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'Invalid user']);
    exit;
}

// Validate check type
if ($check_type !== 'checkin' && $check_type !== 'checkout') {
    echo json_encode(['success' => false, 'message' => 'Invalid QR code. Please scan a valid check-in or check-out QR code.']);
    exit;
}

try {
    // Check if user has active membership
    $stmt = $conn->prepare("
        SELECT status, end_date 
        FROM memberships 
        WHERE user_id = ? AND status = 'active' 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $membership = $stmt->fetch();

    if (!$membership) {
        echo json_encode(['success' => false, 'message' => 'No active membership. Please activate your membership first.']);
        exit;
    }

    // Check if membership is expired
    $end_date = new DateTime($membership['end_date']);
    $now = new DateTime();
    if ($end_date < $now) {
        echo json_encode(['success' => false, 'message' => 'Your membership has expired. Please renew to continue.']);
        exit;
    }

    // Get today's last scan
    $stmt = $conn->prepare("
        SELECT check_type, scan_time 
        FROM attendance 
        WHERE user_id = ? AND DATE(scan_time) = CURDATE() 
        ORDER BY scan_time DESC 
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $last_scan = $stmt->fetch();

    // Validate scan sequence
    if ($last_scan) {
        if ($last_scan['check_type'] === $check_type) {
            $message = $check_type === 'checkin' 
                ? 'You are already checked in. Please check-out first.' 
                : 'You are already checked out. Please check-in first.';
            echo json_encode(['success' => false, 'message' => $message]);
            exit;
        }

        // Prevent too frequent scans (min 1 minute between check-in and check-out)
        $last_scan_time = new DateTime($last_scan['scan_time']);
        $diff = $now->diff($last_scan_time);
        if ($diff->i < 1 && $diff->h === 0) {
            echo json_encode(['success' => false, 'message' => 'Please wait at least 1 minute between check-in and check-out.']);
            exit;
        }
    } else {
        // First scan of the day must be check-in
        if ($check_type === 'checkout') {
            echo json_encode(['success' => false, 'message' => 'Please check-in first before checking out.']);
            exit;
        }
    }

    // Record attendance
    $stmt = $conn->prepare("
        INSERT INTO attendance (user_id, check_type, scan_time, qr_code_value, created_at)
        VALUES (?, ?, NOW(), ?, NOW())
    ");
    $stmt->execute([$user_id, $check_type, $qr_code_value]);

    // Prepare response message
    $motivational_messages = [
        'checkin' => [
            'Great to see you! Have an awesome workout! 💪',
            'Welcome back! Time to crush those goals! 🔥',
            'Let\'s get started! Make it count! 🏋️',
            'Ready to train? Let\'s do this! 💯'
        ],
        'checkout' => [
            'Great workout! See you next time! 👋',
            'Well done today! Rest and recover! 🌟',
            'Awesome session! Keep it up! 💪',
            'You crushed it! Come back soon! 🎉'
        ]
    ];

    $random_message = $motivational_messages[$check_type][array_rand($motivational_messages[$check_type])];

    echo json_encode([
        'success' => true,
        'message' => $random_message,
        'time' => date('h:i A'),
        'date' => date('F d, Y'),
        'check_type' => $check_type
    ]);

} catch (PDOException $e) {
    error_log('Attendance error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
}
?>