<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    http_response_code(403);
    exit('Unauthorized');
}

$user_id = $_SESSION['user_id'];
$month = $_GET['month'] ?? date('Y-m');
$type = $_GET['type'] ?? 'all';

try {
    $query = "
        SELECT 
            DATE(scan_time) as date,
            check_type,
            TIME(scan_time) as time,
            scan_time
        FROM attendance
        WHERE user_id = ?
    ";
    
    $params = [$user_id];
    
    if ($month) {
        $query .= " AND DATE_FORMAT(scan_time, '%Y-%m') = ?";
        $params[] = $month;
    }
    
    if ($type !== 'all') {
        $query .= " AND check_type = ?";
        $params[] = $type;
    }
    
    $query .= " ORDER BY scan_time DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll();

    // Set CSV headers
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_' . $month . '.csv"');

    // Create output stream
    $output = fopen('php://output', 'w');

    // Write CSV headers
    fputcsv($output, ['Date', 'Type', 'Time', 'Full Timestamp']);

    // Write data rows
    foreach ($records as $record) {
        fputcsv($output, [
            $record['date'],
            ucfirst($record['check_type']),
            $record['time'],
            $record['scan_time']
        ]);
    }

    fclose($output);
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Error exporting data';
}
?>