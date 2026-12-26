<?php
/**
 * کمک‌های تصویری: آپلود عکس و ذخیره عکس دوربین (سلفی)
 * عکس بازیکن عیناً همان‌طور که کاربر ارسال می‌کند در سایت نمایش داده می‌شود.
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
