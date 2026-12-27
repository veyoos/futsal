<?php
require '../includes/init.php';
require_role('admin');

$opMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash_set('درخواست نامعتبر است.', 'error'); }
    else {
        $action = $_POST['action'] ?? '';
        if ($action === 'save_year') {
            $year = trim($_POST['year'] ?? '');
            $title = trim($_POST['title'] ?? '');
            $org = trim($_POST['org_name'] ?? '');
            $pdo->prepare("UPDATE settings SET year=?, title=?, org_name=? WHERE id=1")->execute([$year, $title, $org]);
            flash_set('تنظیمات ذخیره شد و سال برگزاری در هدر سایت نمایش داده می‌شود.', 'success');
        } elseif ($action === 'save_reg_window') {
            $start = posted_jalali_to_mysql_datetime('rs');
            $end = posted_jalali_to_mysql_datetime('re');
            if ($start === false || $end === false) {
                flash_set('تاریخ یا ساعت انتخاب‌شده معتبر نیست؛ لطفاً دوباره بررسی کنید.', 'error');
            } elseif ($start !== null && $end !== null && strtotime($end) <= strtotime($start)) {
                flash_set('تاریخ پایان ثبت‌نام باید بعد از تاریخ شروع باشد.', 'error');
            } else {
                try {
                    $pdo->prepare("UPDATE settings SET reg_start = ?, reg_end = ? WHERE id = 1")
                        ->execute([$start, $end]);
                    flash_set('مهلت ثبت‌نام تیم ذخیره شد. خارج از این بازه زمانی، ثبت‌نام تیم انجام نمی‌شود.', 'success');
                } catch (Exception $ex) {
                    flash_set('ذخیره مهلت ثبت‌نام انجام نشد. ممکن است ستون‌های reg_start/reg_end در دیتابیس نباشند؛ فایل database_update_v1.2.1.sql را در phpMyAdmin اجرا کنید.', 'error');
                }
            }
        } elseif ($action === 'add_unit') {
            $name = trim($_POST['name'] ?? '');
            if ($name !== '') {
                $pdo->prepare("INSERT INTO org_units (name) VALUES (?)")->execute([$name]);
                flash_set('واحد سازمانی افزوده شد.', 'success');
            }
        } elseif ($action === 'delete_unit') {
            $id = (int)($_POST['unit_id'] ?? 0);
            $pdo->prepare("UPDATE players SET org_unit_id=NULL WHERE org_unit_id=?")->execute([$id]);
            $pdo->prepare("UPDATE teams SET org_unit_id=NULL WHERE org_unit_id=?")->execute([$id]);
            $pdo->prepare("DELETE FROM org_units WHERE id=?")->execute([$id]);
            flash_set('واحد سازمانی حذف شد.', 'success');
        } elseif ($action === 'upload_logo') {
            $name = trim($_POST['name'] ?? 'لوگو');
            if (!empty($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $path = handle_upload($_FILES['logo'], TEAM_LOGOS, 'logo');
                if ($path) {
                    $pdo->prepare("INSERT INTO logos (name, filename) VALUES (?,?)")->execute([$name, basename($path)]);
                    flash_set('لوگو بارگذاری شد و تیم‌های بعدی می‌توانند آن را انتخاب کنند.', 'success');
                } else flash_set('فرمت فایل لوگو معتبر نیست (فقط تصویر).', 'error');
            } else flash_set('فایلی انتخاب نشده است.', 'error');
        } elseif ($action === 'delete_logo') {
            $id = (int)($_POST['logo_id'] ?? 0);
            $logo = find_row('logos', $id);
            if ($logo && empty($logo['used_by_team_id'])) {
                $f = app_fs_path(TEAM_LOGOS . $logo['filename']);
                if (file_exists($f) && strpos($logo['filename'], 'logo0') !== 0) @unlink($f);
                $pdo->prepare("DELETE FROM logos WHERE id=?")->execute([$id]);
                flash_set('لوگو حذف شد.', 'success');
            } else flash_set('این لوگو توسط تیمی استفاده شده و قابل حذف نیست.', 'error');
        } elseif ($action === 'add_operator') {
            $uname = trim($_POST['username'] ?? '');
            if ($uname === '' || user_by_username($uname)) {
                flash_set('نام‌کاربری نامعتبر یا تکراری است.', 'error');
            } else {
                $pass = generate_numeric_password(8);
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (role, username, password, plain_pass) VALUES ('operator',?,?,?)")
                    ->execute([$uname, $hash, $pass]);
                $opMsg = 'اپراتور ساخته شد — نام‌کاربری: ' . $uname . ' | رمز عبور: ' . $pass . ' (این رمز را به اپراتور اطلاع دهید)';
                flash_set($opMsg, 'success');
            }
        }
    }
    redirect('admin/settings.php');
}

