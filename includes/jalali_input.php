<?php
/** فیلدهای انتخاب تاریخ شمسی (سال/ماه/روز) — خروجی: j_y, j_m, j_d */
function jalali_date_fields($mysqlDate = null, $prefix = 'j')
{
    if ($mysqlDate) {
        $p = explode('-', substr($mysqlDate, 0, 10));
        $j = gregorian_to_jalali((int)$p[0], (int)$p[1], (int)$p[2]);
    } else {
        $j = gregorian_to_jalali((int)date('Y'), (int)date('n'), (int)date('j'));
    }
    $cy = (int)$j[0]; $cm = (int)$j[1]; $cd = (int)$j[2];
    $yearNow = $cy;
    echo '<div class="inline">';
    echo '<select class="select" name="' . $prefix . '_y" style="width:110px" required>';
    for ($y = $yearNow - 2; $y <= $yearNow + 3; $y++) {
        $sel = $y === $cy ? 'selected' : '';
        echo '<option value="' . $y . '" ' . $sel . '>' . fa_num($y) . '</option>';
    }
    echo '</select><small>سال</small>';
    echo '<select class="select" name="' . $prefix . '_m" style="width:130px" required>';
    for ($m = 1; $m <= 12; $m++) {
        $sel = $m === $cm ? 'selected' : '';
        echo '<option value="' . $m . '" ' . $sel . '>' . jalali_month_name($m) . '</option>';
    }
    echo '</select><small>ماه</small>';
    echo '<select class="select" name="' . $prefix . '_d" style="width:90px" required>';
    for ($d = 1; $d <= 31; $d++) {
        $sel = $d === $cd ? 'selected' : '';
        echo '<option value="' . $d . '" ' . $sel . '>' . fa_num($d) . '</option>';
    }
    echo '</select><small>روز</small></div>';
}

/** خواندن تاریخ شمسی از POST و تبدیل به MySQL */
function posted_jalali_to_mysql($prefix = 'j')
{
    $jy = (int)($_POST[$prefix . '_y'] ?? 0);
    $jm = (int)($_POST[$prefix . '_m'] ?? 0);
    $jd = (int)($_POST[$prefix . '_d'] ?? 0);
    return jalali_to_mysql($jy, $jm, $jd);
}
