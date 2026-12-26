<?php
require '../includes/init.php';
require_role('admin');

$me = current_user();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $msg = 'درخواست نامعتبر است.';
    } else {
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $okCurrent = password_verify($current, $me['password'] ?? '') || ($current !== '' && $current === ($me['plain_pass'] ?? ''));
        if (!$okCurrent) {
            $msg = 'رمز عبور فعلی درست نیست.';
        } elseif (mb_strlen($new) < 8) {
            $msg = 'رمز عبور جدید باید حداقل ۸ کاراکتر باشد.';
        } elseif ($new !== $confirm) {
            $msg = 'تکرار رمز عبور جدید مطابقت ندارد.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ?, plain_pass = ? WHERE id = ? AND role = 'admin'")
                ->execute([$hash, $new, (int)$me['id']]);
            flash_set('رمز عبور مدیر با موفقیت تغییر کرد. برای ورودهای بعدی از رمز جدید استفاده کنید.', 'success');
            redirect('admin/password.php');
        }
    }
}

page_head('تغییر رمز مدیر', 'admin/password.php');
?>
<div class="auth-wrap">
    <div class="card glass">
        <h2 style="margin-top:0"><?= icon('key',24) ?> تغییر رمز عبور مدیر</h2>
        <p class="muted">نام‌کاربری فعلی: <code dir="ltr"><?= e($me['username']) ?></code></p>
        <?php if ($msg): ?><div class="flash" style="--c:var(--danger)"><?= e($msg) ?></div><?php endif; ?>
        <form method="post">
            <?= csrf_input() ?>
            <div class="field">
                <label>رمز عبور فعلی</label>
                <input class="input" type="password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="field">
                <label>رمز عبور جدید (حداقل ۸ کاراکتر)</label>
                <input class="input" type="password" name="new_password" required autocomplete="new-password">
            </div>
            <div class="field">
                <label>تکرار رمز عبور جدید</label>
                <input class="input" type="password" name="confirm_password" required autocomplete="new-password">
            </div>
            <button class="btn btn-primary btn-block" type="submit"><?= icon('check',18) ?> تغییر رمز</button>
        </form>
        <p class="muted" style="font-size:.85rem;margin-top:12px">
            رمز جدید مانند گذشته در پنل مدیر قابل مشاهده خواهد بود تا در صورت فراموشی قابل بازیابی باشد؛ آن را فقط با افراد مجاز به اشتراک بگذارید.
        </p>
        <p><a href="<?= a('admin/index.php') ?>">← بازگشت به پنل مدیریت</a></p>
    </div>
</div>
<?php page_foot(); ?>
