<?php
require 'includes/init.php';

// واحدهایی که قبلاً تیم ثبت کرده‌اند از فهرست انتخاب حذف می‌شوند
$orgUnits = $pdo->query("SELECT * FROM org_units WHERE id NOT IN (SELECT org_unit_id FROM teams WHERE org_unit_id IS NOT NULL) ORDER BY name")->fetchAll();
$logos = $pdo->query("SELECT * FROM logos WHERE used_by_team_id IS NULL ORDER BY name")->fetchAll();
$regStatus = team_registration_status();

$msg = null; $saved = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { $msg = 'درخواست نامعتبر است.'; }
    else {
        $name = trim($_POST['name'] ?? '');
        $orgUnit = (int)($_POST['org_unit_id'] ?? 0);
        $coach = trim($_POST['coach_name'] ?? '');
        $manager = trim($_POST['manager_name'] ?? '');
        $logoId = (int)($_POST['logo_id'] ?? 0);

        $orgTakenStmt = $pdo->prepare("SELECT COUNT(*) FROM teams WHERE org_unit_id = ?");
        $orgTakenStmt->execute([$orgUnit]);
        $orgTaken = (int)$orgTakenStmt->fetchColumn() > 0;

        if ($regStatus === 'ended') {
            $msg = 'زمان ثبت نام تیم به پایان رسیده است.';
        } elseif ($regStatus === 'not_started') {
            $msg = 'ثبت‌نام تیم هنوز آغاز نشده است.';
        } elseif ($name === '' || !$orgUnit || $coach === '' || $manager === '' || !$logoId) {
            $msg = 'لطفاً تمام فیلدها از جمله انتخاب لوگو را پر کنید.';
        } elseif ($orgTaken) {
            $msg = 'برای واحد سازمانی انتخاب‌شده قبلاً تیم ثبت شده است و امکان ثبت تیم دیگری برای آن وجود ندارد.';
        } elseif (empty($orgUnits)) {
            $msg = 'در حال حاضر هیچ واحد سازمانی تعریف نشده است. مدیر باید ابتدا واحدها را وارد کند.';
        } else {
            $org = find_row('org_units', $orgUnit);
            // نام‌کاربری تیم: GZT + سال مسابقات + شماره چهاررقمی (مثلاً GZT14050001)
            $username = generate_tournament_username('GZT');
            $password = generate_numeric_password(8);
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $pdo->beginTransaction();
            try {
                $st = $pdo->prepare("INSERT INTO teams (name, org_unit_id, coach_name, manager_name, logo_id, username, approved)
                                     VALUES (?,?,?,?,?,?,0)");
                $st->execute([$name, $orgUnit, $coach, $manager, $logoId, $username]);
                $teamId = $pdo->lastInsertId();

                $st = $pdo->prepare("INSERT INTO users (role, username, password, plain_pass, entity_id)
                                     VALUES ('team',?,?,?,?)");
                $st->execute([$username, $hash, $password, $teamId]);

                $pdo->prepare("UPDATE logos SET used_by_team_id = ? WHERE id = ? AND used_by_team_id IS NULL")
                    ->execute([$teamId, $logoId]);

                $pdo->commit();
                $saved = ['username' => $username, 'password' => $password, 'name' => $name];
            } catch (Exception $e) {
                $pdo->rollBack();
                $msg = 'خطا در ثبت اطلاعات: ' . $e->getMessage();
            }
        }
    }
}

page_head('ثبت‌نام تیم', 'register.php');
?>

<?php if ($saved): ?>
    <div class="auth-wrap">
        <div class="card glass">
            <h2 class="center" style="color:var(--ok)"><?= icon('check',26) ?> ثبت‌نام تیم با موفقیت انجام شد</h2>
            <p class="muted center">تیم شما ثبت شد و در انتظار تایید و چینش جدول توسط مدیر است. اطلاعات ورود شما:</p>
            <div class="cred-box neo-inset">
                <div class="cred-row"><span>نام تیم</span><b><?= e($saved['name']) ?></b></div>
                <div class="cred-row"><span>نام‌کاربری</span><code><?= e($saved['username']) ?></code></div>
                <div class="cred-row"><span>رمز عبور (۸ رقم)</span><code><?= e($saved['password']) ?></code></div>
            </div>
            <p class="center" style="color:var(--warn);font-weight:700">لطفاً در حفظ این اطلاعات کوشا باشید.</p>
            <div class="center"><a class="btn btn-primary" href="<?= a('login.php') ?>">ورود به پنل تیم</a></div>
        </div>
    </div>
<?php else: ?>
<div class="auth-wrap">
    <div class="card glass">
        <h2 style="margin-top:0"><?= icon('team',24) ?> ثبت‌نام تیم</h2>
        <?php if ($msg): ?><div class="flash" style="--c:var(--danger)"><?= e($msg) ?></div><?php endif; ?>
        <?php if ($regStatus === 'ended'): ?>
            <div class="flash" style="--c:var(--danger)">زمان ثبت نام تیم به پایان رسیده است.</div>
            <p class="muted center">مهلت ثبت‌نام تیم‌ها به پایان رسیده و امکان ثبت تیم جدید وجود ندارد.</p>
        <?php elseif ($regStatus === 'not_started'): ?>
            <div class="flash" style="--c:var(--warn)">ثبت‌نام تیم هنوز آغاز نشده است.</div>
            <p class="muted center">لطفاً در زمان اعلام‌شده برای ثبت‌نام تیم مراجعه کنید.</p>
        <?php elseif (empty($orgUnits)): ?>
            <p class="muted">در حال حاضر واحد سازمانی آزادی برای ثبت تیم وجود ندارد (واحدی تعریف نشده یا همه واحدها تیم خود را ثبت کرده‌اند). لطفاً بعداً مراجعه کنید.</p>
        <?php else: ?>
        <?php $winStart = get_setting('reg_start', ''); $winEnd = get_setting('reg_end', ''); ?>
        <?php if ($winStart || $winEnd): ?>
            <p class="muted center">مهلت ثبت‌نام تیم: از <?= $winStart ? mysql_to_jalali_datetime($winStart) : '—' ?> تا <?= $winEnd ? mysql_to_jalali_datetime($winEnd) : '—' ?></p>
        <?php endif; ?>
        <form method="post">
            <?= csrf_input() ?>
            <div class="field">
                <label>نام تیم</label>
                <input class="input" name="name" required value="<?= e($_POST['name'] ?? '') ?>">
            </div>
            <div class="field">
                <label>واحد سازمانی</label>
                <select class="select" name="org_unit_id" required>
                    <option value="">— انتخاب کنید —</option>
                    <?php foreach ($orgUnits as $o): ?>
                        <option value="<?= $o['id'] ?>" <?= ((int)($_POST['org_unit_id']??0)===$o['id'])?'selected':'' ?>><?= e($o['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-2">
                <div class="field"><label>نام سرمربی</label><input class="input" name="coach_name" required value="<?= e($_POST['coach_name'] ?? '') ?>"></div>
                <div class="field"><label>نام سرپرست</label><input class="input" name="manager_name" required value="<?= e($_POST['manager_name'] ?? '') ?>"></div>
            </div>
            <div class="field">
                <label>انتخاب لوگو (تنها یک تیم می‌تواند هر لوگو را انتخاب کند)</label>
                <?php if (empty($logos)): ?>
                    <p class="muted">در حال حاضر لوگوی آزادی برای انتخاب وجود ندارد. مدیر باید لوگو اضافه کند.</p>
                <?php else: ?>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(90px,1fr));gap:10px">
                        <?php foreach ($logos as $l): ?>
                            <label style="cursor:pointer;text-align:center">
                                <input type="radio" name="logo_id" value="<?= $l['id'] ?>" required style="display:none" onchange="this.closest('div').querySelectorAll('label').forEach(l=>l.style.outline='none');this.parentElement.style.outline='3px solid var(--accent)'">
                                <span style="display:block;padding:8px;border-radius:12px;background:var(--bg);box-shadow:inset 3px 3px 6px var(--shadow-dark),inset -3px -3px 6px var(--shadow-light)">
                                    <img src="<?= a(TEAM_LOGOS . $l['filename']) ?>" width="60" height="60" style="object-fit:contain"><br>
                                    <small class="muted"><?= e($l['name']) ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <button class="btn btn-primary btn-block" type="submit">ثبت‌نام و دریافت نام‌کاربری</button>
        </form>
        <?php endif; ?>
        <p class="center muted" style="margin-top:12px"><a href="<?= a('register.php') ?>">← بازگشت به انتخاب نوع ثبت‌نام</a></p>
    </div>
</div>
<?php endif; ?>
<?php page_foot(); ?>
