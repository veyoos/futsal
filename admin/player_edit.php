<?php
require '../includes/init.php';
require_role('admin');

$id = (int)($_GET['id'] ?? $_POST['player_id'] ?? 0);
$player = $id ? find_row('players', $id) : null;
if (!$player) { flash_set('بازیکن یافت نشد.', 'error'); redirect('admin/players.php'); }

$orgUnits = $pdo->query("SELECT * FROM org_units ORDER BY name")->fetchAll();
$teams = $pdo->query("SELECT * FROM teams ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash_set('درخواست نامعتبر است.', 'error');
    } else {
        $first = trim($_POST['first_name'] ?? '');
        $last = trim($_POST['last_name'] ?? '');
        $personnel = trim($_POST['personnel_number'] ?? '');
        $orgUnit = (int)($_POST['org_unit_id'] ?? 0) ?: null;
        $position = in_array($_POST['position'] ?? '', ['player', 'goalkeeper'], true) ? $_POST['position'] : 'player';
        $jerseyRaw = trim($_POST['jersey_number'] ?? '');
        $jersey = $jerseyRaw === '' ? null : max(1, min(99, (int)$jerseyRaw));
        $teamId = (int)($_POST['team_id'] ?? 0) ?: null;
        $status = in_array($_POST['status'] ?? '', ['pending', 'approved', 'rejected'], true) ? $_POST['status'] : $player['status'];
        $reason = trim($_POST['rejection_reason'] ?? '');

        $dup = $pdo->prepare("SELECT id FROM players WHERE personnel_number = ? AND id <> ?");
        $dup->execute([$personnel, $id]);
        $isDup = (bool)$dup->fetch();

        if ($first === '' || $last === '' || $personnel === '') {
            flash_set('نام، نام خانوادگی و شماره پرسنلی الزامی است.', 'error');
        } elseif ($isDup) {
            flash_set('با این شماره پرسنلی قبلاً ثبت‌نام دیگری انجام شده است.', 'error');
        } elseif ($status === 'rejected' && $reason === '' && empty($player['rejection_reason'])) {
            flash_set('برای وضعیت «رد شده» نوشتن دلیل رد الزامی است.', 'error');
        } else {
            // عکس جدید اختیاری
            $photoPath = $player['photo'];
            $photoJersey = $player['photo_jersey'];
            $newPhoto = null;
            if (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $newPhoto = handle_upload($_FILES['photo'], UPLOAD_PLAYERS, 'player');
            }
            if ($newPhoto) {
                $photoPath = $newPhoto;
                $jerseyPath = UPLOAD_PLAYERS . 'jersey_' . basename($newPhoto);
                $processed = process_jersey_photo($newPhoto, $jerseyPath);
                $photoJersey = ($processed && file_exists($jerseyPath)) ? $jerseyPath : $newPhoto;
            }
            $insurancePath = $player['insurance_photo'];
            if (!empty($_FILES['insurance']) && $_FILES['insurance']['error'] === UPLOAD_ERR_OK) {
                $uploaded = handle_upload($_FILES['insurance'], UPLOAD_INSURANCE, 'insurance');
                if ($uploaded) $insurancePath = $uploaded;
            }

            if ($status === 'approved') $reasonToSave = null;
            elseif ($status === 'rejected') $reasonToSave = $reason !== '' ? $reason : $player['rejection_reason'];
            else $reasonToSave = $player['rejection_reason'] ?? null;

            if (!$teamId) $jersey = null;

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE players SET first_name=?, last_name=?, personnel_number=?, org_unit_id=?,
                    position=?, jersey_number=?, team_id=?, status=?, rejection_reason=?,
                    photo=?, photo_jersey=?, insurance_photo=? WHERE id=?");
                $stmt->execute([$first, $last, $personnel, $orgUnit, $position, $jersey, $teamId,
                    $status, $reasonToSave, $photoPath, $photoJersey, $insurancePath, $id]);

                // هم‌گام‌سازی نقل‌وانتقالات با تیم انتخاب‌شده توسط مدیر
                if ($teamId) {
                    $pdo->prepare("UPDATE transfers SET status='cancelled' WHERE player_id=? AND team_id<>? AND status IN ('pending','accepted')")
                        ->execute([$id, $teamId]);
                    $ex = $pdo->prepare("SELECT id FROM transfers WHERE player_id=? AND team_id=? AND status IN ('pending','accepted') ORDER BY id DESC LIMIT 1");
                    $ex->execute([$id, $teamId]);
                    $exId = $ex->fetchColumn();
                    if ($exId) {
                        $pdo->prepare("UPDATE transfers SET status='accepted', jersey_number=? WHERE id=?")->execute([$jersey, $exId]);
                    } else {
                        $pdo->prepare("INSERT INTO transfers (team_id, player_id, jersey_number, status) VALUES (?,?,?,'accepted')")
                            ->execute([$teamId, $id, $jersey]);
                    }
                } else {
                    $pdo->prepare("UPDATE transfers SET status='cancelled' WHERE player_id=? AND status IN ('pending','accepted')")
                        ->execute([$id]);
                }
                $pdo->commit();
                flash_set('اطلاعات بازیکن توسط مدیر به‌روزرسانی شد.', 'success');
                redirect('admin/players.php');
            } catch (Exception $e) {
                $pdo->rollBack();
                flash_set('خطا در ذخیره اطلاعات: ' . $e->getMessage(), 'error');
            }
        }
    }
}

