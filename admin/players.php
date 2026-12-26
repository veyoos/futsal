<?php
require '../includes/init.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (csrf_valid()) {
        $pid = (int)($_POST['player_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        if ($action === 'approve') {
            $pdo->prepare("UPDATE players SET status='approved' WHERE id=?")->execute([$pid]);
            flash_set('بازیکن تأیید شد و در فهرست مجاز انتخاب تیم‌ها قرار گرفت.', 'success');
        } elseif ($action === 'reject') {
            $pdo->prepare("UPDATE players SET status='rejected' WHERE id=?")->execute([$pid]);
            flash_set('ثبت‌نام بازیکن رد شد.', 'success');
        }
    }
    redirect('admin/players.php');
}

$q = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare("SELECT p.*, ou.name AS org_name, t.name AS team_name, u.plain_pass
    FROM players p
    LEFT JOIN org_units ou ON ou.id = p.org_unit_id
    LEFT JOIN teams t ON t.id = p.team_id
    LEFT JOIN users u ON u.username = p.username
    WHERE (? = '' OR CONCAT(p.first_name,' ',p.last_name) LIKE ? OR p.personnel_number LIKE ? OR p.username LIKE ?)
    ORDER BY p.created_at DESC");
$stmt->execute([$q, "%$q%", "%$q%", "%$q%"]);
$players = $stmt->fetchAll();

$pageTitle = 'مدیریت بازیکنان';
page_head($pageTitle, 'admin/players.php');
?>
<h2 class="section-title"><?= icon('player',26) ?> مدیریت بازیکنان</h2>
<form method="get" class="toolbar">
    <input class="input" style="max-width:320px" name="q" value="<?= e($q) ?>" placeholder="جستجو: نام، شماره پرسنلی یا نام‌کاربری">
    <button class="btn btn-sm" type="submit"><?= icon('search',16) ?> جستجو</button>
</form>

<div class="card neo"><div class="table-wrap"><table class="tbl">
    <thead><tr>
        <th>عکس</th><th style="text-align:right">نام</th><th>واحد سازمانی</th><th>پست</th><th>شماره پرسنلی</th>
        <th>تیم</th><th>پیراهن</th><th>نام‌کاربری / رمز</th><th>وضعیت تأیید</th><th>اقدامات</th>
    </tr></thead>
    <tbody>
    <?php if (empty($players)): ?><tr><td colspan="10" class="muted">بازیکنی یافت نشد.</td></tr><?php endif; ?>
    <?php foreach ($players as $p): ?>
        <tr>
            <td><img class="team-logo" src="<?= e(a(!empty($p['photo_jersey']) ? $p['photo_jersey'] : (!empty($p['photo']) ? $p['photo'] : 'Logo.png'))) ?>" alt=""></td>
            <td style="text-align:right"><?= e($p['first_name'] . ' ' . $p['last_name']) ?></td>
            <td><?= e($p['org_name'] ?? '—') ?></td>
            <td><?= e($p['position'] === 'goalkeeper' ? 'گلر' : 'بازیکن') ?></td>
            <td><?= e($p['personnel_number'] ?? '—') ?></td>
            <td><?= $p['team_name'] ? e($p['team_name']) : 'بدون تیم' ?></td>
            <td><?= $p['jersey_number'] ? fa_num($p['jersey_number']) : '—' ?></td>
            <td dir="ltr" style="font-size:.82rem"><?= e($p['username'] ?? '') ?><br><span style="color:var(--danger)"><?= e($p['plain_pass'] ?? '(ناموجود)') ?></span></td>
            <td>
                <?php if ($p['status'] === 'approved'): ?><span class="badge green">تأیید شده</span>
                <?php elseif ($p['status'] === 'rejected'): ?><span class="badge red">رد شده</span>
                <?php else: ?><span class="badge orange">در انتظار</span><?php endif; ?>
                <?php if ($p['status'] === 'rejected' && !empty($p['rejection_reason'])): ?>
                    <div style="font-size:.78rem;color:var(--danger);margin-top:4px">دلیل رد: <?= e($p['rejection_reason']) ?></div>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($p['status'] === 'pending'): ?>
                <form method="post" class="inline-form"><?= csrf_input() ?><input type="hidden" name="player_id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="approve">
                    <button class="btn btn-sm btn-primary" type="submit">تأیید</button></form>
                <form method="post" class="inline-form"><?= csrf_input() ?><input type="hidden" name="player_id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="reject">
                    <input class="input" name="reason" required placeholder="دلیل رد (برای بازیکن نمایش داده می‌شود)" style="width:190px" title="دلیل رد">
                    <button class="btn btn-sm btn-ghost" type="submit" data-confirm="ثبت‌نام این بازیکن با این دلیل رد شود؟">رد</button></form>
                <?php elseif ($p['status'] === 'rejected'): ?>
                <form method="post" class="inline-form"><?= csrf_input() ?><input type="hidden" name="player_id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="approve">
                    <button class="btn btn-sm btn-primary" type="submit">تأیید مجدد</button></form>
                <?php endif; ?>
                <a class="btn btn-sm" href="<?= a('admin/player_edit.php?id=' . $p['id']) ?>"><?= icon('edit',14) ?> ویرایش</a>
                <a class="btn btn-sm" href="<?= a('admin/print_player.php?id=' . $p['id']) ?>"><?= icon('print',14) ?> کارت</a>
                <?php if ($p['insurance_photo']): ?><a class="btn btn-sm" target="_blank" href="<?= e(a($p['insurance_photo'])) ?>">بیمه</a><?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<p class="muted">رمز عبور هر کاربر برای مشاهده توسط مدیر در دیتابیس ذخیره می‌شود تا در صورت فراموشی، به کاربر اعلام شود.</p>
<?php page_foot(); ?>
