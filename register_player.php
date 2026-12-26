<?php
require 'includes/init.php';

$orgUnits = $pdo->query("SELECT * FROM org_units ORDER BY name")->fetchAll();
$msg = null; $saved = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $msg = 'درخواست نامعتبر است.';
    } else {
        $first = trim($_POST['first_name'] ?? '');
        $last = trim($_POST['last_name'] ?? '');
        $personnel = trim($_POST['personnel_number'] ?? '');
        $orgUnit = (int)($_POST['org_unit_id'] ?? 0);
        $position = in_array($_POST['position'] ?? '', ['player', 'goalkeeper'], true) ? $_POST['position'] : 'player';

        // بررسی تکراری بودن شماره پرسنلی
        $dup = $pdo->prepare("SELECT id FROM players WHERE personnel_number = ?");
        $dup->execute([$personnel]);
        $isDup = (bool)$dup->fetch();

        if ($first === '' || $last === '' || $personnel === '' || !$orgUnit) {
            $msg = 'لطفاً تمام فیلدهای اصلی (نام، نام خانوادگی، شماره پرسنلی و واحد سازمانی) را پر کنید.';
        } elseif ($isDup) {
            $msg = 'با این شماره پرسنلی قبلاً ثبت‌نام انجام شده است.';
        } else {
            // عکس بازیکن: آپلود فایل یا عکس دوربین (سلفی)
            $photoPath = false;
            if (!empty($_POST['photo_data'])) {
                $photoPath = data_url_to_file($_POST['photo_data'], UPLOAD_PLAYERS, 'selfie');
            } elseif (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $photoPath = handle_upload($_FILES['photo'], UPLOAD_PLAYERS, 'player');
            }
            // عکس بیمه ورزشی (اجباری)
            $insurancePath = false;
            if (!empty($_FILES['insurance']) && $_FILES['insurance']['error'] === UPLOAD_ERR_OK) {
                $insurancePath = handle_upload($_FILES['insurance'], UPLOAD_INSURANCE, 'insurance');
            }

            if (!$photoPath) {
                $msg = 'عکس بازیکن الزامی است؛ آن را آپلود کنید یا با دوربین سلفی بگیرید.';
            } elseif (!$insurancePath) {
                $msg = 'عکس بیمه ورزشی اجباری است و باید آپلود شود.';
            } else {
                // تبدیل عکس به نسخه «لباس تیم ملی» (پردازش محلی)
                $jerseyPath = UPLOAD_PLAYERS . 'jersey_' . basename($photoPath);
                $processed = process_jersey_photo($photoPath, $jerseyPath);
                if ($processed && file_exists($jerseyPath)) {
                    $photoJersey = $jerseyPath;
                } else {
                    $photoJersey = $photoPath;
                }

                // نام‌کاربری بازیکن: GZP + سال مسابقات + شماره چهاررقمی (مثلاً GZP14050001)
                $username = generate_tournament_username('GZP');
                $password = generate_numeric_password(8);
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $pdo->beginTransaction();
                try {
                    $st = $pdo->prepare("INSERT INTO players
                        (first_name,last_name,personnel_number,org_unit_id,position,photo,photo_jersey,insurance_photo,username,status)
                        VALUES (?,?,?,?,?,?,?,?,?,'pending')");
                    $st->execute([$first, $last, $personnel, $orgUnit, $position, $photoPath, $photoJersey, $insurancePath, $username]);
                    $playerId = $pdo->lastInsertId();

                    $st = $pdo->prepare("INSERT INTO users (role, username, password, plain_pass, entity_id)
                                         VALUES ('player',?,?,?,?)");
                    $st->execute([$username, $hash, $password, $playerId]);
                    $pdo->commit();
                    $saved = ['username' => $username, 'password' => $password,
                              'name' => $first . ' ' . $last, 'photo_jersey' => $photoJersey];
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $msg = 'خطا در ثبت اطلاعات: ' . $e->getMessage();
                }
            }
        }
    }
}

page_head('ثبت‌نام بازیکن', 'register.php');
?>

<?php if ($saved): ?>
    <div class="auth-wrap">
        <div class="card glass">
            <h2 class="center" style="color:var(--ok)"><?= icon('check',26) ?> ثبت‌نام بازیکن انجام شد</h2>
            <img class="preview-img" src="<?= e(a($saved['photo_jersey'])) ?>" alt="عکس بازیکن با لباس تیم ملی">
            <p class="muted center">عکس شما پس از پردازش با لباس تیم ملی ایران در سایت نمایش داده می‌شود. ثبت‌نام شما در انتظار تأیید مدیر است تا در فهرست بازیکنان مجاز برای انتخاب تیم‌ها قرار بگیرید.</p>
            <div class="cred-box neo-inset">
                <div class="cred-row"><span>نام بازیکن</span><b><?= e($saved['name']) ?></b></div>
                <div class="cred-row"><span>نام‌کاربری</span><code><?= e($saved['username']) ?></code></div>
                <div class="cred-row"><span>رمز عبور (۸ رقم)</span><code><?= e($saved['password']) ?></code></div>
            </div>
            <p class="center" style="color:var(--warn);font-weight:700">لطفاً در حفظ این اطلاعات کوشا باشید.</p>
            <div class="center"><a class="btn btn-primary" href="<?= a('player/index.php') ?>">ورود به پنل بازیکن</a></div>
        </div>
    </div>
<?php else: ?>
<div class="auth-wrap" style="max-width:560px">
    <div class="card glass">
        <h2 style="margin-top:0"><?= icon('player',24) ?> ثبت‌نام بازیکن</h2>
        <?php if ($msg): ?><div class="flash" style="--c:var(--danger)"><?= e($msg) ?></div><?php endif; ?>
        <?php if (empty($orgUnits)): ?>
            <p class="muted">هنوز هیچ واحد سازمانی توسط مدیر تعریف نشده است. لطفاً بعداً مراجعه کنید.</p>
        <?php else: ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_input() ?>
            <div class="grid grid-2">
                <div class="field"><label>نام</label><input class="input" name="first_name" required value="<?= e($_POST['first_name'] ?? '') ?>"></div>
                <div class="field"><label>نام خانوادگی</label><input class="input" name="last_name" required value="<?= e($_POST['last_name'] ?? '') ?>"></div>
            </div>
            <div class="grid grid-2">
                <div class="field"><label>شماره پرسنلی</label><input class="input" name="personnel_number" required inputmode="numeric" value="<?= e($_POST['personnel_number'] ?? '') ?>"></div>
                <div class="field">
                    <label>واحد سازمانی</label>
                    <select class="select" name="org_unit_id" required>
                        <option value="">— انتخاب کنید —</option>
                        <?php foreach ($orgUnits as $o): ?>
                            <option value="<?= $o['id'] ?>" <?= ((int)($_POST['org_unit_id'] ?? 0) === $o['id']) ? 'selected' : '' ?>><?= e($o['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="field">
                <label>پست تخصصی</label>
                <div class="inline">
                    <label><input type="radio" name="position" value="player" checked> بازیکن</label>
                    <label><input type="radio" name="position" value="goalkeeper"> دروازه‌بان (گلر)</label>
                </div>
            </div>

            <div class="field">
                <label>عکس بازیکن (آپلود از گالری)</label>
                <label class="upload-zone">
                    <?= icon('upload', 26) ?><br>برای انتخاب عکس کلیک کنید
                    <input type="file" name="photo" accept="image/*" data-preview-for="photoPreview" style="display:none">
                </label>
                <img id="photoPreview" class="preview-img" style="display:none" alt="پیش‌نمایش عکس">
            </div>

            <div class="field">
                <label>یا گرفتن عکس سلفی با دوربین</label>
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
                عکس شما در کل سایت و تمام بخش‌های مسابقات نمایش داده می‌شود و پس از آپلود،
                با «هوش مصنوعی» به تصویری با لباس تیم ملی ایران تبدیل شده و نمایش داده خواهد شد.
                در صورت بروز مشکل در ارتباط با سرویس هوش مصنوعی، همان عکس ارسالی شما نمایش داده می‌شود.
            </div>

            <div class="field">
                <label>عکس بیمه ورزشی (اجباری)</label>
                <label class="upload-zone">
                    <?= icon('upload', 26) ?><br>برای انتخاب عکس بیمه ورزشی کلیک کنید
                    <input type="file" name="insurance" accept="image/*" required data-preview-for="insPreview" style="display:none">
                </label>
                <img id="insPreview" class="preview-img" style="display:none" alt="پیش‌نمایش بیمه ورزشی">
            </div>

            <button class="btn btn-primary btn-block" type="submit">ثبت‌نام و دریافت نام‌کاربری</button>
        </form>
        <?php endif; ?>
        <p class="center muted" style="margin-top:12px"><a href="<?= a('register.php') ?>">← بازگشت</a></p>
    </div>
</div>
<?php endif; ?>
<?php page_foot(); ?>
