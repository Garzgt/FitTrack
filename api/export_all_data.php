<?php
// api/export_all_data.php
session_start();
require_once '../config/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    die('Access denied');
}

try {
    // Create temporary directory for CSV files
    $tempDir = sys_get_temp_dir() . '/fittrack_export_' . time();
    mkdir($tempDir, 0777, true);
    
    $timestamp = date('Y-m-d_H-i-s');
    
    // 1. Export Members
    $membersQuery = "
        SELECT 
            u.id,
            u.username,
            u.email,
            u.full_name,
            u.phone,
            u.address,
            u.status,
            u.created_at,
            mp.name as membership_plan,
            m.start_date,
            m.end_date,
            m.status as membership_status,
            m.payment_status
        FROM users u
        LEFT JOIN memberships m ON u.id = m.user_id AND m.status = 'active'
        LEFT JOIN membership_plans mp ON m.plan_id = mp.id
        WHERE u.role = 'member'
        ORDER BY u.created_at DESC
    ";
    exportToCSV($conn, $membersQuery, $tempDir . '/members.csv');
    
    // 2. Export Membership Plans
    $plansQuery = "
        SELECT 
            id,
            name,
            description,
            duration_days,
            price,
            created_at
        FROM membership_plans
        ORDER BY price ASC
    ";
    exportToCSV($conn, $plansQuery, $tempDir . '/membership_plans.csv');
    
    // 3. Export Payments
    $paymentsQuery = "
        SELECT 
            p.id,
            u.full_name as member_name,
            u.email,
            mp.name as plan_name,
            p.amount,
            p.payment_date,
            p.payment_method,
            p.status,
            admin.full_name as confirmed_by,
            p.created_at
        FROM payments p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN memberships m ON p.membership_id = m.id
        LEFT JOIN membership_plans mp ON m.plan_id = mp.id
        LEFT JOIN users admin ON p.confirmed_by = admin.id
        ORDER BY p.payment_date DESC
    ";
    exportToCSV($conn, $paymentsQuery, $tempDir . '/payments.csv');
    
    // 4. Export Attendance
    $attendanceQuery = "
        SELECT 
            a.id,
            u.full_name as member_name,
            u.email,
            a.check_type,
            a.scan_time,
            a.created_at
        FROM attendance a
        LEFT JOIN users u ON a.user_id = u.id
        ORDER BY a.scan_time DESC
    ";
    exportToCSV($conn, $attendanceQuery, $tempDir . '/attendance.csv');
    
    // 5. Export System Summary
    $summaryData = [
        ['Metric', 'Value'],
        ['Total Members', getTotalCount($conn, 'users', "role = 'member'")],
        ['Active Members', getTotalCount($conn, 'users', "role = 'member' AND status = 'active'")],
        ['Total Payments', getTotalCount($conn, 'payments')],
        ['Total Revenue', getTotalRevenue($conn)],
        ['Total Attendance Records', getTotalCount($conn, 'attendance')],
        ['Total Plans', getTotalCount($conn, 'membership_plans')],
        ['Export Date', date('Y-m-d H:i:s')]
    ];
    
    $summaryFile = fopen($tempDir . '/system_summary.csv', 'w');
    foreach ($summaryData as $row) {
        fputcsv($summaryFile, $row);
    }
    fclose($summaryFile);
    
    // Create ZIP file
    $zipFile = sys_get_temp_dir() . '/FitTrack_Export_' . $timestamp . '.zip';
    $zip = new ZipArchive();
    
    if ($zip->open($zipFile, ZipArchive::CREATE) !== TRUE) {
        throw new Exception("Cannot create ZIP file");
    }
    
    // Add all CSV files to ZIP
    $files = glob($tempDir . '/*.csv');
    foreach ($files as $file) {
        $zip->addFile($file, basename($file));
    }
    
    $zip->close();
    
    // Send ZIP file to browser
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="FitTrack_Export_' . $timestamp . '.zip"');
    header('Content-Length: ' . filesize($zipFile));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: public');
    
    readfile($zipFile);
    
    // Clean up temporary files
    array_map('unlink', glob($tempDir . '/*.csv'));
    rmdir($tempDir);
    unlink($zipFile);
    
    exit;
    
} catch (Exception $e) {
    error_log("Export error: " . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    die('Export failed: ' . $e->getMessage());
}

// Helper function to export query results to CSV
function exportToCSV($conn, $query, $filename) {
    $stmt = $conn->query($query);
    $file = fopen($filename, 'w');
    
    // Write header row
    if ($stmt->rowCount() > 0) {
        $firstRow = $stmt->fetch(PDO::FETCH_ASSOC);
        fputcsv($file, array_keys($firstRow));
        fputcsv($file, $firstRow);
        
        // Write data rows
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($file, $row);
        }
    } else {
        // Empty file with headers only
        fputcsv($file, ['No data available']);
    }
    
    fclose($file);
}

// Helper function to get total count
function getTotalCount($conn, $table, $where = '1=1') {
    $query = "SELECT COUNT(*) as total FROM $table WHERE $where";
    $result = $conn->query($query)->fetch(PDO::FETCH_ASSOC);
    return $result['total'];
}

// Helper function to get total revenue
function getTotalRevenue($conn) {
    $query = "SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'confirmed'";
    $result = $conn->query($query)->fetch(PDO::FETCH_ASSOC);
    return '₱' . number_format($result['total'], 2);
}
?>