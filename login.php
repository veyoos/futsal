<?php
require 'includes/init.php';

if (is_logged_in()) {
    redirect(role_home($_SESSION['role']));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { $error = 'درخواست نامعتبر است.'; }
    else {
        $u = trim($_POST['username'] ?? '');
        $p = $_POST['password'] ?? '';
        if (do_login($u, $p)) {
            $dest = (!empty($_GET['redirect']) && strpos($_GET['redirect'], 'http') === false)
                ? $_GET['redirect'] : role_home($_SESSION['role']);
            redirect($dest);
        } else {
            $error = 'نام‌کاربری یا رمز عبور اشتباه است.';
        }
    }
}

page_head('ورود', 'login.php');
?>
<div class="auth-wrap">
    <div class="card glass">
        <h2 class="center" style="margin-top:0"><?= icon('login',24) ?> ورود به سامانه</h2>
        <?php if ($error): ?><div class="flash" style="--c:var(--danger)"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <?= csrf_input() ?>
            <div class="field">
                <label>نام‌کاربری</label>
                <input class="input" name="username" required autofocus placeholder="مثال: GZP14050001 یا GZT14050001 یا admin">
            </div>
            <div class="field">
                <label>رمز عبور</label>
                <input class="input" type="password" name="password" required placeholder="رمز عبور">
            </div>
            <button class="btn btn-primary btn-block" type="submit">ورود</button>
        </form>
        <p class="center muted" style="margin-top:14px">
            حساب کاربری ندارید؟
            <a href="<?= a('register.php') ?>">ثبت‌نام تیم یا بازیکن</a>
        </p>
        <p class="center muted" style="font-size:.8rem">
            مدیر سایت: <code>admin</code> / رمز پیش‌فرض <code>GZadmin1403</code> (در پنل تغییر دهید)
        </p>
    </div>
</div>
<?php page_foot(); ?>
