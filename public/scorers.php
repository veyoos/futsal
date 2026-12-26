<?php
require '../includes/init.php';
$scorers = top_scorers(50);
page_head('آقایان گل', 'public/scorers.php');
?>
<h2 class="section-title"><?= icon('star',26) ?> جدول آقایان گل</h2>
<div class="card neo">
    <?php if (empty($scorers)): ?>
        <p class="muted">هنوز گلی ثبت نشده است.</p>
    <?php else: ?>
    <div class="table-wrap"><table class="tbl">
        <thead><tr><th>#</th><th style="text-align:right">بازیکن</th><th>تیم</th><th>گل</th></tr></thead>
        <tbody>
        <?php foreach ($scorers as $i => $s): ?>
            <tr>
                <td><?= $i === 0 ? icon('trophy',20) : fa_num($i+1) ?></td>
                <td style="text-align:right">
                    <span class="team-cell">
                        <img class="team-logo" src="<?= e(a(!empty($s['photo_jersey']) ? $s['photo_jersey'] : (!empty($s['photo']) ? $s['photo'] : 'Logo.png'))) ?>" alt="">
                        <?= e($s['first_name'] . ' ' . $s['last_name']) ?>
                    </span>
                </td>
                <td><?= $s['team_name'] ? team_name_link(['id' => $s['team_id'], 'name' => $s['team_name']]) : '—' ?></td>
                <td><b><?= fa_num($s['goals']) ?></b></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<?php page_foot(); ?>
