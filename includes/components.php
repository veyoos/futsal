<?php
/**
 * قطعات نمایشی مشترک (جداول، مسابقات، آمار، کارت بازیکن)
 */

/** آدرس لوگوی تیم */
function team_logo_url($team)
{
    if (!empty($team['logo_file'])) {
        return a(TEAM_LOGOS . $team['logo_file']);
    }
    if (!empty($team['logo_id'])) {
        $logo = find_row('logos', $team['logo_id']);
        if ($logo) return a(TEAM_LOGOS . $logo['filename']);
    }
    return a('Logo.png');
}

/**
 * نام تیم به‌صورت لینک قابل کلیک — با کلیک، پاپ‌آپ اطلاعات کامل تیم باز می‌شود
 * (اطلاعات از ajax/team_info.php خوانده می‌شود؛ modal در فوتر صفحه قرار دارد)
 */
function team_name_link($team)
{
    if (!$team || empty($team['id'])) {
        return e($team['name'] ?? '—');
    }
    return '<a href="#" class="team-name-link" data-team-id="' . (int)$team['id'] . '" title="مشاهده اطلاعات کامل تیم">'
        . e($team['name']) . '</a>';
}

/** بدنه پاپ‌آپ اطلاعات تیم (در فوتر همه صفحات درج می‌شود) */
function team_modal_html()
{
    return '<div class="modal-overlay" id="teamModal" aria-hidden="true">'
        . '<div class="modal-box card glass" role="dialog" aria-modal="true" aria-label="اطلاعات کامل تیم">'
        . '<button type="button" class="btn btn-sm btn-ghost modal-close" id="teamModalClose">'
        . icon('close', 16) . ' بستن</button>'
        . '<div id="teamModalContent"><p class="center muted">در حال بارگذاری...</p></div>'
        . '</div></div>';
}

/** برچسب هفته به فارسی */
function week_label($n)
{
    $ords = [1=>'اول',2=>'دوم',3=>'سوم',4=>'چهارم',5=>'پنجم',6=>'ششم',7=>'هفتم',8=>'هشتم',9=>'نهم',10=>'دهم',11=>'یازدهم',12=>'دوازدهم'];
    return 'هفته ' . ($ords[(int)$n] ?? fa_num($n));
}

/** نمایش یک جدول گروه */
function render_standings_table($group_id, $highlight_qual = true)
{
    $group = find_row('groups_tbl', $group_id);
    if (!$group) return;
    $teams = compute_standings($group_id);
    $slots = direct_slots((int)$group['size']);
    ?>
    <div class="card neo">
        <h3 class="section-title"><?= icon('group', 22) ?> گروه <?= e($group['name']) ?>
            <span class="badge gray"><?= e($group['size']) ?> تیم</span>
            <span class="badge green" style="margin-right:auto">صعود: <?= $slots ?> تیم</span>
        </h3>
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>#</th><th style="text-align:right">تیم</th>
                        <th>بازی</th><th>بُرد</th><th>مساوی</th><th>باخت</th>
                        <th>زده</th><th>خورده</th><th>تفاضل</th><th>امتیاز</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($teams as $i => $t): ?>
                    <?php $qual = $highlight_qual && $i < $slots; ?>
                    <tr class="<?= $qual ? 'qual' : '' ?>">
                        <td><?= fa_num($i + 1) ?></td>
                        <td style="text-align:right">
                            <span class="team-cell">
                                <a href="#" class="team-name-link" data-team-id="<?= (int)$t['id'] ?>" title="مشاهده اطلاعات کامل تیم"><img class="team-logo" src="<?= team_logo_url($t) ?>" alt=""></a>
                                <?= team_name_link($t) ?>
                            </span>
                        </td>
                        <td><?= fa_num($t['P']) ?></td>
                        <td><?= fa_num($t['W']) ?></td>
                        <td><?= fa_num($t['D']) ?></td>
                        <td><?= fa_num($t['L']) ?></td>
                        <td><?= fa_num($t['GF']) ?></td>
                        <td><?= fa_num($t['GA']) ?></td>
                        <td><?= fa_num($t['GD']) ?></td>
                        <td><b><?= fa_num($t['Pts']) ?></b></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($teams)): ?>
                    <tr><td colspan="10" class="muted">تیمی در این گروه ثبت نشده است.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

