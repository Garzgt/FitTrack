<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Unauthorized');
}

$format = $_GET['format'] ?? 'csv';

try {
    $records = $conn->query("
        SELECT 
            a.id,
            u.full_name,
            u.email,
            u.phone,
            a.check_type,
            a.scan_time,
            mp.name as plan_name
        FROM attendance a
        JOIN users u ON a.user_id = u.id
        LEFT JOIN memberships m ON u.id = m.user_id
        LEFT JOIN membership_plans mp ON m.plan_id = mp.id
        ORDER BY a.scan_time DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance-report-' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Member Name', 'Email', 'Phone', 'Type', 'Date', 'Time', 'Plan']);
    
    foreach ($records as $record) {
        fputcsv($output, [
            $record['id'],
            $record['full_name'],
            $record['email'],
            $record['phone'],
            ucfirst($record['check_type']),
            date('Y-m-d', strtotime($record['scan_time'])),
            date('H:i:s', strtotime($record['scan_time'])),
            $record['plan_name'] ?? 'No Plan'
        ]);
    }
    
    fclose($output);
    
} catch (Exception $e) {
    error_log("Export error: " . $e->getMessage());
    http_response_code(500);
    exit('Export failed');
}