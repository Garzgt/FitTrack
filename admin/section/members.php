<?php
require_once '../../config/db.php';

error_log("=== MEMBERS PAGE LOADED ===");

try {
    // Get filter from query string (default: all)
    $filter = $_GET['filter'] ?? 'all';
    
    // Build WHERE clause based on filter
    $whereClause = "WHERE u.role = 'member'";
    switch ($filter) {
        case 'active':
            $whereClause .= " AND u.status = 'active'";
            break;
        case 'pending':
            $whereClause .= " AND u.status = 'pending'";
            break;
        case 'inactive':
            $whereClause .= " AND u.status = 'inactive'";
            break;
        case 'expired':
            $whereClause .= " AND m.status = 'expired'";
            break;
    }

    // ✅ FIXED: Get only the LATEST membership for each user
    $membersQuery = "
        SELECT 
            u.id,
            u.username,
            u.email,
            u.full_name,
            u.phone,
            u.address,
            u.status as user_status,
            u.created_at,
            u.profile_picture,
            m.id as membership_id,
            m.status as membership_status,
            m.payment_status,
            m.start_date,
            m.end_date,
            mp.name as plan_name,
            mp.price as plan_price,
            mp.duration_days,
            COALESCE(p.amount, 0) as payment_amount,
            p.status as payment_status,
            DATEDIFF(m.end_date, CURDATE()) as days_remaining
        FROM users u
        LEFT JOIN (
            SELECT m1.*
            FROM memberships m1
            INNER JOIN (
                SELECT user_id, MAX(id) as max_id
                FROM memberships
                GROUP BY user_id
            ) m2 ON m1.user_id = m2.user_id AND m1.id = m2.max_id
        ) m ON u.id = m.user_id
        LEFT JOIN membership_plans mp ON m.plan_id = mp.id
        LEFT JOIN (
            SELECT p1.*
            FROM payments p1
            INNER JOIN (
                SELECT membership_id, MAX(id) as max_id
                FROM payments
                GROUP BY membership_id
            ) p2 ON p1.membership_id = p2.membership_id AND p1.id = p2.max_id
        ) p ON m.id = p.membership_id
        $whereClause
        ORDER BY u.created_at DESC
    ";
    
    $members = $conn->query($membersQuery)->fetchAll(PDO::FETCH_ASSOC);
    error_log("✅ Members found: " . count($members));

    // Get statistics
    $totalMembers = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn();
    $activeMembers = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'member' AND status = 'active'")->fetchColumn();
    $pendingMembers = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'member' AND status = 'pending'")->fetchColumn();
    $expiredMemberships = $conn->query("
        SELECT COUNT(DISTINCT m.user_id) 
        FROM memberships m
        INNER JOIN (
            SELECT user_id, MAX(id) as max_id
            FROM memberships
            GROUP BY user_id
        ) latest ON m.user_id = latest.user_id AND m.id = latest.max_id
        WHERE m.status = 'expired'
    ")->fetchColumn();

    error_log("Stats - Total: $totalMembers | Active: $activeMembers | Pending: $pendingMembers | Expired: $expiredMemberships");

} catch (Exception $e) {
    error_log("❌ ERROR in members.php: " . $e->getMessage());
    $members = [];
    $totalMembers = 0;
    $activeMembers = 0;
    $pendingMembers = 0;
    $expiredMemberships = 0;
}
?>
<link rel="stylesheet" href="section/style/members.css">

<div class="members-container px-4 px-md-5">
    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card stat-blue" onclick="filterMembers('all')">
                <div class="stat-icon"><i class="bi bi-people"></i></div>
                <div class="stat-label">Total Members</div>
                <div class="stat-value"><?= $totalMembers ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-green" onclick="filterMembers('active')">
                <div class="stat-icon"><i class="bi bi-person-check"></i></div>
                <div class="stat-label">Active Members</div>
                <div class="stat-value"><?= $activeMembers ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-yellow" onclick="filterMembers('pending')">
                <div class="stat-icon"><i class="bi bi-person-exclamation"></i></div>
                <div class="stat-label">Pending Members</div>
                <div class="stat-value"><?= $pendingMembers ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card stat-red" onclick="filterMembers('expired')">
                <div class="stat-icon"><i class="bi bi-person-x"></i></div>
                <div class="stat-label">Expired Memberships</div>
                <div class="stat-value"><?= $expiredMemberships ?></div>
            </div>
        </div>
    </div>

    <!-- Members Management Panel -->
    <div class="row g-3">
        <div class="col-12">
            <div class="members-panel">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="bi bi-people-fill me-2"></i>Members Management
                    </h5>
                    <div class="header-actions">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="searchMembers" placeholder="Search members..." autocomplete="off">
                        </div>
                        <div class="filter-buttons">
                            <button class="btn-filter active" data-filter="all">All</button>
                            <button class="btn-filter" data-filter="active">Active</button>
                            <button class="btn-filter" data-filter="pending">Pending</button>
                            <button class="btn-filter" data-filter="expired">Expired</button>
                        </div>
                        <button class="btn btn-refresh" onclick="refreshMembers()">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                    </div>
                </div>

                <?php if (empty($members)): ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <p>No members found</p>
                        <small class="text-muted">Adjust your filters or add new members</small>
                    </div>
                <?php else: ?>
                    <!-- Members Grid View -->
                    <div class="members-grid" id="membersGrid">
                        <?php foreach ($members as $member): ?>
                            <div class="member-card" data-member-id="<?= $member['id'] ?>" data-status="<?= $member['user_status'] ?>">
                                <div class="member-card-header">
                                    <div class="member-avatar-large">
                                        <?php if (!empty($member['profile_picture'])): ?>
                                            <img src="data:image/jpeg;base64,<?= base64_encode($member['profile_picture']) ?>" alt="<?= htmlspecialchars($member['full_name']) ?>">
                                        <?php else: ?>
                                            <?= strtoupper(substr($member['full_name'], 0, 1)) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="member-status-badge status-<?= $member['user_status'] ?>">
                                        <?= ucfirst($member['user_status']) ?>
                                    </div>
                                </div>
                                
                                <div class="member-card-body">
                                    <h6 class="member-name"><?= htmlspecialchars($member['full_name']) ?></h6>
                                    <p class="member-email">
                                        <i class="bi bi-envelope"></i> <?= htmlspecialchars($member['email']) ?>
                                    </p>
                                    <p class="member-phone">
                                        <i class="bi bi-telephone"></i> <?= htmlspecialchars($member['phone']) ?>
                                    </p>

                                    <div class="membership-info">
                                        <?php if ($member['plan_name']): ?>
                                            <div class="info-row">
                                                <span class="label">Plan:</span>
                                                <span class="value"><?= htmlspecialchars($member['plan_name']) ?></span>
                                            </div>
                                            <div class="info-row">
                                                <span class="label">Status:</span>
                                                <span class="value status-<?= $member['membership_status'] ?>">
                                                    <?= ucfirst($member['membership_status']) ?>
                                                </span>
                                            </div>
                                            <?php if ($member['start_date']): ?>
                                                <div class="info-row">
                                                    <span class="label">Started:</span>
                                                    <span class="value"><?= date('M d, Y', strtotime($member['start_date'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($member['end_date']): ?>
                                                <div class="info-row">
                                                    <span class="label">Expires:</span>
                                                    <span class="value"><?= date('M d, Y', strtotime($member['end_date'])) ?></span>
                                                </div>
                                                <?php if ($member['days_remaining'] !== null && $member['days_remaining'] >= 0): ?>
                                                    <div class="info-row">
                                                        <span class="label">Days Left:</span>
                                                        <span class="value days-remaining <?= $member['days_remaining'] <= 7 ? 'text-danger' : '' ?>">
                                                            <?= $member['days_remaining'] ?> days
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <p class="text-muted"><i>No membership plan</i></p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="member-joined">
                                        <small>Joined: <?= date('M d, Y', strtotime($member['created_at'])) ?></small>
                                    </div>
                                </div>

                                <div class="member-card-footer">
                                    <button class="btn-action btn-view" onclick="viewMember(<?= $member['id'] ?>)" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button class="btn-action btn-edit" onclick="editMember(<?= $member['id'] ?>)" title="Edit Member">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php if ($member['user_status'] === 'active'): ?>
                                        <button class="btn-action btn-deactivate" onclick="toggleMemberStatus(<?= $member['id'] ?>, 'inactive')" title="Deactivate">
                                            <i class="bi bi-pause-circle"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="btn-action btn-activate" onclick="toggleMemberStatus(<?= $member['id'] ?>, 'active')" title="Activate">
                                            <i class="bi bi-play-circle"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn-action btn-delete" onclick="deleteMember(<?= $member['id'] ?>, '<?= htmlspecialchars($member['full_name']) ?>')" title="Delete Member">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Member Details Modal -->
<div class="modal fade" id="memberDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-circle me-2"></i>Member Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="memberDetailsContent">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Member Modal -->
<div class="modal fade" id="editMemberModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Member</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="editMemberContent">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize members page
if (typeof window.initMembersPage === 'function') {
    window.initMembersPage();
}
</script>