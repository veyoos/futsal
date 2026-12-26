<?php
require '../includes/init.php';
require_role('player');
$me = current_user();
$playerId = (int)($me['entity_id'] ?? 0);
$player = $playerId ? find_row('players', $playerId) : null;
if (!$player) { flash_set('اطلاعات بازیکن یافت نشد.', 'error'); redirect('player/index.php'); }

// پس از تأیید نهایی مدیر، بازیکن حق ویرایش ندارد — فقط مدیر ویرایش می‌کند
if ($player['status'] === 'approved') {
    flash_set('اطلاعات شما توسط مدیر تأیید نهایی شده و قابل ویرایش نیست. برای تغییر، با مدیر تماس بگیرید.', 'error');
    redirect('player/index.php');
}

$orgUnits = $pdo->query("SELECT * FROM org_units ORDER BY name")->fetchAll();
$prevStatus = $player['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash_set('درخواست نامعتبر است.', 'error');
    } else {
        $first = trim($_POST['first_name'] ?? '');
        $last = trim($_POST['last_name'] ?? '');
        $personnel = trim($_POST['personnel_number'] ?? '');
        $orgUnit = (int)($_POST['org_unit_id'] ?? 0);
        $position = in_array($_POST['position'] ?? '', ['player', 'goalkeeper'], true) ? $_POST['position'] : 'player';

        $dup = $pdo->prepare("SELECT id FROM players WHERE personnel_number = ? AND id <> ?");
        $dup->execute([$personnel, $playerId]);
        $isDup = (bool)$dup->fetch();

        if ($first === '' || $last === '' || $personnel === '' || !$orgUnit) {
            flash_set('لطفاً تمام فیلدهای اصلی (نام، نام خانوادگی، شماره پرسنلی و واحد سازمانی) را پر کنید.', 'error');
        } elseif ($isDup) {
            flash_set('با این شماره پرسنلی قبلاً ثبت‌نام دیگری انجام شده است.', 'error');
        } else {
            // عکس جدید (سلفی دوربین یا فایل) — اختیاری؛ در صورت نبود، عکس فعلی می‌ماند
            $photoPath = $player['photo'];
            $photoJersey = $player['photo_jersey'];
            $newPhoto = null;
            if (!empty($_POST['photo_data'])) {
                $newPhoto = data_url_to_file($_POST['photo_data'], UPLOAD_PLAYERS, 'selfie');
            } elseif (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $newPhoto = handle_upload($_FILES['photo'], UPLOAD_PLAYERS, 'player');
            }
            if ($newPhoto) {
                $photoPath = $newPhoto;
                $jerseyPath = UPLOAD_PLAYERS . 'jersey_' . basename($newPhoto);
                $processed = process_jersey_photo($newPhoto, $jerseyPath);
                $photoJersey = ($processed && file_exists($jerseyPath)) ? $jerseyPath : $newPhoto;
            }

            // عکس بیمه جدید — اختیاری
            $insurancePath = $player['insurance_photo'];
            if (!empty($_FILES['insurance']) && $_FILES['insurance']['error'] === UPLOAD_ERR_OK) {
                $uploaded = handle_upload($_FILES['insurance'], UPLOAD_INSURANCE, 'insurance');
                if ($uploaded) $insurancePath = $uploaded;
            }

            if ($prevStatus === 'rejected') {
                // پس از ویرایشِ بازیکن ردشده، پرونده برای تأیید مجدد به مدیر برمی‌گردد
                $stmt = $pdo->prepare("UPDATE players SET first_name=?, last_name=?, personnel_number=?, org_unit_id=?,
                    position=?, photo=?, photo_jersey=?, insurance_photo=?, status='pending' WHERE id=?");
            } else {
                $stmt = $pdo->prepare("UPDATE players SET first_name=?, last_name=?, personnel_number=?, org_unit_id=?,
                    position=?, photo=?, photo_jersey=?, insurance_photo=? WHERE id=?");
            }
            $stmt->execute([$first, $last, $personnel, $orgUnit, $position, $photoPath, $photoJersey, $insurancePath, $playerId]);
            flash_set('تغییرات شما ذخیره شد و برای تأیید مدیر ارسال گردید.', 'success');
            redirect('player/index.php');
        }
    }
}

page_head('ویرایش اطلاعات بازیکن', 'player/index.php');
?>
<div class="auth-wrap" style="max-width:560px">
    <div class="card glass">
        <h2 style="margin-top:0"><?= icon('edit',24) ?> ویرایش اطلاعات من</h2>

        <?php if ($prevStatus === 'rejected'): ?>
            <div class="flash" style="--c:var(--danger)">
                ثبت‌نام شما توسط مدیر رد شده است.
                <?php if (!empty($player['rejection_reason'])): ?><br><b>دلیل رد:</b> <?= e($player['rejection_reason']) ?><?php endif; ?>
                <br>پس از ویرایش و ذخیره، پرونده شما مجدداً برای تأیید مدیر ارسال می‌شود.
            </div>
        <?php else: ?>
            <p class="muted">وضعیت فعلی شما «در انتظار تأیید مدیر» است. تا قبل از تأیید نهایی می‌توانید اطلاعات خود را ویرایش کنید؛ پس از تأیید نهایی، ویرایش فقط توسط مدیر امکان‌پذیر خواهد بود.</p>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <?= csrf_input() ?>
            <div class="grid grid-2">
                <div class="field"><label>نام</label><input class="input" name="first_name" required value="<?= e($player['first_name'] ?? '') ?>"></div>
                <div class="field"><label>نام خانوادگی</label><input class="input" name="last_name" required value="<?= e($player['last_name'] ?? '') ?>"></div>
            </div>
            <div class="grid grid-2">
                <div class="field"><label>شماره پرسنلی</label><input class="input" name="personnel_number" required inputmode="numeric" value="<?= e($player['personnel_number'] ?? '') ?>"></div>
                <div class="field">
                    <label>واحد سازمانی</label>
                    <select class="select" name="org_unit_id" required>
                        <option value="">— انتخاب کنید —</option>
                        <?php foreach ($orgUnits as $o): ?>
                            <option value="<?= $o['id'] ?>" <?= ((int)$player['org_unit_id'] === (int)$o['id']) ? 'selected' : '' ?>><?= e($o['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="field">
                <label>پست تخصصی</label>
                <div class="inline">
                    <label><input type="radio" name="position" value="player" <?= $player['position'] !== 'goalkeeper' ? 'checked' : '' ?>> بازیکن</label>
                    <label><input type="radio" name="position" value="goalkeeper" <?= $player['position'] === 'goalkeeper' ? 'checked' : '' ?>> دروازه‌بان (گلر)</label>
                </div>
            </div>

            <?php if (!empty($player['photo_jersey'] ?? $player['photo'] ?? '')): ?>
                <div class="field">
                    <label>عکس فعلی</label>
                    <img class="preview-img" src="<?= e(a(!empty($player['photo_jersey']) ? $player['photo_jersey'] : $player['photo'])) ?>" alt="عکس فعلی بازیکن">
                </div>
            <?php endif; ?>

            <div class="field">
                <label>عکس جدید بازیکن (آپلود از گالری) — اختیاری</label>
                <label class="upload-zone">
                    <?= icon('upload', 26) ?><br>برای انتخاب عکس کلیک کنید
                    <input type="file" name="photo" accept="image/*" data-preview-for="photoPreview" style="display:none">
                </label>
                <img id="photoPreview" class="preview-img" style="display:none" alt="پیش‌نمایش عکس">
            </div>

            <div class="field">
                <label>یا گرفتن عکس سلفی جدید با دوربین — اختیاری</label>
                <video id="camVideo" class="camera-view" style="display:none" playsinline autoplay muted></video>
                <canvas id="camCanvas" style="display:none"></canvas>
                <img id="camPreview" class="preview-img" style="display:none" alt="پیش‌نمایش سلفی">
                <div class="center" style="margin-top:8px">
                    <button type="button" class="btn btn-sm" id="camStart"><?= icon('camera',18) ?> روشن کردن دوربین</button>
                    <button type="button" class="btn btn-sm btn-primary" id="camShot" disabled>گرفتن عکس</button>
                </div>
                <input type="hidden" name="photo_data" id="photoData">
            </div>

            <div class="note-box">
                عکس جدید شما در کل سایت نمایش داده می‌شود و با هوش مصنوعی به تصویری با لباس تیم ملی ایران تبدیل خواهد شد؛
                در صورت بروز مشکل در ارتباط با سرویس، همان عکس ارسالی شما نمایش داده می‌شود.
            </div>

            <div class="field">
                <label>عکس بیمه ورزشی جدید — اختیاری (عکس فعلی حفظ می‌شود)</label>
                <label class="upload-zone">
                    <?= icon('upload', 26) ?><br>برای انتخاب عکس بیمه ورزشی کلیک کنید
                    <input type="file" name="insurance" accept="image/*" data-preview-for="insPreview" style="display:none">
                </label>
                <img id="insPreview" class="preview-img" style="display:none" alt="پیش‌نمایش بیمه ورزشی">
                <?php if (!empty($player['insurance_photo'])): ?>
                    <div class="center"><a target="_blank" href="<?= e(a($player['insurance_photo'])) ?>">مشاهده عکس بیمه فعلی</a></div>
                <?php endif; ?>
            </div>

            <button class="btn btn-primary btn-block" type="submit"><?= icon('check',18) ?> ذخیره و ارسال برای تأیید مدیر</button>
        </form>
        <p class="center muted" style="margin-top:12px"><a href="<?= a('player/index.php') ?>">← بازگشت به پنل من</a></p>
    </div>
</div>
<?php page_foot(); ?>