$page_head = 'ویرایش بازیکن (مدیر)';
page_head($page_head, 'admin/players.php');
?>
<div class="auth-wrap" style="max-width:600px">
    <div class="card glass">
        <h2 style="margin-top:0"><?= icon('edit',24) ?> ویرایش بازیکن — <?= e($player['first_name'] . ' ' . $player['last_name']) ?></h2>
        <p class="muted">مدیر در همه وضعیت‌ها (حتی پس از تأیید نهایی) می‌تواند اطلاعات بازیکن را ویرایش کند. پس از تأیید نهایی، خود بازیکن اجازه ویرایش ندارد.</p>
        <?php if ($player['status'] === 'rejected' && !empty($player['rejection_reason'])): ?>
            <div class="flash" style="--c:var(--danger)">دلیل رد فعلی: <?= e($player['rejection_reason']) ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <?= csrf_input() ?>
            <input type="hidden" name="player_id" value="<?= $id ?>">
            <div class="grid grid-2">
                <div class="field"><label>نام</label><input class="input" name="first_name" required value="<?= e($player['first_name'] ?? '') ?>"></div>
                <div class="field"><label>نام خانوادگی</label><input class="input" name="last_name" required value="<?= e($player['last_name'] ?? '') ?>"></div>
            </div>
            <div class="grid grid-2">
                <div class="field"><label>شماره پرسنلی</label><input class="input" name="personnel_number" required value="<?= e($player['personnel_number'] ?? '') ?>"></div>
                <div class="field">
                    <label>واحد سازمانی</label>
                    <select class="select" name="org_unit_id">
                        <option value="">— بدون واحد —</option>
                        <?php foreach ($orgUnits as $o): ?>
                            <option value="<?= $o['id'] ?>" <?= ((int)$player['org_unit_id'] === (int)$o['id']) ? 'selected' : '' ?>><?= e($o['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-2">
                <div class="field">
                    <label>پست تخصصی</label>
                    <select class="select" name="position">
                        <option value="player" <?= $player['position'] !== 'goalkeeper' ? 'selected' : '' ?>>بازیکن</option>
                        <option value="goalkeeper" <?= $player['position'] === 'goalkeeper' ? 'selected' : '' ?>>دروازه‌بان (گلر)</option>
                    </select>
                </div>
                <div class="field"><label>شماره پیراهن</label><input class="input" type="number" name="jersey_number" min="1" max="99" value="<?= e($player['jersey_number'] ?? '') ?>"></div>
            </div>
            <div class="grid grid-2">
                <div class="field">
                    <label>تیم</label>
                    <select class="select" name="team_id">
                        <option value="">بدون تیم (بازیکن آزاد)</option>
                        <?php foreach ($teams as $t): ?>
                            <option value="<?= $t['id'] ?>" <?= ((int)$player['team_id'] === (int)$t['id']) ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>وضعیت تأیید</label>
                    <select class="select" name="status">
                        <option value="pending" <?= $player['status'] === 'pending' ? 'selected' : '' ?>>در انتظار تأیید</option>
                        <option value="approved" <?= $player['status'] === 'approved' ? 'selected' : '' ?>>تأیید نهایی</option>
                        <option value="rejected" <?= $player['status'] === 'rejected' ? 'selected' : '' ?>>رد شده</option>
                    </select>
                </div>
            </div>
            <div class="field">
                <label>دلیل رد (فقط وقتی وضعیت «رد شده» است؛ برای بازیکن نمایش داده می‌شود)</label>
                <textarea class="textarea" name="rejection_reason" placeholder="علت رد ثبت‌نام را بنویسید..."><?= e($player['rejection_reason'] ?? '') ?></textarea>
            </div>

            <?php if (!empty($player['photo_jersey'] ?? $player['photo'] ?? '')): ?>
                <div class="field">
                    <label>عکس فعلی</label>
                    <img class="preview-img" src="<?= e(a(!empty($player['photo_jersey']) ? $player['photo_jersey'] : $player['photo'])) ?>" alt="">
                </div>
            <?php endif; ?>
            <div class="field">
                <label>عکس جدید (اختیاری) — پس از آپلود با هوش مصنوعی به لباس تیم ملی تبدیل می‌شود</label>
                <label class="upload-zone">
                    <?= icon('upload', 26) ?><br>برای انتخاب عکس کلیک کنید
                    <input type="file" name="photo" accept="image/*" data-preview-for="photoPreview" style="display:none">
                </label>
                <img id="photoPreview" class="preview-img" style="display:none" alt="">
            </div>
            <div class="field">
                <label>عکس بیمه ورزشی جدید (اختیاری)</label>
                <label class="upload-zone">
                    <?= icon('upload', 26) ?><br>برای انتخاب عکس بیمه کلیک کنید
                    <input type="file" name="insurance" accept="image/*" data-preview-for="insPreview" style="display:none">
                </label>
                <img id="insPreview" class="preview-img" style="display:none" alt="">
                <?php if (!empty($player['insurance_photo'])): ?>
                    <div class="center"><a target="_blank" href="<?= e(a($player['insurance_photo'])) ?>">مشاهده بیمه فعلی</a></div>
                <?php endif; ?>
            </div>

            <button class="btn btn-primary btn-block" type="submit"><?= icon('check',18) ?> ذخیره تغییرات توسط مدیر</button>
        </form>
        <p class="center muted" style="margin-top:12px"><a href="<?= a('admin/players.php') ?>">← بازگشت به مدیریت بازیکنان</a></p>
    </div>
</div>
<?php page_foot(); ?>
