<?php
session_start();
require_once '../config/db.php';
require_once '../vendor/setasign/fpdf/fpdf.php'; // Direct include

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
               u.address as member_address,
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

    // Create custom PDF class extending FPDF
    class ReceiptPDF extends Fpdf {
        private $payment_id;
        
        function __construct($payment_id) {
            parent::__construct();
            $this->payment_id = $payment_id;
        }
        
        // Page header
        function Header() {
            // Logo/Title area with background
            $this->SetFillColor(35, 37, 42); // Dark background
            $this->Rect(0, 0, 210, 40, 'F');
            
            // Gym name
            $this->SetFont('Arial', 'B', 24);
            $this->SetTextColor(255, 127, 80); // Coral color
            $this->SetY(10);
            $this->Cell(0, 10, 'FITTRACK GYM', 0, 1, 'C');
            
            // Receipt title
            $this->SetFont('Arial', '', 16);
            $this->SetTextColor(255, 255, 255);
            $this->Cell(0, 8, 'PAYMENT RECEIPT', 0, 1, 'C');
            
            // Receipt number
            $this->SetFont('Arial', '', 10);
            $this->SetTextColor(200, 200, 200);
            $this->Cell(0, 5, 'Receipt #' . str_pad($this->payment_id, 6, '0', STR_PAD_LEFT), 0, 1, 'C');
            
            $this->Ln(15);
        }
        
        // Page footer
        function Footer() {
            $this->SetY(-30);
            
            // Thank you message
            $this->SetFont('Arial', 'I', 10);
            $this->SetTextColor(100, 100, 100);
            $this->Cell(0, 5, 'Thank you for choosing FitTrack Gym!', 0, 1, 'C');
            
            // Footer line
            $this->SetDrawColor(200, 200, 200);
            $this->Line(20, $this->GetY() + 2, 190, $this->GetY() + 2);
            
            // Page number and generation date
            $this->SetY(-15);
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(128, 128, 128);
            $this->Cell(95, 10, 'Generated: ' . date('Y-m-d H:i:s'), 0, 0, 'L');
            $this->Cell(95, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'R');
        }
        
        // Section header
        function SectionHeader($title) {
            $this->SetFont('Arial', 'B', 12);
            $this->SetFillColor(255, 127, 80);
            $this->SetTextColor(255, 255, 255);
            $this->Cell(0, 9, strtoupper($title), 0, 1, 'L', true);
            $this->SetTextColor(0, 0, 0);
            $this->Ln(2);
        }
        
        // Info row
        function InfoRow($label, $value, $highlight = false) {
            $this->SetFont('Arial', '', 10);
            $this->SetTextColor(80, 80, 80);
            $this->Cell(50, 7, $label . ':', 0, 0, 'L');
            
            if ($highlight) {
                $this->SetFont('Arial', 'B', 10);
                $this->SetTextColor(255, 127, 80);
            } else {
                $this->SetFont('Arial', '', 10);
                $this->SetTextColor(0, 0, 0);
            }
            $this->Cell(0, 7, $value, 0, 1, 'L');
        }
        
        // Colored box
        function ColoredBox($text, $color = 'green') {
            $colors = [
                'green' => [46, 204, 113],
                'orange' => [255, 127, 80],
                'blue' => [52, 152, 219],
                'red' => [231, 76, 60]
            ];
            
            $rgb = $colors[$color] ?? $colors['green'];
            $this->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
            $this->SetTextColor(255, 255, 255);
            $this->SetFont('Arial', 'B', 10);
            $this->Cell(30, 6, $text, 0, 1, 'C', true);
            $this->SetTextColor(0, 0, 0);
        }
    }

    // Create PDF instance
    $pdf = new ReceiptPDF($payment_id);
    $pdf->AliasNbPages();
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(true, 35);

    // Status badge (top right)
    $pdf->SetXY(160, 45);
    $pdf->ColoredBox('PAID', 'green');

    // Member Information Section
    $pdf->SetY(55);
    $pdf->SectionHeader('Member Information');
    $pdf->InfoRow('Name', $payment['member_name']);
    $pdf->InfoRow('Email', $payment['member_email']);
    $pdf->InfoRow('Phone', $payment['member_phone'] ?? 'Not provided');
    if ($payment['member_address']) {
        $pdf->InfoRow('Address', $payment['member_address']);
    }
    $pdf->Ln(5);

    // Membership Details Section
    $pdf->SectionHeader('Membership Details');
    $pdf->InfoRow('Membership Plan', $payment['plan_name'], true);
    $pdf->InfoRow('Duration', $payment['duration_days'] . ' Days');
    $pdf->InfoRow('Start Date', date('F d, Y', strtotime($payment['start_date'])));
    $pdf->InfoRow('End Date', date('F d, Y', strtotime($payment['end_date'])));
    $pdf->Ln(5);

    // Payment Information Section
    $pdf->SectionHeader('Payment Information');
    $pdf->InfoRow('Payment Date', date('F d, Y h:i A', strtotime($payment['payment_date'])));
    $pdf->InfoRow('Payment Method', ucfirst($payment['payment_method'] ?? 'Cash'));
    $pdf->InfoRow('Transaction ID', '#' . str_pad($payment_id, 6, '0', STR_PAD_LEFT));
    if ($payment['confirmed_by_name']) {
        $pdf->InfoRow('Processed By', $payment['confirmed_by_name']);
    }
    $pdf->Ln(10);

    // Amount Box
    $pdf->SetFillColor(245, 245, 245);
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->SetLineWidth(0.5);
    
    // Amount box background
    $pdf->Rect(20, $pdf->GetY(), 170, 25, 'FD');
    
    // Amount text
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetTextColor(50, 50, 50);
    $pdf->SetY($pdf->GetY() + 5);
    $pdf->Cell(0, 8, 'TOTAL AMOUNT PAID', 0, 1, 'C');
    
    $pdf->SetFont('Arial', 'B', 20);
    $pdf->SetTextColor(255, 127, 80);
    $pdf->Cell(0, 8, 'PHP ' . number_format($payment['amount'], 2), 0, 1, 'C');
    
    // Reset text color
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Ln(15);

    // Terms and Conditions
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(0, 6, 'IMPORTANT NOTES:', 0, 1, 'L');
    
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(80, 80, 80);
    $notes = [
        '1. This receipt serves as proof of payment for your gym membership.',
        '2. Please keep this receipt for your records and future reference.',
        '3. Membership is non-transferable and non-refundable.',
        '4. For any inquiries, please contact the gym reception.',
        '5. Terms and conditions apply as per gym membership agreement.'
    ];
    
    foreach ($notes as $note) {
        $pdf->Cell(0, 5, $note, 0, 1, 'L');
    }
    
    // QR Code placeholder
    $pdf->Ln(10);
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->SetLineWidth(0.3);
    $pdf->Rect(85, $pdf->GetY(), 40, 40, 'D');
    $pdf->SetFont('Arial', 'I', 8);
    $pdf->SetY($pdf->GetY() + 42);
    $pdf->Cell(0, 5, 'Scan for digital verification', 0, 1, 'C');

    // Output the PDF
    $filename = 'FitTrack_Receipt_' . str_pad($payment_id, 6, '0', STR_PAD_LEFT) . '.pdf';
    $pdf->Output('D', $filename); // 'D' forces download

} catch (PDOException $e) {
    error_log('PDF Generation Error: ' . $e->getMessage());
    http_response_code(500);
    exit('Error generating receipt. Please try again later.');
} catch (Exception $e) {
    error_log('PDF Error: ' . $e->getMessage());
    http_response_code(500);
    exit('Error creating PDF document.');
}
?>