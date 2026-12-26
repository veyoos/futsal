<?php
require '../includes/init.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $tid = (int)($_POST['transfer_id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM transfers WHERE id=?"); $st->execute([$tid]); $tr = $st->fetch();
    if ($tr) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE transfers SET status='cancelled' WHERE id=?")->execute([$tid]);
            $pdo->prepare("UPDATE players SET team_id=NULL, jersey_number=NULL WHERE id=? AND team_id=?")
                ->execute([$tr['player_id'], $tr['team_id']]);
            $pdo->commit();
            flash_set('انتخاب لغو شد؛ بازیکن به‌صورت آزاد درآمد.', 'success');
        } catch (Exception $e) { $pdo->rollBack(); flash_set('خطا در لغو انتخاب.', 'error'); }
    }
    redirect('admin/transfers.php');
}

$stmt = $pdo->query("SELECT tr.*, t.name AS team_name, p.first_name, p.last_name, p.personnel_number, p.status AS pstatus
    FROM transfers tr JOIN teams t ON t.id=tr.team_id JOIN players p ON p.id=tr.player_id
    WHERE tr.status IN ('pending','accepted') ORDER BY tr.status ASC, t.name ASC, tr.jersey_number ASC");
$rows = $stmt->fetchAll();

page_head('نقل‌وانتقالات', 'admin/transfers.php');
?>
<h2 class="section-title"><?= icon('refresh',26) ?> نقل‌وانتقالات فعال</h2>
<p class="muted">لغو هر انتخاب توسط مدیر، بازیکن را آزاد می‌کند تا تیم دیگری او را انتخاب کند.</p>
<?php if (empty($rows)): ?>
    <div class="card neo muted">نقل‌وانتقال فعالی وجود ندارد.</div>
<?php else: ?>
<div class="card neo"><div class="table-wrap"><table class="tbl">
    <thead><tr><th style="text-align:right">بازیکن</th><th>شماره پرسنلی</th><th>تیم</th><th>پیراهن</th><th>وضعیت</th><th>اقدام</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td style="text-align:right"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
            <td><?= e($r['personnel_number'] ?? '—') ?></td>
            <td><?= e($r['team_name']) ?></td>
            <td><?= $r['jersey_number'] ? fa_num($r['jersey_number']) : '—' ?></td>
            <td><?= $r['status'] === 'accepted' ? '<span class="badge green">قطعی</span>' : '<span class="badge orange">در انتظار تأیید بازیکن</span>' ?></td>
            <td>
                <form method="post" class="inline-form" onsubmit="return confirm('این انتخاب لغو و بازیکن آزاد شود؟')">
                    <?= csrf_input() ?><input type="hidden" name="transfer_id" value="<?= $r['id'] ?>">
                    <button class="btn btn-sm btn-danger" type="submit">لغو انتخاب / آزادی بازیکن</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php endif; ?>
<?php page_foot(); ?>
