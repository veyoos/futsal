<?php
/**
 * اطلاعات کامل یک تیم به‌صورت JSON — برای پاپ‌آپ نمایش تیم در سایت
 * خروجی: نام گروه، نام تیم، سرمربی، سرپرست و بازیکنان (عکس، پست، پیراهن، گل، کارت زرد/قرمز)
 */
require '../includes/init.php';
header('Content-Type: application/json; charset=utf-8');

$id = (int)($_GET['id'] ?? 0);
$team = $id ? find_row('teams', $id) : null;
if (!$team) {
    http_response_code(404);
    echo json_encode(['error' => 'تیم یافت نشد'], JSON_UNESCAPED_UNICODE);
    exit;
}

$groupName = '—';
if (!empty($team['group_id'])) {
    $g = find_row('groups_tbl', $team['group_id']);
    if ($g) $groupName = 'گروه ' . $g['name'];
}
$orgName = '—';
if (!empty($team['org_unit_id'])) {
    $o = find_row('org_units', $team['org_unit_id']);
    if ($o) $orgName = $o['name'];
}
$logoUrl = a('Logo.png');
if (!empty($team['logo_id'])) {
    $logo = find_row('logos', $team['logo_id']);
    if ($logo) $logoUrl = a(TEAM_LOGOS . $logo['filename']);
}

// ترکیب تیم: بازیکنان قطعی و در انتظار تأیید + آمار گل و کارت هر بازیکن
$stmt = $pdo->prepare("SELECT p.id, p.first_name, p.last_name, p.position, p.photo, p.photo_jersey,
        tr.jersey_number AS jersey, tr.status AS tr_status,
        (SELECT COUNT(*) FROM match_events e WHERE e.player_id = p.id AND e.event_type = 'goal') AS goals,
        (SELECT COUNT(*) FROM match_events e WHERE e.player_id = p.id AND e.event_type = 'yellow') AS yellows,
        (SELECT COUNT(*) FROM match_events e WHERE e.player_id = p.id AND e.event_type = 'red') AS reds
    FROM transfers tr
    JOIN players p ON p.id = tr.player_id
    WHERE tr.team_id = ? AND tr.status IN ('accepted', 'pending')
    ORDER BY tr.status DESC, tr.jersey_number ASC");
$stmt->execute([$id]);
$players = [];
foreach ($stmt->fetchAll() as $p) {
    $photo = !empty($p['photo_jersey']) ? $p['photo_jersey'] : (!empty($p['photo']) ? $p['photo'] : 'Logo.png');
    $players[] = [
        'name'     => trim($p['first_name'] . ' ' . $p['last_name']),
        'photo'    => a($photo),
        'position' => $p['position'] === 'goalkeeper' ? 'دروازه‌بان' : 'بازیکن',
        'jersey'   => $p['jersey'] !== null ? (int)$p['jersey'] : null,
        'goals'    => (int)$p['goals'],
        'yellow'   => (int)$p['yellows'],
        'red'      => (int)$p['reds'],
        'pending'  => $p['tr_status'] === 'pending',
    ];
}

echo json_encode([
    'name'    => $team['name'],
    'logo'    => $logoUrl,
    'group'   => $groupName,
    'org'     => $orgName,
    'coach'   => $team['coach_name'] ?: '—',
    'manager' => $team['manager_name'] ?: '—',
    'players' => $players,
], JSON_UNESCAPED_UNICODE);
