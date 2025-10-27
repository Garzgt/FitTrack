<?php
require_once '../../config/db.php';

// Enable error logging for debugging
error_log("=== PAYMENTS PAGE LOADED ===");

try {
    // Fetch pending payments with better error handling
    $pendingQuery = "
        SELECT 
            p.id,
            p.user_id,
            p.membership_id,
            p.amount,
            p.payment_date,
            p.payment_method,
            u.full_name,
            u.email,
            u.phone,
            mp.name as plan_name,
            mp.duration_days
        FROM payments p
        INNER JOIN users u ON p.user_id = u.id
        INNER JOIN memberships m ON p.membership_id = m.id
        INNER JOIN membership_plans mp ON m.plan_id = mp.id
        WHERE p.status = 'pending'
        ORDER BY p.payment_date DESC
    ";
    
    $pendingPayments = $conn->query($pendingQuery)->fetchAll(PDO::FETCH_ASSOC);
    error_log("Pending payments found: " . count($pendingPayments));

    // Fetch payment history (confirmed and cancelled)
    $historyQuery = "
        SELECT 
            p.id,
            p.amount,
            p.payment_date,
            p.payment_method,
            p.status,
            u.full_name,
            mp.name as plan_name,
            admin.full_name as confirmed_by_name
        FROM payments p
        INNER JOIN users u ON p.user_id = u.id
        INNER JOIN memberships m ON p.membership_id = m.id
        INNER JOIN membership_plans mp ON m.plan_id = mp.id
        LEFT JOIN users admin ON p.confirmed_by = admin.id
        WHERE p.status IN ('confirmed', 'cancelled')
        ORDER BY p.payment_date DESC
        LIMIT 100
    ";
    
    $paymentHistory = $conn->query($historyQuery)->fetchAll(PDO::FETCH_ASSOC);
    error_log("Payment history found: " . count($paymentHistory));

    // Get payment statistics
    $totalRevenue = $conn->query("
        SELECT COALESCE(SUM(amount), 0) 
        FROM payments 
        WHERE status='confirmed'
    ")->fetchColumn();

    $pendingCount = count($pendingPayments);

    $confirmedToday = $conn->query("
        SELECT COUNT(*) 
        FROM payments 
        WHERE status='confirmed' 
        AND DATE(payment_date) = CURDATE()
    ")->fetchColumn();

    $monthlyRevenue = $conn->query("
        SELECT COALESCE(SUM(amount), 0) 
        FROM payments 
        WHERE status='confirmed' 
        AND MONTH(payment_date) = MONTH(CURDATE()) 
        AND YEAR(payment_date) = YEAR(CURDATE())
    ")->fetchColumn();

    error_log("Statistics - Total Revenue: " . $totalRevenue . ", Pending: " . $pendingCount . ", Today: " . $confirmedToday);

} catch (Exception $e) {
    error_log("ERROR in payments.php: " . $e->getMessage());
    $pendingPayments = [];
    $paymentHistory = [];
    $totalRevenue = 0;
    $pendingCount = 0;
    $confirmedToday = 0;
    $monthlyRevenue = 0;
}
?>
<link rel="stylesheet" href="section/style/payments.css">

<div class="payments-container px-4 px-md-5">
    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="bi bi-cash-coin"></i></div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-value">₱<?= number_format($totalRevenue, 2) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-label">This Month</div>
                <div class="stat-value">₱<?= number_format($monthlyRevenue, 2) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-yellow">
                <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-label">Pending Payments</div>
                <div class="stat-value"><?= $pendingCount ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-orange">
                <div class="stat-icon"><i class="bi bi-check-circle"></i></div>
                <div class="stat-label">Confirmed Today</div>
                <div class="stat-value"><?= $confirmedToday ?></div>
            </div>
        </div>
    </div>

    <!-- Pending Payments Section -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="payment-panel">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="bi bi-exclamation-circle me-2"></i>Pending Payments
                    </h5>
                    <div class="d-flex align-items-center gap-3">
                        <span class="badge bg-warning text-dark"><?= $pendingCount ?> Pending</span>
                        <button class="btn btn-sm btn-outline-light" onclick="refreshPayments()">
                            <i class="bi bi-arrow-clockwise me-1"></i>Refresh
                        </button>
                    </div>
                </div>
                
                <?php if (empty($pendingPayments)): ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <p>No pending payments at the moment</p>
                        <small class="text-muted">All payments have been processed</small>
                    </div>
                <?php else: ?>
                    <div class="row g-3" id="pending-payments-grid">
                        <?php foreach ($pendingPayments as $payment): ?>
                            <div class="col-12 col-md-6 col-lg-4" data-payment-card="<?= $payment['id'] ?>">
                                <div class="payment-card pending-card">
                                    <div class="card-header">
                                        <div class="member-info">
                                            <div class="member-avatar">
                                                <?= strtoupper(substr($payment['full_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="member-name"><?= htmlspecialchars($payment['full_name']) ?></div>
                                                <div class="member-email"><?= htmlspecialchars($payment['email']) ?></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="payment-detail">
                                            <i class="bi bi-tag"></i>
                                            <span><?= htmlspecialchars($payment['plan_name']) ?></span>
                                        </div>
                                        <div class="payment-detail">
                                            <i class="bi bi-calendar3"></i>
                                            <span><?= $payment['duration_days'] ?> days</span>
                                        </div>
                                        <div class="payment-detail">
                                            <i class="bi bi-credit-card"></i>
                                            <span><?= htmlspecialchars($payment['payment_method']) ?></span>
                                        </div>
                                        <div class="payment-detail">
                                            <i class="bi bi-clock"></i>
                                            <span><?= date('M d, Y h:i A', strtotime($payment['payment_date'])) ?></span>
                                        </div>
                                        <div class="payment-detail">
                                            <i class="bi bi-telephone"></i>
                                            <span><?= htmlspecialchars($payment['phone']) ?></span>
                                        </div>
                                        <div class="payment-amount">
                                            ₱<?= number_format($payment['amount'], 2) ?>
                                        </div>
                                    </div>
                                    <div class="card-footer">
                                        <button class="btn btn-confirm" 
                                                data-action="confirm"
                                                data-payment-id="<?= $payment['id'] ?>" 
                                                data-user-id="<?= $payment['user_id'] ?>" 
                                                data-membership-id="<?= $payment['membership_id'] ?>"
                                                data-member-name="<?= htmlspecialchars($payment['full_name']) ?>">
                                            <i class="bi bi-check-circle me-1"></i>Confirm
                                        </button>
                                        <button class="btn btn-cancel" 
                                                data-action="cancel"
                                                data-payment-id="<?= $payment['id'] ?>"
                                                data-member-name="<?= htmlspecialchars($payment['full_name']) ?>">
                                            <i class="bi bi-x-circle me-1"></i>Cancel
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Payment History Section -->
    <div class="row g-3">
        <div class="col-12">
            <div class="payment-panel">
                <div class="panel-header">
                    <h5 class="panel-title"><i class="bi bi-clock-history me-2"></i>Payment History</h5>
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" id="searchHistory" placeholder="Search payments..." autocomplete="off">
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-dark table-hover" id="historyTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Member</th>
                                <th>Plan</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Confirmed By</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($paymentHistory)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No payment history found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($paymentHistory as $payment): ?>
                                    <tr>
                                        <td>#<?= $payment['id'] ?></td>
                                        <td><?= htmlspecialchars($payment['full_name']) ?></td>
                                        <td><?= htmlspecialchars($payment['plan_name']) ?></td>
                                        <td class="amount">₱<?= number_format($payment['amount'], 2) ?></td>
                                        <td><?= date('M d, Y h:i A', strtotime($payment['payment_date'])) ?></td>
                                        <td><?= htmlspecialchars($payment['payment_method']) ?></td>
                                        <td><?= $payment['confirmed_by_name'] ?? '-' ?></td>
                                        <td>
                                            <?php if ($payment['status'] === 'confirmed'): ?>
                                                <span class="badge-status confirmed">Confirmed</span>
                                            <?php else: ?>
                                                <span class="badge-status cancelled">Cancelled</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize payments page after DOM is ready
if (typeof window.initPaymentsPage === 'function') {
    window.initPaymentsPage();
}
</script>