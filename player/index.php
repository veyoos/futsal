<?php
require '../includes/init.php';
require_role('player');
$me = current_user();
$player = $me['player'] ?? null;
if (!$player) { flash_set('اطلاعات بازیکن یافت نشد.', 'error'); redirect('index.php'); }
$playerId = (int)$player['id'];

// --- پاسخ به دعوت تیم ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash_set('درخواست نامعتبر است.', 'error'); }
    else {
        $action = $_POST['action'] ?? '';
        $tid = (int)($_POST['transfer_id'] ?? 0);
        $st = $pdo->prepare("SELECT * FROM transfers WHERE id = ? AND player_id = ? AND status = 'pending'");
        $st->execute([$tid, $playerId]); $tr = $st->fetch();
        if (!$tr) {
            flash_set('این دعوت معتبر نیست یا قبلاً پاسخ داده شده است.', 'error');
        } elseif ($action === 'accept') {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE transfers SET status='accepted' WHERE id=?")->execute([$tid]);
                $pdo->prepare("UPDATE players SET team_id=?, jersey_number=? WHERE id=?")
                    ->execute([$tr['team_id'], $tr['jersey_number'], $playerId]);
                // سایر دعوت‌های در انتظارِ تیم‌های دیگر لغو می‌شوند (بازیکن تیم خود را انتخاب کرد)
                $pdo->prepare("UPDATE transfers SET status='cancelled' WHERE player_id=? AND id<>? AND status='pending'")
                    ->execute([$playerId, $tid]);
                $pdo->commit();
                flash_set('موافقت شما ثبت شد؛ از حالا بازیکن قطعی این تیم هستید، سایر دعوت‌های در انتظار لغو شدند و تغییر تیم فقط توسط مدیر امکان‌پذیر است.', 'success');
            } catch (Exception $e) { $pdo->rollBack(); flash_set('خطا در ثبت موافقت.', 'error'); }
        } elseif ($action === 'reject') {
            $pdo->prepare("UPDATE transfers SET status='rejected' WHERE id=?")->execute([$tid]);
            flash_set('دعوت تیم رد شد و شما بازیکن آزاد می‌مانید.', 'success');
        }
    }
    redirect('player/index.php');
}

