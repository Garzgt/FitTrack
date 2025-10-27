<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$id = $_GET['id'] ?? null;
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
    exit;
}

$sql = "
    SELECT u.id, u.full_name, u.email, u.phone, u.profile_picture, 
           m.id AS membership_id, mp.name AS plan_name, m.status AS membership_status, m.end_date
    FROM users u
    LEFT JOIN memberships m ON u.id = m.user_id AND m.status IN ('active', 'pending', 'expired')
    LEFT JOIN membership_plans mp ON m.plan_id = mp.id
    WHERE u.id = ? AND u.role = 'member'
    LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->execute([$id]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if ($member) {
    if ($member['profile_picture']) {
        $member['profile_picture'] = base64_encode($member['profile_picture']);
    }
    echo json_encode(['success' => true, 'member' => $member]);
} else {
    echo json_encode(['success' => false, 'message' => 'Member not found']);
}