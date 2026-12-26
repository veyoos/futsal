<?php
/**
 * کمک‌های تصویری: آپلود، دوربین، و پردازش «لباس تیم ملی»
 * ----------------------------------------------------------------
 * توجه: تبدیل واقعی عکس با هوش مصنوعی به لباس تیم ملی نیازمند یک
 * سرویس خارجی (API) است که در محیط کاملاً محلی در دسترس نیست.
 * اینجا یک پردازش محلی مبتنی بر GD پیاده‌سازی شده که روی عکس،
 * یک پیراهن سفید با حاشیه سبز/قرمز و نشان «IRAN» می‌پوشاند
 * (جایگزین موقت — در صورت تمایل می‌توانید آن را با یک مدل AI وصله کنید).
 */

/** آپلود یک فایل تصویری و بازگرداندن مسیر نسبی */
function handle_upload($file, $destDir, $prefix = 'img')
{
    if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) return false;
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowed, true)) return false;
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime];
    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
    $name = $prefix . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $path = rtrim($destDir, '/') . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $path)) return false;
    return $path;
}

/** ذخیره تصویر دوربین (data URL) در فایل */
function data_url_to_file($dataUrl, $destDir, $prefix = 'cam')
{
    if (!preg_match('/^data:image\/(\w+);base64,/', $dataUrl, $m)) return false;
    $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
    $b64 = substr($dataUrl, strpos($dataUrl, ',') + 1);
    $bin = base64_decode($b64);
    if ($bin === false) return false;
    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
    $name = $prefix . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $path = rtrim($destDir, '/') . '/' . $name;
    file_put_contents($path, $bin);
    return $path;
}

/** پردازش لباس تیم ملی (GD) */
function process_jersey_photo($src, $dst)
{
    if (!function_exists('imagecreatefromjpeg')) {
        return copy($src, $dst);
    }
    try {
        $info = @getimagesize($src);
        if (!$info) return copy($src, $dst);
        switch ($info['mime']) {
            case 'image/jpeg': $img = imagecreatefromjpeg($src); break;
            case 'image/png':  $img = imagecreatefrompng($src); break;
            case 'image/webp': $img = imagecreatefromwebp($src); break;
            case 'image/gif':  $img = imagecreatefromgif($src); break;
            default: return copy($src, $dst);
        }
        if (!$img) return copy($src, $dst);

        $W = 600; $H = 750;
        $cv = imagecreatetruecolor($W, $H);
        $bg = imagecolorallocate($cv, 232, 238, 244);
        imagefill($cv, 0, 0, $bg);

        // برش مرکزی عکس به نسبت پرتره
        $sw = imagesx($img); $sh = imagesy($img);
        $dstRatio = $W / $H;
        if (($sw / $sh) > $dstRatio) { $nh = $sh; $nw = (int)($sh * $dstRatio); }
        else { $nw = $sw; $nh = (int)($sw / $dstRatio); }
        $sx = (int)(($sw - $nw) / 2); $sy = (int)(($sh - $nh) / 2);
        imagecopyresampled($cv, $img, 0, 0, $sx, $sy, $W, $H, $nw, $nh);

        imagealphablending($cv, true);
        $white = imagecolorallocatealpha($cv, 255, 255, 255, 22);
        $green = imagecolorallocate($cv, 31, 157, 85);
        $red   = imagecolorallocate($cv, 211, 47, 47);

        // شکل پیراهن (آرایه تختِ مختصات برای GD)
        $jersey = [150,300, 255,282, 345,282, 450,300, 515,362, 468,384, 450,720, 150,720, 132,384, 85,362];
        imagefilledpolygon($cv, $jersey, 10, $white);

        // یقه سبز
        imagefilledpolygon($cv, [255,282, 345,282, 330,320, 270,320], 4, $green);
        // نوار قرمز روی سینه
        imagefilledrectangle($cv, 285, 330, 315, 520, $red);
        // نشان IRAN
        $crest = imagecolorallocate($cv, 21, 101, 192);
        imagefilledellipse($cv, 300, 380, 64, 64, $crest);
        $wt = imagecolorallocate($cv, 255, 255, 255);
        imagefilledellipse($cv, 300, 380, 50, 50, $wt);
        $txt = imagecolorallocate($cv, 21, 101, 192);
        imagestring($cv, 4, 274, 374, 'IRAN', $txt);

        // نوار پایینی پیراهن
        imagefilledrectangle($cv, 150, 690, 450, 720, $green);

        // خروجی
        $out = preg_match('/\.png$/i', $dst) ? 'png' : 'jpg';
        if ($out === 'png') imagepng($cv, $dst); else imagejpeg($cv, $dst, 88);
        imagedestroy($cv); imagedestroy($img);
        return $dst;
    } catch (Exception $e) {
        return copy($src, $dst);
    }
}