// آمار بازیکن از رویدادهای مسابقات
$statStmt = $pdo->prepare("SELECT SUM(event_type='goal') goals, SUM(event_type='yellow') yellows, SUM(event_type='red') reds
    FROM match_events WHERE player_id = ?");
$statStmt->execute([$playerId]); $stats = $statStmt->fetch() ?: ['goals'=>0,'yellows'=>0,'reds'=>0];

$invStmt = $pdo->prepare("SELECT tr.*, t.name AS team_name FROM transfers tr JOIN teams t ON t.id = tr.team_id
    WHERE tr.player_id = ? AND tr.status = 'pending' ORDER BY tr.created_at DESC");
$invStmt->execute([$playerId]); $invitations = $invStmt->fetchAll();

$orgName = ''; if (!empty($player['org_unit_id'])) { $o = find_row('org_units', $player['org_unit_id']); $orgName = $o['name'] ?? ''; }
$teamName = !empty($player['team_id']) ? team_name($player['team_id']) : 'بدون تیم';
$statusLabel = ['pending' => 'در انتظار تأیید مدیر', 'approved' => 'تأیید شده توسط مدیر', 'rejected' => 'رد شده توسط مدیر'][$player['status']] ?? $player['status'];
$statusBadge = $player['status'] === 'approved' ? 'green' : ($player['status'] === 'rejected' ? 'red' : 'orange');

page_head('پنل بازیکن', 'player/index.php');
?>
<h2 class="section-title"><?= icon('player',26) ?> پنل بازیکن — <?= e($player['first_name'] . ' ' . $player['last_name']) ?></h2>

<?php if ($player['status'] === 'rejected'): ?>
    <div class="flash" style="--c:var(--danger)">
        ثبت‌نام شما توسط مدیر رد شده است.
        <?php if (!empty($player['rejection_reason'] ?? '')): ?><br><b>دلیل رد:</b> <?= e($player['rejection_reason']) ?><?php endif; ?>
        <br>می‌توانید اطلاعات خود را ویرایش کنید و پس از ذخیره، پرونده برای تأیید مجدد به مدیر ارسال می‌شود.
        <div style="margin-top:8px"><a class="btn btn-sm btn-primary" href="<?= a('player/edit.php') ?>"><?= icon('edit',15) ?> ویرایش اطلاعات و ارسال مجدد</a></div>
    </div>
<?php endif; ?>

<?php if (!empty($invitations)): ?>
    <?php foreach ($invitations as $inv): ?>
    <div class="card glass" style="border:2px solid var(--gold)">
        <h3 style="margin-top:0"><?= icon('bell',20) ?> دعوت از تیم «<?= e($inv['team_name']) ?>»</h3>
        <p>این تیم شما را برای عضویت (با شماره پیراهن <?= fa_num($inv['jersey_number']) ?>) انتخاب کرده است. با قبول دعوت، عضو قطعی تیم می‌شوید و امکان تغییر فقط توسط مدیر وجود دارد.</p>
        <div class="inline">
            <form method="post" class="inline-form"><?= csrf_input() ?><input type="hidden" name="action" value="accept"><input type="hidden" name="transfer_id" value="<?= $inv['id'] ?>">
                <button class="btn btn-primary" type="submit" data-confirm="موافقت قطعی با بازی در این تیم ثبت شود؟">موافقت و عضویت در تیم</button></form>
            <form method="post" class="inline-form"><?= csrf_input() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="transfer_id" value="<?= $inv['id'] ?>">
                <button class="btn btn-ghost" type="submit" data-confirm="این دعوت رد شود؟">رد دعوت</button></form>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="row">
    <div class="col" style="flex:0 0 260px">
        <?= render_player_card_fc($player) ?>
        <div class="center" style="margin-top:10px">
            <span class="badge <?= $statusBadge ?>"><?= e($statusLabel) ?></span>
        </div>
    </div>
    <div class="col">
        <div class="card neo">
            <h3>اطلاعات کامل من</h3>
            <dl class="kv">
                <dt>نام و نام خانوادگی</dt><dd><?= e($player['first_name'] . ' ' . $player['last_name']) ?></dd>
                <dt>شماره پرسنلی</dt><dd><?= e($player['personnel_number'] ?? '—') ?></dd>
                <dt>واحد سازمانی</dt><dd><?= e($orgName ?: '—') ?></dd>
                <dt>پست تخصصی</dt><dd><?= e($player['position'] === 'goalkeeper' ? 'دروازه‌بان (گلر)' : 'بازیکن') ?></dd>
                <dt>تیم</dt><dd><?= e($teamName) ?></dd>
                <dt>شماره پیراهن</dt><dd><?= $player['jersey_number'] ? fa_num($player['jersey_number']) : '—' ?></dd>
                <dt>وضعیت تأیید مدیر</dt><dd><span class="badge <?= $statusBadge ?>"><?= e($statusLabel) ?></span></dd>
            </dl>
            <?php if ($player['status'] !== 'approved'): ?>
                <p class="muted" style="margin-top:10px">تا زمان تأیید مدیر، در فهرست بازیکنان مجاز برای انتخاب تیم‌ها نمایش داده نمی‌شوید.</p>
            <?php endif; ?>
        </div>

        <div class="grid grid-3">
            <div class="stat-box neo"><div class="num"><?= fa_num((int)($stats['goals'] ?? 0)) ?></div><div class="lbl">گل زده</div></div>
            <div class="stat-box neo"><div class="num"><?= fa_num((int)($stats['yellows'] ?? 0)) ?></div><div class="lbl">کارت زرد<?= (int)($stats['yellows'] ?? 0) >= 2 ? ' (محرومیت)' : '' ?></div></div>
            <div class="stat-box neo"><div class="num"><?= fa_num((int)($stats['reds'] ?? 0)) ?></div><div class="lbl">کارت قرمز</div></div>
        </div>
        <p class="muted" style="font-size:.85rem">قوانین محرومیت: کارت قرمز = یک بازی؛ دو کارت زرد در دو بازی مختلف = یک بازی؛ سه کارت زرد در کل مسابقات = یک بازی. محرومیت‌ها به مرحله بعد منتقل می‌شوند.</p>
    </div>
</div>

<h3 class="section-title"><?= icon('card',22) ?> کارت بازیکنی من</h3>
<div class="print-actions no-print">
    <button class="btn btn-primary" onclick="window.print()"><?= icon('print',18) ?> چاپ کارت</button>
</div>
<div class="print-area">
    <div class="print-card" style="width:100%;max-width:420px">
        <div class="pc-head">
            <img src="<?= e(a(!empty($player['photo_jersey']) ? $player['photo_jersey'] : (!empty($player['photo']) ? $player['photo'] : 'Logo.png'))) ?>" alt="">
            <div>
                <div style="font-weight:800;font-size:1.1rem"><?= e($player['first_name'] . ' ' . $player['last_name']) ?></div>
                <div class="muted"><?= e(SITE_NAME) ?> — سال <?= e(get_setting('year')) ?></div>
                <div class="muted">وضعیت: <?= e($statusLabel) ?></div>
            </div>
        </div>
        <dl class="kv">
            <dt>واحد سازمانی</dt><dd><?= e($orgName ?: '—') ?></dd>
            <dt>تیم</dt><dd><?= e($teamName) ?></dd>
            <dt>پست تخصصی</dt><dd><?= e($player['position'] === 'goalkeeper' ? 'دروازه‌بان' : 'بازیکن') ?></dd>
            <dt>شماره پیراهن</dt><dd><?= $player['jersey_number'] ? fa_num($player['jersey_number']) : '—' ?></dd>
            <dt>شماره پرسنلی</dt><dd><?= e($player['personnel_number'] ?? '—') ?></dd>
            <dt>گل / زرد / قرمز</dt><dd><?= fa_num((int)($stats['goals'] ?? 0)) ?> / <?= fa_num((int)($stats['yellows'] ?? 0)) ?> / <?= fa_num((int)($stats['reds'] ?? 0)) ?></dd>
            <dt>وضعیت تأیید مدیر</dt><dd><?= e($statusLabel) ?></dd>
        </dl>
    </div>
</div>
<?php page_foot(); ?>
