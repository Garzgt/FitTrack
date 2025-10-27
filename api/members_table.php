<?php
require_once '../config/db.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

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

foreach ($members as $m): ?>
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
    <button class="action-btn view-btn" data-id="<?= $m['id'] ?>" title="View"><i class="bi bi-eye"></i></button>
    <button class="action-btn edit-btn" data-id="<?= $m['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></button>
    <button class="action-btn delete-btn" data-id="<?= $m['id'] ?>" title="Delete"><i class="bi bi-trash"></i></button>
</td>
</tr>
<?php endforeach; if (empty($members)): ?>
<tr>
    <td colspan="8" class="text-center text-muted">No members found.</td>
</tr>
<?php endif; ?>