/** نمایش یک مسابقه (ردیف کارتی) */
function render_match_card($m)
{
    $t1 = $m['team1_id'] ? find_row('teams', $m['team1_id']) : null;
    $t2 = $m['team2_id'] ? find_row('teams', $m['team2_id']) : null;
    $stageLabel = ['group'=>'گروهی','quarterfinal'=>'یک‌چهارم نهایی','semifinal'=>'نیمه‌نهایی','thirdplace'=>'رده‌بندی','final'=>'فینال'][$m['stage']] ?? '';
    $weekLabel = $m['stage'] === 'group' && $m['week'] ? week_label($m['week']) : '';
    ?>
    <div class="card neo-sm" style="margin-bottom:12px">
        <div style="display:flex;justify-content:space-between;font-size:.8rem;color:var(--muted);margin-bottom:8px">
            <span><?= icon('flag',16) ?> <?= e($stageLabel) ?><?= $weekLabel ? ' · ' . e($weekLabel) : '' ?></span>
            <span><?= $m['match_date'] ? mysql_to_jalali($m['match_date']) : 'تاریخ؟' ?> <?= $m['match_time'] ? '· ' . substr($m['match_time'],0,5) : '' ?></span>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <div style="flex:1;text-align:left">
                <?php if ($t1): ?><a href="#" class="team-name-link" data-team-id="<?= (int)$t1['id'] ?>" title="مشاهده اطلاعات کامل تیم"><?php endif; ?>
                <img class="team-logo" src="<?= $t1?team_logo_url($t1):a('Logo.png') ?>" alt="" style="float:left;margin-left:8px">
                <?php if ($t1): ?></a><?php endif; ?>
                <div style="font-weight:700"><?= $t1 ? team_name_link($t1) : 'انتخاب نشده' ?></div>
            </div>
            <div style="font-weight:800;font-size:1.2rem;min-width:54px;text-align:center">
                <?php if ($m['status'] === 'played'): ?>
                    <?= fa_num($m['team1_score']) ?> - <?= fa_num($m['team2_score']) ?>
                <?php else: ?>
                    <span style="color:var(--muted);font-size:.8rem">؟ - ؟</span>
                <?php endif; ?>
            </div>
            <div style="flex:1;text-align:right">
                <?php if ($t2): ?><a href="#" class="team-name-link" data-team-id="<?= (int)$t2['id'] ?>" title="مشاهده اطلاعات کامل تیم"><?php endif; ?>
                <img class="team-logo" src="<?= $t2?team_logo_url($t2):a('Logo.png') ?>" alt="" style="float:right;margin-right:8px">
                <?php if ($t2): ?></a><?php endif; ?>
                <div style="font-weight:700"><?= $t2 ? team_name_link($t2) : 'انتخاب نشده' ?></div>
            </div>
        </div>
        <?php if ($m['venue']): ?>
            <div class="muted" style="font-size:.8rem;margin-top:8px"><?= icon('location',15) ?> <?= e($m['venue']) ?></div>
        <?php endif; ?>
        <?php if ($m['forfeit']): ?><div class="badge red">باخت فنی ۳-۰</div><?php endif; ?>
    </div>
    <?php
}

/** راهنمای صعود (زیر جداول) */
function render_promotion_guide()
{
    global $pdo;
    $groups = $pdo->query("SELECT * FROM groups_tbl ORDER BY sort_order, id")->fetchAll();
    ?>
    <div class="card glass">
        <h3 class="section-title"><?= icon('info', 22) ?> راهنمای وضعیت صعود</h3>
        <ul class="promo">
            <?php foreach ($groups as $g): ?>
                <li><?= icon('check',16) ?> <b>گروه <?= e($g['name']) ?> (<?= fa_num($g['size']) ?> تیمی):</b>
                    <?php if ((int)$g['size'] >= 5): ?> ۳ تیم اول صعود مستقیم
                    <?php elseif ((int)$g['size'] == 4): ?> ۲ تیم اول صعود مستقیم
                    <?php else: ?> ۱ تیم اول صعود مستقیم
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
            <li><?= icon('check',16) ?> بهترین تیم سوم گروه‌های ۴ تیمی (یک تیم) به مرحله حذفی صعود می‌کند.</li>
            <li><?= icon('trophy',16) ?> مرحله حذفی به صورت تک‌بازی برگزار می‌شود (یک‌چهارم، نیمه‌نهایی، رده‌بندی، فینال).</li>
            <li><?= icon('star',16) ?> امتیازدهی: برد ۳، مساوی ۱، باخت ۰ — اولویت تساوی: رویارویی، تفاضل، گل‌زده، کارت زرد و قرمز کمتر.</li>
        </ul>
    </div>
    <?php
}

/** کارت بازیکن (سبک کارت فوتبالی) */
function render_player_card_fc($p, $showTeam = true)
{
    $photo = (!empty($p['photo_jersey']) ? $p['photo_jersey'] : (!empty($p['photo']) ? $p['photo'] : ''));
    $photoUrl = $photo ? a($photo) : a('Logo.png');
    $team = $p['team_id'] ? find_row('teams', $p['team_id']) : null;
    $posLabel = $p['position'] === 'goalkeeper' ? 'دروازه‌بان' : 'بازیکن';
    ?>
    <div class="player-card-fc">
        <div class="pc-top">
            <div class="pc-no"><?= fa_num($p['jersey_number'] ?? '?') ?></div>
            <div class="pc-pos"><?= e($posLabel) ?></div>
        </div>
        <img class="pc-photo" src="<?= e($photoUrl) ?>" alt="<?= e($p['first_name'].' '.$p['last_name']) ?>">
        <div class="pc-name"><?= e($p['first_name'] . ' ' . $p['last_name']) ?></div>
        <?php if ($showTeam): ?>
            <div class="pc-team"><?= $team ? e($team['name']) : 'بدون تیم' ?></div>
        <?php endif; ?>
        <div class="pc-bar"></div>
    </div>
    <?php
}
