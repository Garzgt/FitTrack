<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    http_response_code(403);
    exit('Unauthorized');
}

$user_id = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("
        SELECT 
            p.id as payment_id,
            mp.name as plan_name,
            p.amount,
            p.payment_date,
            p.payment_method,
            p.status,
            m.start_date,
            m.end_date,
            p.created_at
        FROM payments p
        JOIN memberships m ON p.membership_id = m.id
        JOIN membership_plans mp ON m.plan_id = mp.id
        WHERE p.user_id = ?
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $payments = $stmt->fetchAll();

    // Set CSV headers
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="payment_history_' . date('Y-m-d') . '.csv"');

    // Create output stream
    $output = fopen('php://output', 'w');

    // Write CSV headers
    fputcsv($output, ['Payment ID', 'Plan', 'Amount', 'Payment Date', 'Method', 'Status', 'Start Date', 'End Date', 'Created At']);

    // Write data rows
    foreach ($payments as $payment) {
        fputcsv($output, [
            '#' . str_pad($payment['payment_id'], 6, '0', STR_PAD_LEFT),
            $payment['plan_name'],
            '₱' . number_format($payment['amount'], 2),
            $payment['payment_date'] ? date('Y-m-d', strtotime($payment['payment_date'])) : 'Not paid',
            $payment['payment_method'] ?? '-',
            ucfirst($payment['status']),
            date('Y-m-d', strtotime($payment['start_date'])),
            date('Y-m-d', strtotime($payment['end_date'])),
            date('Y-m-d H:i', strtotime($payment['created_at']))
        ]);
    }

    fclose($output);
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Error exporting data';
}
?>