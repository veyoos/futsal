<?php
require '../includes/init.php';
require_role('admin');
$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash_set('درخواست نامعتبر است.', 'error');
    } else {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$targetId]);
        $target = $stmt->fetch();

        if (!$target) {
            flash_set('کاربر یافت نشد.', 'error');
        } elseif ($action === 'reset_password') {
            $newPass = generate_numeric_password(8);
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ?, plain_pass = ? WHERE id = ?")
                ->execute([$hash, $newPass, $targetId]);
            flash_set('رمز عبور کاربر «' . $target['username'] . '» به رمز جدید ' . $newPass . ' تغییر کرد.', 'success');
        } elseif ($action === 'delete_user') {
            if ((int)$target['id'] === (int)$me['id']) {
                flash_set('نمی‌توانید حساب خودتان را حذف کنید.', 'error');
            } elseif ($target['role'] === 'admin') {
                flash_set('حساب‌های مدیر از این صفحه قابل حذف نیستند.', 'error');
            } elseif ($target['role'] === 'team' && !empty($target['entity_id'])) {
                $teamId = (int)$target['entity_id'];
                $mc = $pdo->prepare("SELECT COUNT(*) FROM matches WHERE team1_id = ? OR team2_id = ?");
                $mc->execute([$teamId, $teamId]);
                if ((int)$mc->fetchColumn() > 0) {
                    flash_set('این تیم مسابقه ثبت‌شده دارد و قابل حذف نیست.', 'error');
                } else {
                    $pdo->beginTransaction();
                    try {
                        $pdo->prepare("UPDATE logos SET used_by_team_id = NULL WHERE used_by_team_id = ?")->execute([$teamId]);
                        $pdo->prepare("DELETE FROM transfers WHERE team_id = ?")->execute([$teamId]);
                        $pdo->prepare("DELETE FROM teams WHERE id = ?")->execute([$teamId]);
                        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$targetId]);
                        $pdo->commit();
                        flash_set('کاربر تیم و اطلاعات تیم حذف شد و لوگوی آن آزاد گردید.', 'success');
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        flash_set('خطا در حذف تیم: ' . $e->getMessage(), 'error');
                    }
                }
            } elseif ($target['role'] === 'player' && !empty($target['entity_id'])) {
                $playerId = (int)$target['entity_id'];
                $ec = $pdo->prepare("SELECT COUNT(*) FROM match_events WHERE player_id = ?");
                $ec->execute([$playerId]);
                if ((int)$ec->fetchColumn() > 0) {
                    flash_set('برای این بازیکن رویداد مسابقه (گل/کارت) ثبت شده و قابل حذف نیست.', 'error');
                } else {
                    $pdo->beginTransaction();
                    try {
                        $pdo->prepare("DELETE FROM transfers WHERE player_id = ?")->execute([$playerId]);
                        $pdo->prepare("DELETE FROM players WHERE id = ?")->execute([$playerId]);
                        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$targetId]);
                        $pdo->commit();
                        flash_set('کاربر بازیکن و اطلاعات او حذف شد.', 'success');
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        flash_set('خطا در حذف بازیکن: ' . $e->getMessage(), 'error');
                    }
                }
            } else {
                // اپراتور یا کاربر بدون موجودیت
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$targetId]);
                flash_set('کاربر «' . $target['username'] . '» حذف شد.', 'success');
            }
        }
    }
    redirect('admin/users.php' . (isset($_POST['role_filter']) && $_POST['role_filter'] !== '' ? '?role=' . urlencode($_POST['role_filter']) : ''));
}

$roleFilter = $_GET['role'] ?? 'all';
if (!in_array($roleFilter, ['all', 'admin', 'operator', 'team', 'player'], true)) $roleFilter = 'all';

$sql = "SELECT u.*, t.name AS team_name, CONCAT(p.first_name, ' ', p.last_name) AS player_name
    FROM users u
    LEFT JOIN teams t ON u.role = 'team' AND t.id = u.entity_id
    LEFT JOIN players p ON u.role = 'player' AND p.id = u.entity_id";
