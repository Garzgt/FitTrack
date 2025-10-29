<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user info
$stmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get current pending payment
$stmt = $conn->prepare("
    SELECT p.*, 
           m.start_date, 
           m.end_date,
           mp.name as plan_name,
           mp.duration_days,
           mp.description as plan_description
    FROM payments p
    JOIN memberships m ON p.membership_id = m.id
    JOIN membership_plans mp ON m.plan_id = mp.id
    WHERE p.user_id = ? AND p.status = 'pending'
    ORDER BY p.created_at DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$pending_payment = $stmt->fetch();

// Get payment history
$stmt = $conn->prepare("
    SELECT p.*, 
           m.start_date, 
           m.end_date,
           mp.name as plan_name,
           mp.duration_days,
           u.full_name as confirmed_by_name
    FROM payments p
    JOIN memberships m ON p.membership_id = m.id
    JOIN membership_plans mp ON m.plan_id = mp.id
    LEFT JOIN users u ON p.confirmed_by = u.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
    LIMIT 20
");
$stmt->execute([$user_id]);
$payment_history = $stmt->fetchAll();

// Calculate statistics
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_payments,
        SUM(CASE WHEN status = 'confirmed' THEN amount ELSE 0 END) as total_paid,
        COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_payments,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_payments
    FROM payments
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

// Get latest confirmed payment for active membership
$stmt = $conn->prepare("
    SELECT p.*, mp.name as plan_name
    FROM payments p
    JOIN memberships m ON p.membership_id = m.id
    JOIN membership_plans mp ON m.plan_id = mp.id
    WHERE p.user_id = ? AND p.status = 'confirmed' AND m.status = 'active'
    ORDER BY p.payment_date DESC
    LIMIT 1
");
$stmt->execute([$user_id]);
$active_payment = $stmt->fetch();
?>

<div class="payment-container">
    <div class="container-fluid">
        
        <!-- Page Header -->
        <div class="page-header mb-4">
            <div>
                <h1 class="page-title">
                    <i class="bi bi-credit-card"></i>
                    Payment Center
                </h1>
                <p class="page-subtitle">Manage your membership payments and view transaction history</p>
            </div>
        </div>

        <!-- Payment Statistics -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-blue">
                    <i class="bi bi-receipt stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">Total Transactions</div>
                        <div class="stat-value"><?php echo $stats['total_payments']; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-green">
                    <i class="bi bi-cash-stack stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">Total Paid</div>
                        <div class="stat-value">₱<?php echo number_format($stats['total_paid'], 0); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-yellow">
                    <i class="bi bi-clock-history stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">Pending</div>
                        <div class="stat-value"><?php echo $stats['pending_payments']; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
                <div class="stat-card stat-purple">
                    <i class="bi bi-check-circle stat-icon"></i>
                    <div class="stat-content">
                        <div class="stat-label">Confirmed</div>
                        <div class="stat-value"><?php echo $stats['confirmed_payments']; ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Payment Alert -->
        <?php if ($pending_payment): ?>
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="pending-payment-card">
                    <div class="pending-header">
                        <div>
                            <h3 class="pending-title">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                Pending Payment Required
                            </h3>
                            <p class="pending-subtitle">
                                Please complete this payment at the gym counter to activate your membership
                            </p>
                        </div>
                        <div class="pending-badge">
                            <span class="badge bg-warning">
                                <i class="bi bi-clock-fill"></i> Payment Pending
                            </span>
                        </div>
                    </div>

                    <div class="pending-body">
                        <div class="row g-4">
                            <!-- Payment Details -->
                            <div class="col-12 col-lg-6">
                                <div class="payment-detail-card">
                                    <h5 class="detail-title">
                                        <i class="bi bi-file-text"></i> Payment Details
                                    </h5>
                                    <div class="detail-list">
                                        <div class="detail-item">
                                            <span class="detail-label">Payment ID:</span>
                                            <span class="detail-value">#<?php echo str_pad($pending_payment['id'], 6, '0', STR_PAD_LEFT); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Plan:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($pending_payment['plan_name']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Duration:</span>
                                            <span class="detail-value"><?php echo $pending_payment['duration_days']; ?> Days</span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Amount Due:</span>
                                            <span class="detail-value text-warning fw-bold">
                                                ₱<?php echo number_format($pending_payment['amount'], 2); ?>
                                            </span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Created:</span>
                                            <span class="detail-value">
                                                <?php echo date('M d, Y h:i A', strtotime($pending_payment['created_at'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Instructions -->
                            <div class="col-12 col-lg-6">
                                <div class="payment-instructions">
                                    <h5 class="instruction-title">
                                        <i class="bi bi-info-circle"></i> How to Pay
                                    </h5>
                                    <ol class="instruction-list">
                                        <li>Visit the gym reception counter</li>
                                        <li>Provide your Payment ID: <strong>#<?php echo str_pad($pending_payment['id'], 6, '0', STR_PAD_LEFT); ?></strong></li>
                                        <li>Pay the amount of <strong>₱<?php echo number_format($pending_payment['amount'], 2); ?></strong></li>
                                        <li>Get your payment receipt</li>
                                        <li>Your membership will be activated immediately</li>
                                    </ol>
                                    <div class="payment-methods">
                                        <p class="methods-title">Accepted Payment Methods:</p>
                                        <div class="method-icons">
                                            <span class="method-badge"><i class="bi bi-cash"></i> Cash</span>
                                            <span class="method-badge"><i class="bi bi-credit-card-2-front"></i> Card</span>
                                            <span class="method-badge"><i class="bi bi-phone"></i> GCash</span>
                                            <span class="method-badge"><i class="bi bi-wallet2"></i> PayMaya</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- QR Code for Payment ID -->
                        <div class="payment-qr-section">
                            <div class="qr-card">
                                <h5>Quick Payment Reference</h5>
                                <div class="qr-code" id="paymentQR"></div>
                                <p class="qr-text">Show this QR code at the counter</p>
                                <p class="qr-id">Payment ID: #<?php echo str_pad($pending_payment['id'], 6, '0', STR_PAD_LEFT); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Active Membership Payment -->
        <?php if ($active_payment && !$pending_payment): ?>
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="active-payment-card">
                    <div class="active-header">
                        <h4>
                            <i class="bi bi-check-circle-fill text-success"></i>
                            Current Active Membership
                        </h4>
                    </div>
                    <div class="active-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="active-info">
                                    <span class="info-label">Plan</span>
                                    <span class="info-value"><?php echo htmlspecialchars($active_payment['plan_name']); ?></span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="active-info">
                                    <span class="info-label">Amount Paid</span>
                                    <span class="info-value text-success">₱<?php echo number_format($active_payment['amount'], 2); ?></span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="active-info">
                                    <span class="info-label">Payment Date</span>
                                    <span class="info-value"><?php echo date('M d, Y', strtotime($active_payment['payment_date'])); ?></span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="active-info">
                                    <span class="info-label">Payment Method</span>
                                    <span class="info-value"><?php echo ucfirst($active_payment['payment_method'] ?? 'Cash'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Payment History -->
        <div class="row g-4">
            <div class="col-12">
                <div class="payment-card">
                    <div class="payment-card-header">
                        <h4><i class="bi bi-clock-history"></i> Payment History</h4>
                        <button class="btn btn-export" onclick="exportPaymentHistory()">
                            <i class="bi bi-download"></i> Export
                        </button>
                    </div>
                    <div class="payment-card-body p-0">
                        <?php if (count($payment_history) > 0): ?>
                        <div class="table-responsive">
                            <table class="table payment-history-table">
                                <thead>
                                    <tr>
                                        <th>Payment ID</th>
                                        <th>Plan</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payment_history as $payment): ?>
                                    <tr>
                                        <td class="fw-bold">#<?php echo str_pad($payment['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars($payment['plan_name']); ?></td>
                                        <td class="fw-bold">
                                            <?php if ($payment['status'] === 'confirmed'): ?>
                                                <span class="text-success">₱<?php echo number_format($payment['amount'], 2); ?></span>
                                            <?php else: ?>
                                                <span>₱<?php echo number_format($payment['amount'], 2); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($payment['payment_date']): ?>
                                                <?php echo date('M d, Y', strtotime($payment['payment_date'])); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Not paid</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($payment['payment_method']): ?>
                                                <span class="method-tag">
                                                    <?php echo ucfirst($payment['payment_method']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($payment['status'] === 'confirmed'): ?>
                                                <span class="badge bg-success">
                                                    <i class="bi bi-check-circle"></i> Confirmed
                                                </span>
                                            <?php elseif ($payment['status'] === 'pending'): ?>
                                                <span class="badge bg-warning">
                                                    <i class="bi bi-clock"></i> Pending
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">
                                                    <i class="bi bi-x-circle"></i> Cancelled
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn-action btn-view" 
                                                    onclick="viewPaymentDetails(<?php echo $payment['id']; ?>)"
                                                    title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <?php if ($payment['status'] === 'confirmed'): ?>
                                                <button class="btn-action btn-receipt" 
                                                        onclick="downloadReceipt(<?php echo $payment['id']; ?>)"
                                                        title="Download Receipt">
                                                    <i class="bi bi-download"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h4>No Payment History</h4>
                            <p>You don't have any payment records yet</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Payment Details Modal -->
<div class="modal fade" id="paymentDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-receipt"></i> Payment Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="paymentDetailsContent">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden data for QR generation -->
<?php if ($pending_payment): ?>
<input type="hidden" id="pendingPaymentId" value="<?php echo $pending_payment['id']; ?>">
<?php endif; ?>