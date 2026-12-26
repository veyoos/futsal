<?php
require '../includes/init.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $teamId = (int)($_POST['team_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'approve') {
        $pdo->prepare("UPDATE teams SET approved=1 WHERE id=?")->execute([$teamId]);
        flash_set('تیم تأیید شد.', 'success');
    } elseif ($action === 'cancel_player') {
        $pid = (int)($_POST['player_id'] ?? 0);
        $pdo->prepare("UPDATE transfers SET status='cancelled' WHERE player_id=? AND team_id=? AND status IN ('pending','accepted')")
            ->execute([$pid, $teamId]);
        $pdo->prepare("UPDATE players SET team_id=NULL, jersey_number=NULL WHERE id=? AND team_id=?")->execute([$pid, $teamId]);
        flash_set('عضویت بازیکن لغو شد و بازیکن آزاد شد.', 'success');
    }
    redirect('admin/teams.php');
}

$stmt = $pdo->query("SELECT t.*, ou.name AS org_name, g.name AS group_name, l.filename AS logo_file, u.plain_pass,
    (SELECT COUNT(*) FROM transfers tr WHERE tr.team_id=t.id AND tr.status='accepted') AS player_count,
    (SELECT COUNT(*) FROM transfers tr WHERE tr.team_id=t.id AND tr.status='pending') AS pending_count
    FROM teams t
    LEFT JOIN org_units ou ON ou.id=t.org_unit_id
    LEFT JOIN groups_tbl g ON g.id=t.group_id
    LEFT JOIN logos l ON l.id=t.logo_id
    LEFT JOIN users u ON u.username=t.username
    ORDER BY t.created_at DESC");
$teams = $stmt->fetchAll();

page_head('مدیریت تیم‌ها', 'admin/teams.php');
?>
<h2 class="section-title"><?= icon('team',26) ?> مدیریت تیم‌ها</h2>
<?php if (empty($teams)): ?>
    <div class="card neo muted">هنوز تیمی ثبت نشده است.</div>
<?php else: ?>
<div class="card neo"><div class="table-wrap"><table class="tbl">
    <thead><tr>
        <th>لوگو</th><th style="text-align:right">نام تیم</th><th>واحد سازمانی</th><th>سرمربی</th><th>سرپرست</th>
        <th>گروه</th><th>بازیکنان</th><th>نام‌کاربری / رمز</th><th>وضعیت</th><th>اقدامات</th>
    </tr></thead>
    <tbody>
    <?php foreach ($teams as $t): $complete = (int)$t['player_count'] >= 10 && $t['coach_name'] && $t['manager_name']; ?>
        <tr>
            <td><img class="team-logo" src="<?= team_logo_url($t) ?>" alt=""></td>
            <td style="text-align:right"><b><?= e($t['name']) ?></b></td>
            <td><?= e($t['org_name'] ?? '—') ?></td>
            <td><?= e($t['coach_name'] ?? '—') ?></td>
            <td><?= e($t['manager_name'] ?? '—') ?></td>
            <td><?= $t['group_name'] ? 'گروه ' . e($t['group_name']) : '—' ?></td>
            <td><?= fa_num($t['player_count']) ?> قطعی<span class="muted"> / <?= fa_num($t['pending_count']) ?> در انتظار</span>
                <?= $complete ? '<br><span class="badge green">تیم کامل</span>' : '' ?></td>
            <td dir="ltr" style="font-size:.82rem"><?= e($t['username'] ?? '') ?><br><span style="color:var(--danger)"><?= e($t['plain_pass'] ?? '(ناموجود)') ?></span></td>
            <td><?= $t['approved'] ? '<span class="badge green">تأیید شده</span>' : '<span class="badge orange">در انتظار</span>' ?></td>
            <td>
                <a class="btn btn-sm" href="<?= a('admin/print_team.php?id=' . $t['id']) ?>"><?= icon('print',14) ?> کارت</a>
                <?php if (!$t['approved']): ?>
                <form method="post" class="inline-form"><?= csrf_input() ?><input type="hidden" name="team_id" value="<?= $t['id'] ?>"><input type="hidden" name="action" value="approve">
                    <button class="btn btn-sm btn-primary" type="submit">تأیید تیم</button></form>
                <?php endif; ?>
            </td>
        </tr>
        <?php
        $sq = $pdo->prepare("SELECT p.*, tr.jersey_number AS tr_jersey, tr.status AS tr_status, tr.id AS tr_id FROM transfers tr JOIN players p ON p.id=tr.player_id WHERE tr.team_id=? AND tr.status IN ('pending','accepted') ORDER BY tr.status DESC, tr.jersey_number ASC");
        $sq->execute([$t['id']]); $squad = $sq->fetchAll();
        if (!empty($squad)): ?>
        <tr><td colspan="10" style="background:rgba(255,255,255,.4)">
            <div style="text-align:right;font-weight:700;margin-bottom:6px">ترکیب تیم:</div>
            <div class="inline" style="justify-content:flex-start">
                <?php foreach ($squad as $p): ?>
                    <span>#<?= fa_num($p['tr_jersey']) ?> <?= e($p['first_name'] . ' ' . $p['last_name']) ?>
                        <?php if ($p['tr_status'] === 'pending'): ?><span class="badge orange">انتظار تأیید بازیکن</span><?php endif; ?>
                        <form method="post" class="inline-form"><?= csrf_input() ?><input type="hidden" name="team_id" value="<?= $t['id'] ?>">
                        <input type="hidden" name="player_id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="cancel_player">
                        <button class="btn btn-sm btn-ghost" type="submit" data-confirm="عضویت این بازیکن در تیم لغو و بازیکن آزاد شود؟">آزادسازی</button></form>
                    </span>
                <?php endforeach; ?>
            </div>
        </td></tr>
        <?php endif; ?>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php endif; ?>
<p class="muted">آزادسازی بازیکن از این صفحه، انتخاب او را لغو می‌کند تا به‌صورت «بازیکن آزاد» دربیاید.</p>
<?php page_foot(); ?>
