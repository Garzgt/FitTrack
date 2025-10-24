<?php
require_once '../../config/db.php';

// Handle search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

// Build query
$sql = "
    SELECT u.id, u.full_name, u.email, u.phone, u.profile_picture, 
           m.id AS membership_id, mp.name AS plan_name, m.status AS membership_status, m.end_date
    FROM users u
    LEFT JOIN memberships m ON u.id = m.user_id AND m.status IN ('active', 'pending', 'expired')
    LEFT JOIN membership_plans mp ON m.plan_id = mp.id
    WHERE u.role = 'member'
";
$params = [];
if ($search !== '') {
    $sql .= " AND (u.full_name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($status !== '' && in_array($status, ['active', 'pending', 'expired'])) {
    $sql .= " AND m.status = :status";
    $params[':status'] = $status;
}
$sql .= " ORDER BY u.full_name ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<link rel="stylesheet" href="section/style/members.css">
<div class="members-container px-4 px-md-5">
    <div class="members-header">
        <h2>Members</h2>
        <div class="members-controls">
            <div class="search-group">
                <span class="search-icon"><i class="bi bi-search"></i></span>
                <input type="text" id="member-search" placeholder="Search members..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="filter-group">
                <label for="member-status" class="filter-label">Status</label>
                <select id="member-status">
                    <option value="">All</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Expired</option>
                </select>
            </div>
        </div>
    </div>
    <div class="members-table-wrap">
        <table class="table members-table">
            <thead>
                <tr>
                    <th>Profile</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Membership Plan</th>
                    <th>Status</th>
                    <th>End Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $m): ?>
                <tr>
                    <td>
                        <?php if ($m['profile_picture']): ?>
                            <img src="data:image/jpeg;base64,<?= base64_encode($m['profile_picture']) ?>" class="member-avatar" alt="Avatar">
                        <?php else: ?>
                            <img src="../img/logo.png" class="member-avatar" alt="Avatar">
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($m['full_name']) ?></td>
                    <td><?= htmlspecialchars($m['email']) ?></td>
                    <td><?= htmlspecialchars($m['phone']) ?></td>
                    <td><?= htmlspecialchars($m['plan_name'] ?? '-') ?></td>
                    <td>
                        <?php
                        $statusClass = '';
                        if ($m['membership_status'] === 'active') $statusClass = 'badge-active';
                        elseif ($m['membership_status'] === 'pending') $statusClass = 'badge-pending';
                        elseif ($m['membership_status'] === 'expired') $statusClass = 'badge-expired';
                        ?>
                        <span class="status-badge <?= $statusClass ?>">
                            <?= ucfirst($m['membership_status'] ?? '-') ?>
                        </span>
                    </td>
                    <td><?= $m['end_date'] ?? '-' ?></td>
                    <td>
                        <button class="action-btn" title="View"><i class="bi bi-eye"></i></button>
                        <button class="action-btn" title="Edit"><i class="bi bi-pencil"></i></button>
                        <button class="action-btn" title="Delete"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
                <?php endforeach; if (empty($members)): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted">No members found.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
