<?php
// api/refresh_system.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([
        'success' => false,
        'message' => 'Access denied'
    ]);
    exit;
}

try {
    // Clear any PHP opcode cache
    if (function_exists('opcache_reset')) {
        opcache_reset();
    }
    
    // Update expired memberships
    $updateExpiredQuery = "
        UPDATE memberships 
        SET status = 'expired' 
        WHERE end_date < CURDATE() 
        AND status = 'active'
    ";
    $conn->exec($updateExpiredQuery);
    
    // Update user status based on membership
    $updateUserStatusQuery = "
        UPDATE users u
        LEFT JOIN memberships m ON u.id = m.user_id AND m.status = 'active'
        SET u.status = CASE 
            WHEN m.id IS NULL AND u.role = 'member' THEN 'inactive'
            WHEN m.id IS NOT NULL THEN 'active'
            ELSE u.status
        END
        WHERE u.role = 'member'
    ";
    $conn->exec($updateUserStatusQuery);
    
    // Get statistics
    $stats = [
        'updated_memberships' => $conn->query("SELECT COUNT(*) FROM memberships WHERE status = 'expired' AND end_date < CURDATE()")->fetchColumn(),
        'active_members' => $conn->query("SELECT COUNT(*) FROM users WHERE role = 'member' AND status = 'active'")->fetchColumn(),
        'cache_cleared' => function_exists('opcache_reset')
    ];
    
    echo json_encode([
        'success' => true,
        'message' => 'System refreshed successfully',
        'stats' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("Refresh system error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to refresh system: ' . $e->getMessage()
    ]);
}
?>