$params = [];
if ($roleFilter !== 'all') { $sql .= " WHERE u.role = ?"; $params[] = $roleFilter; }
$sql .= " ORDER BY u.role ASC, u.created_at DESC, u.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$roleLabel = ['admin' => 'مدیر', 'operator' => 'اپراتور', 'team' => 'تیم', 'player' => 'بازیکن'];
$roleBadge = ['admin' => 'gold', 'operator' => 'blue', 'team' => 'green', 'player' => 'gray'];
$tabs = ['all' => 'همه کاربران', 'operator' => 'اپراتورها', 'team' => 'تیم‌ها', 'player' => 'بازیکنان', 'admin' => 'مدیران'];

page_head('مدیریت کاربران', 'admin/users.php');
?>
<h2 class="section-title"><?= icon('users',26) ?> فهرست کاربران سیستم</h2>
<p class="muted">همه حساب‌های ورود شامل مدیر، اپراتورها، تیم‌ها و بازیکنان در این صفحه مدیریت می‌شوند. رمز عبور هر کاربر برای اطلاع‌رسانی در صورت فراموشی قابل مشاهده است و مدیر می‌تواند برای هر کاربر رمز جدید بسازد یا حساب را حذف کند.</p>

<div class="toolbar">
    <div class="auth-tabs" style="max-width:640px;margin-bottom:0">
        <?php foreach ($tabs as $k => $label): ?>
            <a class="<?= $roleFilter === $k ? 'active' : '' ?>" href="<?= a('admin/users.php') ?>?role=<?= $k ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <span class="spacer"></span>
    <a class="btn btn-sm btn-primary" href="<?= a('admin/settings.php') ?>"><?= icon('add',15) ?> ساخت اپراتور جدید</a>
</div>

<div class="card neo"><div class="table-wrap"><table class="tbl">
    <thead><tr>
        <th>نام‌کاربری</th><th>نقش</th><th style="text-align:right">نام تیم / بازیکن</th><th>رمز عبور</th><th>تاریخ ساخت</th><th>اقدامات مدیر</th>
    </tr></thead>
    <tbody>
    <?php if (empty($users)): ?><tr><td colspan="6" class="muted">کاربری در این بخش یافت نشد.</td></tr><?php endif; ?>
    <?php foreach ($users as $u):
        $entityLabel = $u['role'] === 'team' ? ($u['team_name'] ?? '—')
            : ($u['role'] === 'player' ? ($u['player_name'] ?? '—') : '—');
        $isSelf = (int)$u['id'] === (int)$me['id'];
    ?>
        <tr>
            <td dir="ltr"><b><?= e($u['username']) ?></b><?= $isSelf ? ' <span class="badge gold">شما</span>' : '' ?></td>
            <td><span class="badge <?= $roleBadge[$u['role']] ?? 'gray' ?>"><?= e($roleLabel[$u['role']] ?? $u['role']) ?></span></td>
            <td style="text-align:right"><?= e($entityLabel) ?></td>
            <td dir="ltr" style="color:var(--danger)"><?= e($u['plain_pass'] ?? '(ناموجود)') ?></td>
            <td><?= $u['created_at'] ? mysql_to_jalali($u['created_at']) : '—' ?></td>
            <td>
                <form method="post" class="inline-form">
                    <?= csrf_input() ?><input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <input type="hidden" name="role_filter" value="<?= e($roleFilter) ?>">
                    <button class="btn btn-sm" type="submit" data-confirm="برای این کاربر رمز عبور جدید (۸ رقم) ساخته شود؟"><?= icon('key',14) ?> رمز جدید</button>
                </form>
                <?php if ($u['role'] === 'admin'): ?>
                    <span class="badge gray" title="حساب مدیر قابل حذف نیست">حذف غیرمجاز</span>
                <?php elseif ($isSelf): ?>
                    <span class="badge gray">حساب شما</span>
                <?php else: ?>
                    <form method="post" class="inline-form" onsubmit="return confirm('این کاربر حذف شود؟ این عمل قابل بازگشت نیست.')">
                        <?= csrf_input() ?><input type="hidden" name="action" value="delete_user">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <input type="hidden" name="role_filter" value="<?= e($roleFilter) ?>">
                        <button class="btn btn-sm btn-danger" type="submit"><?= icon('close',14) ?> حذف کاربر</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>

<p class="muted">نکات حذف: حساب مدیر و حساب فعلی شما قابل حذف نیستند. تیم یا بازیکنی که مسابقه/رویداد ثبت‌شده دارد حذف نمی‌شود تا آمار مسابقات حفظ شود. با حذف کاربر تیم، لوگوی آن تیم آزاد می‌شود.</p>
<?php page_foot(); ?>