$settings = $pdo->query("SELECT * FROM settings WHERE id=1")->fetch() ?: ['year'=>'1403','title'=>SITE_NAME,'org_name'=>ORG_NAME];
$units = $pdo->query("SELECT * FROM org_units ORDER BY name")->fetchAll();
$logos = $pdo->query("SELECT * FROM logos ORDER BY id")->fetchAll();

page_head('تنظیمات مدیر', 'admin/settings.php');
?>
<h2 class="section-title"><?= icon('settings',26) ?> تنظیمات سایت</h2>

<div class="row">
    <div class="col">
        <div class="card glass">
            <h3>سال و عنوان مسابقات</h3>
            <p class="muted">سال برگزاری در هدر سایت و بخش‌های مختلف نمایش داده می‌شود.</p>
            <form method="post">
                <?= csrf_input() ?><input type="hidden" name="action" value="save_year">
                <div class="field"><label>سال برگزاری (شمسی)</label><input class="input" name="year" value="<?= e($settings['year']) ?>" required></div>
                <div class="field"><label>عنوان مسابقات</label><input class="input" name="title" value="<?= e($settings['title']) ?>"></div>
                <div class="field"><label>نام سازمان برگزارکننده</label><input class="input" name="org_name" value="<?= e($settings['org_name']) ?>"></div>
                <button class="btn btn-primary" type="submit">ذخیره تنظیمات</button>
            </form>
        </div>

        <div class="card neo" style="margin-top:16px">
            <h3><?= icon('clock',18) ?> مهلت ثبت‌نام تیم</h3>
            <p class="muted">تاریخ و ساعت شمسی شروع و پایان ثبت‌نام تیم را مشخص کنید. اگر زمان فعلی خارج از این بازه باشد، هنگام ثبت‌نام تیم خطای «زمان ثبت نام تیم به پایان رسیده است» نمایش داده می‌شود. اگر تیک هر کران را بردارید، آن کران نامحدود می‌شود؛ برداشتن تیک هر دو کران یعنی ثبت‌نام بدون محدودیت زمانی.</p>
            <form method="post">
                <?= csrf_input() ?><input type="hidden" name="action" value="save_reg_window">
                <div class="field">
                    <label><input type="checkbox" name="rs_enabled" value="1" <?= !empty($settings['reg_start']) ? 'checked' : '' ?>> محدودیت برای شروع ثبت‌نام تیم</label>
                    <?php jalali_datetime_fields($settings['reg_start'] ?? null, 'rs'); ?>
                </div>
                <div class="field">
                    <label><input type="checkbox" name="re_enabled" value="1" <?= !empty($settings['reg_end']) ? 'checked' : '' ?>> محدودیت برای پایان ثبت‌نام تیم</label>
                    <?php jalali_datetime_fields($settings['reg_end'] ?? null, 're'); ?>
                </div>
                <button class="btn btn-primary" type="submit"><?= icon('check',16) ?> ذخیره مهلت ثبت‌نام</button>
            </form>
            <?php if (!empty($settings['reg_start']) || !empty($settings['reg_end'])): ?>
            <p class="muted" style="margin-top:8px;font-size:.85rem">
                بازه فعلی: از <?= !empty($settings['reg_start']) ? mysql_to_jalali_datetime($settings['reg_start']) : '—' ?>
                تا <?= !empty($settings['reg_end']) ? mysql_to_jalali_datetime($settings['reg_end']) : '—' ?>
            </p>
            <?php endif; ?>
            <p class="muted" style="margin-top:8px;font-size:.85rem">
                وضعیت فعلی:
                <?php
                $rs = team_registration_status();
                echo $rs === 'open' ? '<span class="badge green">ثبت‌نام تیم باز است</span>'
                    : ($rs === 'ended' ? '<span class="badge red">ثبت‌نام تیم پایان یافته است</span>'
                    : '<span class="badge orange">ثبت‌نام تیم هنوز آغاز نشده است</span>');
                ?>
            </p>
        </div>

        <div class="card neo" style="margin-top:16px">
            <h3>ساخت کاربر اپراتور</h3>
            <p class="muted">فهرست اپراتورهای ساخته‌شده و مدیریت همه کاربران (رمز جدید / حذف) در صفحه «کاربران و اپراتورها» است.</p>
            <a class="btn btn-sm" href="<?= a('admin/users.php?role=operator') ?>"><?= icon('users',15) ?> مشاهده فهرست اپراتورها</a>
            <form method="post">
                <?= csrf_input() ?><input type="hidden" name="action" value="add_operator">
                <div class="field"><label>نام‌کاربری اپراتور</label><input class="input" name="username" required dir="ltr" placeholder="GZip..."></div>
                <button class="btn" type="submit">ساخت اپراتور با رمز ۸ رقمی</button>
            </form>
        </div>

        <div class="card neo" style="margin-top:16px">
            <h3><?= icon('key',18) ?> امنیت حساب مدیر</h3>
            <p class="muted">رمز عبور ورود مدیر را از اینجا تغییر دهید.</p>
            <a class="btn btn-primary" href="<?= a('admin/password.php') ?>"><?= icon('key',16) ?> تغییر رمز عبور مدیر</a>
        </div>

            </div>

    <div class="col">
        <div class="card neo">
            <h3>واحدهای سازمانی</h3>
            <p class="muted">این واحدها در فرم ثبت‌نام تیم و بازیکن نمایش داده می‌شوند.</p>
            <form method="post" class="inline" style="margin-bottom:12px">
                <?= csrf_input() ?><input type="hidden" name="action" value="add_unit">
                <input class="input" style="max-width:230px" name="name" required placeholder="نام واحد جدید">
                <button class="btn btn-sm btn-primary" type="submit"><?= icon('add',15) ?> افزودن</button>
            </form>
            <?php if (empty($units)): ?><p class="muted">واحدی تعریف نشده است.</p><?php endif; ?>
            <?php foreach ($units as $u): ?>
                <div class="inline" style="justify-content:space-between;width:100%;padding:6px 0;border-bottom:1px solid rgba(0,0,0,.05)">
                    <span><?= e($u['name']) ?></span>
                    <form method="post" class="inline-form" onsubmit="return confirm('این واحد سازمانی حذف شود؟')">
                        <?= csrf_input() ?><input type="hidden" name="action" value="delete_unit"><input type="hidden" name="unit_id" value="<?= $u['id'] ?>">
                        <button class="btn btn-sm btn-ghost" type="submit">حذف</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card neo" style="margin-top:16px">
            <h3>لوگوهای تیم‌ها</h3>
            <p class="muted">هر لوگو فقط توسط یک تیم قابل انتخاب است؛ پس از انتخاب، غیرفعال می‌شود.</p>
            <form method="post" enctype="multipart/form-data" class="inline" style="margin-bottom:12px">
                <?= csrf_input() ?><input type="hidden" name="action" value="upload_logo">
                <input class="input" style="max-width:170px" name="name" placeholder="نام لوگو">
                <input class="input" style="max-width:220px" type="file" name="logo" accept="image/*" required>
                <button class="btn btn-sm btn-primary" type="submit"><?= icon('upload',15) ?> بارگذاری لوگو</button>
            </form>
            <div class="cards-grid" style="grid-template-columns:repeat(auto-fill,minmax(130px,1fr));justify-items:stretch">
                <?php foreach ($logos as $l): ?>
                    <div class="center neo-sm" style="padding:10px;<?= $l['used_by_team_id'] ? 'opacity:.55' : '' ?>">
                        <img src="<?= a(TEAM_LOGOS . $l['filename']) ?>" width="64" height="64" style="object-fit:contain" alt="">
                        <div style="font-size:.85rem"><?= e($l['name']) ?></div>
                        <div class="muted" style="font-size:.75rem"><?= $l['used_by_team_id'] ? 'استفاده‌شده' : 'آزاد' ?></div>
                        <?php if (!$l['used_by_team_id']): ?>
                        <form method="post" onsubmit="return confirm('این لوگو حذف شود؟')">
                            <?= csrf_input() ?><input type="hidden" name="action" value="delete_logo"><input type="hidden" name="logo_id" value="<?= $l['id'] ?>">
                            <button class="btn btn-sm btn-ghost" type="submit">حذف</button>
                        </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php page_foot(); ?>
