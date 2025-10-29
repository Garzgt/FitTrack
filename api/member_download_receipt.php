<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    http_response_code(403);
    exit('Unauthorized');
}

$user_id = $_SESSION['user_id'];
$payment_id = $_GET['payment_id'] ?? null;

if (!$payment_id) {
    http_response_code(400);
    exit('Payment ID is required');
}

try {
    // Get payment details
    $stmt = $conn->prepare("
        SELECT p.*, 
               m.start_date, 
               m.end_date,
               mp.name as plan_name,
               mp.duration_days,
               mp.price as plan_price,
               u.full_name as member_name,
               u.email as member_email,
               u.phone as member_phone,
               admin.full_name as confirmed_by_name
        FROM payments p
        JOIN memberships m ON p.membership_id = m.id
        JOIN membership_plans mp ON m.plan_id = mp.id
        JOIN users u ON p.user_id = u.id
        LEFT JOIN users admin ON p.confirmed_by = admin.id
        WHERE p.id = ? AND p.user_id = ? AND p.status = 'confirmed'
    ");
    $stmt->execute([$payment_id, $user_id]);
    $payment = $stmt->fetch();

    if (!$payment) {
        http_response_code(404);
        exit('Payment not found or not confirmed');
    }

    // Generate HTML receipt
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Payment Receipt #' . str_pad($payment_id, 6, '0', STR_PAD_LEFT) . '</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            body {
                font-family: Arial, sans-serif;
                padding: 40px;
                background: #f5f5f5;
            }
            .receipt {
                max-width: 800px;
                margin: 0 auto;
                background: white;
                padding: 40px;
                border-radius: 10px;
                box-shadow: 0 0 20px rgba(0,0,0,0.1);
            }
            .header {
                text-align: center;
                margin-bottom: 40px;
                padding-bottom: 20px;
                border-bottom: 2px solid #ff7f50;
            }
            .logo {
                font-size: 32px;
                font-weight: bold;
                color: #ff7f50;
                margin-bottom: 10px;
            }
            .title {
                font-size: 24px;
                color: #333;
                margin-top: 10px;
            }
            .receipt-id {
                color: #666;
                font-size: 14px;
                margin-top: 5px;
            }
            .section {
                margin-bottom: 30px;
            }
            .section-title {
                font-size: 16px;
                font-weight: bold;
                color: #ff7f50;
                margin-bottom: 15px;
                padding-bottom: 5px;
                border-bottom: 1px solid #eee;
            }
            .info-row {
                display: flex;
                justify-content: space-between;
                padding: 8px 0;
                border-bottom: 1px dotted #eee;
            }
            .info-row:last-child {
                border-bottom: none;
            }
            .label {
                color: #666;
                font-size: 14px;
            }
            .value {
                color: #333;
                font-weight: 600;
                font-size: 14px;
            }
            .amount-section {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 8px;
                margin: 30px 0;
            }
            .total-amount {
                display: flex;
                justify-content: space-between;
                align-items: center;
                font-size: 24px;
                font-weight: bold;
                color: #ff7f50;
            }
            .status-badge {
                display: inline-block;
                padding: 5px 15px;
                background: #28a745;
                color: white;
                border-radius: 20px;
                font-size: 12px;
                font-weight: bold;
            }
            .footer {
                margin-top: 40px;
                padding-top: 20px;
                border-top: 2px solid #eee;
                text-align: center;
                color: #666;
                font-size: 12px;
            }
            .footer-note {
                margin-top: 20px;
                padding: 15px;
                background: #fff9e6;
                border: 1px solid #ffd700;
                border-radius: 5px;
                font-size: 13px;
                color: #856404;
            }
            @media print {
                body {
                    padding: 0;
                    background: white;
                }
                .receipt {
                    box-shadow: none;
                }
            }
        </style>
    </head>
    <body>
        <div class="receipt">
            <div class="header">
                <div class="logo">FITTRACK GYM</div>
                <div class="title">PAYMENT RECEIPT</div>
                <div class="receipt-id">Receipt #' . str_pad($payment_id, 6, '0', STR_PAD_LEFT) . '</div>
                <div class="status-badge">PAID</div>
            </div>

            <div class="section">
                <div class="section-title">MEMBER INFORMATION</div>
                <div class="info-row">
                    <span class="label">Name:</span>
                    <span class="value">' . htmlspecialchars($payment['member_name']) . '</span>
                </div>
                <div class="info-row">
                    <span class="label">Email:</span>
                    <span class="value">' . htmlspecialchars($payment['member_email']) . '</span>
                </div>
                <div class="info-row">
                    <span class="label">Phone:</span>
                    <span class="value">' . htmlspecialchars($payment['member_phone'] ?? 'N/A') . '</span>
                </div>
            </div>

            <div class="section">
                <div class="section-title">MEMBERSHIP DETAILS</div>
                <div class="info-row">
                    <span class="label">Plan:</span>
                    <span class="value">' . htmlspecialchars($payment['plan_name']) . '</span>
                </div>
                <div class="info-row">
                    <span class="label">Duration:</span>
                    <span class="value">' . $payment['duration_days'] . ' Days</span>
                </div>
                <div class="info-row">
                    <span class="label">Start Date:</span>
                    <span class="value">' . date('F d, Y', strtotime($payment['start_date'])) . '</span>
                </div>
                <div class="info-row">
                    <span class="label">End Date:</span>
                    <span class="value">' . date('F d, Y', strtotime($payment['end_date'])) . '</span>
                </div>
            </div>

            <div class="section">
                <div class="section-title">PAYMENT INFORMATION</div>
                <div class="info-row">
                    <span class="label">Payment Date:</span>
                    <span class="value">' . date('F d, Y h:i A', strtotime($payment['payment_date'])) . '</span>
                </div>
                <div class="info-row">
                    <span class="label">Payment Method:</span>
                    <span class="value">' . ucfirst($payment['payment_method'] ?? 'Cash') . '</span>
                </div>
                <div class="info-row">
                    <span class="label">Transaction ID:</span>
                    <span class="value">#' . str_pad($payment_id, 6, '0', STR_PAD_LEFT) . '</span>
                </div>
                ' . ($payment['confirmed_by_name'] ? '
                <div class="info-row">
                    <span class="label">Processed By:</span>
                    <span class="value">' . htmlspecialchars($payment['confirmed_by_name']) . '</span>
                </div>' : '') . '
            </div>

            <div class="amount-section">
                <div class="total-amount">
                    <span>TOTAL AMOUNT PAID</span>
                    <span>₱' . number_format($payment['amount'], 2) . '</span>
                </div>
            </div>

            <div class="footer-note">
                <strong>Important:</strong> Please keep this receipt for your records. This serves as proof of payment for your gym membership. 
                For any inquiries, please contact the gym reception.
            </div>

            <div class="footer">
                <p>Thank you for choosing FitTrack Gym!</p>
                <p style="margin-top: 10px;">
                    Generated on ' . date('F d, Y h:i A') . '<br>
                    FitTrack Gym Management System
                </p>
            </div>
        </div>

        <script>
            // Auto print for PDF generation
            if (window.location.search.includes("autoprint=1")) {
                window.print();
                setTimeout(function() {
                    window.close();
                }, 500);
            }
        </script>
    </body>
    </html>';

    // Set headers for HTML download (user can print as PDF)
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: inline; filename="receipt_' . $payment_id . '.html"');
    
    echo $html;
    
} catch (PDOException $e) {
    http_response_code(500);
    exit('Error generating receipt');
}
?>