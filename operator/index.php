<?php
require '../includes/init.php';
require_role(['operator', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete' && csrf_valid()) {
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM match_events WHERE match_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM matches WHERE id = ?")->execute([$id]);
    flash_set('مسابقه حذف شد.', 'success');
    redirect('operator/index.php');
}

// تلاش برای ساخت خودکار نمودار حذفی اگر مرحله گروهی تمام شده باشد
if (group_stage_complete() && $pdo->query("SELECT COUNT(*) FROM matches WHERE stage='group'")->fetchColumn() > 0) {
    if (generate_knockout()) flash_set('مرحله گروهی تمام شده و نمودار حذفی به‌صورت خودکار ساخته شد.', 'success');
}

$matches = $pdo->query("SELECT * FROM matches ORDER BY match_date ASC, match_time ASC, id ASC")->fetchAll();
$scheduled = $pdo->query("SELECT COUNT(*) FROM matches WHERE status='scheduled'")->fetchColumn();
$played = $pdo->query("SELECT COUNT(*) FROM matches WHERE status='played'")->fetchColumn();

page_head('پنل اپراتور', 'operator/index.php');
?>
<h2 class="section-title"><?= icon('whistle',26) ?> پنل اپراتور مسابقات</h2>
<div class="grid grid-3" style="margin-bottom:16px">
    <div class="stat-box neo"><div class="num"><?= fa_num($scheduled) ?></div><div class="lbl">مسابقه برنامه‌ریزی‌شده</div></div>
    <div class="stat-box neo"><div class="num"><?= fa_num($played) ?></div><div class="lbl">مسابقه انجام‌شده</div></div>
    <div class="stat-box neo"><div class="num"><?= fa_num(count($matches)) ?></div><div class="lbl">کل مسابقات</div></div>
</div>

<div class="toolbar">
    <a class="btn btn-primary" href="<?= a('operator/match_new.php') ?>"><?= icon('add',18) ?> ثبت مسابقه جدید</a>
    <span class="spacer"></span>
    <a class="btn btn-sm" href="<?= a('public/schedule.php') ?>">مشاهده برنامه عمومی</a>
</div>

<?php if (empty($matches)): ?>
    <div class="card neo muted">هنوز مسابقه‌ای ثبت نشده است. با دکمه «ثبت مسابقه جدید» شروع کنید.</div>
<?php else: foreach ($matches as $m): render_match_card($m); ?>
    <div class="inline" style="margin:-4px 0 16px">
        <a class="btn btn-sm" href="<?= a('operator/match_edit.php?id=' . $m['id']) ?>"><?= icon('edit',15) ?> ویرایش برنامه</a>
        <a class="btn btn-sm btn-primary" href="<?= a('operator/result.php?id=' . $m['id']) ?>"><?= icon('ball',15) ?> <?= $m['status'] === 'played' ? 'ویرایش نتیجه' : 'ثبت نتیجه' ?></a>
        <form method="post" class="inline-form" onsubmit="return confirm('این مسابقه حذف شود؟')">
            <?= csrf_input() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $m['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit"><?= icon('close',15) ?> حذف مسابقه</button>
        </form>
    </div>
<?php endforeach; endif; ?>
<?php page_foot(); ?>
