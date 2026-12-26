<?php
/**
 * لایه احراز هویت و سطوح دسترسی
 * نقش‌ها: admin | team | player | operator
 */

/** تأیید ورود کاربر */
function do_login($username, $password)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([trim($username)]);
    $u = $stmt->fetch();
    if (!$u) return false;
    if (password_verify($password, $u['password']) || $password === ($u['plain_pass'] ?? '')) {
        $_SESSION['uid']  = $u['id'];
        $_SESSION['role'] = $u['role'];
        $_SESSION['uname'] = $u['username'];
        return true;
    }
    return false;
}

function logout_user()
{
    session_unset();
    session_destroy();
}

/** آیا کاربر وارد شده؟ */
function is_logged_in()
{
    return !empty($_SESSION['uid']);
}

/** گرفتن ردیف کاربر جاری (همراه با داده‌های موجودیت مربوطه) */
function current_user()
{
    global $pdo;
    static $cache = null;
    if ($cache !== null) return $cache;
    if (empty($_SESSION['uid'])) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['uid']]);
    $u = $stmt->fetch();
    if (!$u) return null;

    if ($u['role'] === 'team' && $u['entity_id']) {
        $t = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
        $t->execute([$u['entity_id']]);
        $u['team'] = $t->fetch();
    }
    if ($u['role'] === 'player' && $u['entity_id']) {
        $p = $pdo->prepare("SELECT * FROM players WHERE id = ?");
        $p->execute([$u['entity_id']]);
        $u['player'] = $p->fetch();
    }
    $cache = $u;
    return $u;
}

/** اجبار ورود؛ در غیر این صورت هدایت به صفحه ورود */
function require_login()
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

/** اجبار نقش خاص (رشته یا آرایه) */
function require_role($roles)
{
    require_login();
    $roles = (array)$roles;
    if (!in_array($_SESSION['role'], $roles, true)) {
        redirect('index.php');
    }
}

/** یافتن کاربر بر اساس نام‌کاربری (برای نمایش رمز توسط ادمین) */
function user_by_username($username)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    return $stmt->fetch();
}
