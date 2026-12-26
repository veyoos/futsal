<?php
/**
 * کمک‌های تصویری: آپلود، دوربین، و تبدیل عکس بازیکن به «لباس تیم ملی»
 * با یک سرویس هوش مصنوعی خارجی (تصویربه‌تصویر)
 * ----------------------------------------------------------------
 * تنظیمات سرویس از پنل مدیر انجام می‌شود (جدول settings):
 *   ai_provider : openai | replicate | stability | huggingface | custom
 *   ai_api_url  : آدرس endpoint (خالی = پیش‌فرضِ همان سرویس)
 *   ai_api_key  : کلید API سرویس
 *   ai_model    : نام مدل (خالی = پیش‌فرضِ همان سرویس)
 *
 * اگر سرویس تنظیم نشده باشد، در دسترس نباشد یا خطایی رخ دهد،
 * «همان عکس اصلی کاربر» به‌عنوان نسخه نهایی استفاده می‌شود
 * (fallback) تا ثبت‌نام بازیکن هرگز به‌خاطر سرویس خارجی متوقف نشود.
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

/** پرامپت تبدیل به لباس تیم ملی ایران */
function ai_jersey_prompt()
{
    return 'Transform the person in this photo into a professional studio portrait '
        . 'wearing the official white Iran national football (soccer) team jersey '
        . 'with green and red trim and the IRAN crest on the chest. '
        . 'Keep the exact same face, identity, hairstyle and skin tone. '
        . 'Head-and-shoulders portrait, realistic photo, high quality, '
        . 'plain light studio background, same pose and framing as the original photo.';
}

/** درخواست HTTP POST — $body آرایه = multipart (cURL)، رشته = بدنه خام */
function ai_http_post($url, $headers, $body, $timeout = 120)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        $out = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($out === false) return [0, '', $err ?: 'cURL error'];
        return [$code, $out, ''];
    }
    if (is_array($body)) return [0, '', 'cURL extension is required for multipart upload'];
    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => implode("\r\n", $headers),
            'content' => (string)$body,
            'timeout' => $timeout,
            'ignore_errors' => true,
        ],
    ]);
    $out = @file_get_contents($url, false, $ctx);
    if ($out === false) return [0, '', 'stream request failed'];
    $code = 0;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $mm)) {
        $code = (int)$mm[1];
    }
    return [$code, $out, ''];
}

/** درخواست HTTP GET */
function ai_http_get($url, $headers, $timeout = 60)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        $out = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($out === false) return [0, '', $err ?: 'cURL error'];
        return [$code, $out, ''];
    }
    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => implode("\r\n", $headers),
            'timeout' => $timeout,
            'ignore_errors' => true,
            'follow_location' => 1,
        ],
    ]);
    $out = @file_get_contents($url, false, $ctx);
    if ($out === false) return [0, '', 'stream request failed'];
    return [200, $out, ''];
}

/** دانلود یک فایل تصویری از URL و ذخیره در $dst (با اعتبارسنجی تصویر) */
function ai_download_file($url, $dst)
{
    [$code, $bin, $err] = ai_http_get($url, ['Accept: image/*'], 60);
    if ($err !== '' || $bin === '' || @getimagesizefromstring($bin) === false) return false;
    return file_put_contents($dst, $bin) !== false;
}

/** ذخیره بایت‌های تصویر در $dst (با اعتبارسنجی تصویر) */
function ai_save_bytes($bin, $dst)
{
    if ($bin === '' || @getimagesizefromstring($bin) === false) return false;
    return file_put_contents($dst, $bin) !== false;
}

/** ذخیره رشته base64 تصویر در $dst */
function ai_save_base64($b64, $dst)
{
    $b64 = preg_replace('/\s+/', '', (string)$b64);
    if (strpos($b64, 'data:') === 0) {
        $b64 = substr($b64, strpos($b64, ',') + 1);
    }
    $bin = base64_decode($b64, true);
    if ($bin === false || $bin === '') return false;
    return ai_save_bytes($bin, $dst);
}

/**
 * استخراج تصویر از پاسخ JSON سرویس‌های مختلف و ذخیره در $dst.
 * قالب‌های پشتیبانی‌شده: OpenAI ‏(data[0].b64_json|url)،
 * Stability ‏(artifacts[0].base64)، Replicate ‏(output)،
 * و قالب‌های رایج custom ‏(image / image_base64 / result / url).
 */
function ai_save_from_data($data, $dst)
{
    if (!is_array($data)) return false;
    if (isset($data['error'])) return false;

    $candidates = [];
    if (isset($data['data'][0]['b64_json'])) $candidates[] = $data['data'][0]['b64_json'];
    if (isset($data['data'][0]['url'])) $candidates[] = $data['data'][0]['url'];
    if (isset($data['artifacts'][0]['base64'])) $candidates[] = $data['artifacts'][0]['base64'];
    if (isset($data['output'])) {
        if (is_array($data['output'])) {
            foreach ($data['output'] as $o) $candidates[] = $o;
        } else {
            $candidates[] = $data['output'];
        }
    }
    foreach (['image_base64', 'image', 'result', 'url'] as $k) {
        if (isset($data[$k])) $candidates[] = $data[$k];
    }

    foreach ($candidates as $c) {
        if (!is_string($c) || $c === '') continue;
        if (preg_match('#^https?://#i', $c)) {
            if (ai_download_file($c, $dst)) return true;
        } elseif (strlen($c) > 200) {
            if (ai_save_base64($c, $dst)) return true;
        }
    }
    return false;
}

/** تلاش برای تبدیل عکس با سرویس هوش مصنوعی — در صورت موفقیت true */
function ai_convert_image($src, $dst)
{
    @set_time_limit(240);
    if (!file_exists($src)) return false;

    $provider = trim((string)(function_exists('get_setting') ? get_setting('ai_provider', 'openai') : 'openai')) ?: 'openai';
    $url      = trim((string)(function_exists('get_setting') ? get_setting('ai_api_url', '') : ''));
    $key      = trim((string)(function_exists('get_setting') ? get_setting('ai_api_key', '') : ''));
    $model    = trim((string)(function_exists('get_setting') ? get_setting('ai_model', '') : ''));
    $prompt   = ai_jersey_prompt();

    $info = @getimagesize($src);
    $mime = $info['mime'] ?? 'image/jpeg';

    try {
        switch ($provider) {
            case 'openai': {
                if ($key === '' || !function_exists('curl_init')) return false;
                $endpoint = $url ?: 'https://api.openai.com/v1/images/edits';
                $fields = [
                    'image'  => new CURLFile($src, $mime, basename($src)),
                    'prompt' => $prompt,
                    'model'  => $model ?: 'gpt-image-1',
                    'size'   => '1024x1024',
                ];
                [$code, $body, $err] = ai_http_post($endpoint, [
                    'Authorization: Bearer ' . $key,
                    'Accept: application/json',
                ], $fields, 180);
                if ($err !== '' || $code >= 400) return false;
                $data = json_decode($body, true);
                return is_array($data) && ai_save_from_data($data, $dst);
            }

            case 'stability': {
                if ($key === '' || !function_exists('curl_init')) return false;
                $endpoint = $url ?: 'https://api.stability.ai/v1/generation/stable-diffusion-xl-1024-v1_0/image-to-image';
                $fields = [
                    'init_image'            => new CURLFile($src, $mime, basename($src)),
                    'init_image_mode'       => 'image-to-image',
                    'image_strength'        => '0.35',
                    'text_prompts[0][text]'   => $prompt,
                    'text_prompts[0][weight]' => '1',
                    'accept'                => 'application/json',
                ];
                [$code, $body, $err] = ai_http_post($endpoint, [
                    'Authorization: Bearer ' . $key,
                    'Accept: application/json',
                ], $fields, 180);
                if ($err !== '' || $code >= 400) return false;
                $data = json_decode($body, true);
                return is_array($data) && ai_save_from_data($data, $dst);
            }

            case 'replicate': {
                if ($key === '') return false;
                $endpoint = $url;
                if ($endpoint === '' && strpos($model, '/') !== false) {
                    $endpoint = 'https://api.replicate.com/v1/models/' . $model . '/predictions';
                }
                if ($endpoint === '') return false;
                $dataUri = 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($src));
                $payload = json_encode(['input' => ['image' => $dataUri, 'prompt' => $prompt]]);
                $headers = [
                    'Authorization: Token ' . $key,
                    'Content-Type: application/json',
                    'Prefer: wait',
                ];
                [$code, $body, $err] = ai_http_post($endpoint, $headers, $payload, 180);
                if ($err !== '' || $code >= 400) return false;
                $data = json_decode($body, true);
                if (!is_array($data)) return false;
                if (ai_save_from_data($data, $dst)) return true;
                // در حال اجرا بودن → polling تا آماده‌شدن خروجی
                $status = $data['status'] ?? '';
                $pollUrl = $data['urls']['get'] ?? '';
                if (in_array($status, ['starting', 'processing'], true) && $pollUrl) {
                    for ($i = 0; $i < 40; $i++) {
                        sleep(3);
                        [$c2, $b2, $e2] = ai_http_get($pollUrl, ['Authorization: Token ' . $key], 60);
                        if ($e2 !== '' || $c2 >= 400) continue;
                        $d2 = json_decode($b2, true);
                        if (!is_array($d2)) continue;
                        if (ai_save_from_data($d2, $dst)) return true;
                        if (in_array($d2['status'] ?? '', ['failed', 'error', 'canceled'], true)) return false;
                    }
                }
                return false;
            }

            case 'huggingface': {
                $endpoint = $url ?: 'https://api-inference.huggingface.co/models/' . ($model ?: 'timbrooks/instruct-pix2pix');
                $payload = json_encode([
                    'inputs' => base64_encode((string)file_get_contents($src)),
                    'parameters' => ['prompt' => $prompt],
                ]);
                $headers = ['Content-Type: application/json', 'Accept: image/png'];
                if ($key !== '') $headers[] = 'Authorization: Bearer ' . $key;
                [$code, $body, $err] = ai_http_post($endpoint, $headers, $payload, 180);
                if ($err !== '' || $code >= 400 || $body === '') return false;
                if (@getimagesizefromstring($body) !== false) return ai_save_bytes($body, $dst);
                $data = json_decode($body, true);
                if (is_array($data)) {
                    if (isset($data[0]) && is_array($data[0])) $data = $data[0];
                    return ai_save_from_data($data, $dst);
                }
                return false;
            }

            case 'custom':
            default: {
                if ($url === '') return false;
                $dataUri = 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($src));
                $payload = json_encode([
                    'model'        => $model,
                    'prompt'       => $prompt,
                    'image'        => $dataUri,
                    'image_base64' => base64_encode((string)file_get_contents($src)),
                ]);
                $headers = ['Content-Type: application/json', 'Accept: application/json'];
                if ($key !== '') $headers[] = 'Authorization: Bearer ' . $key;
                [$code, $body, $err] = ai_http_post($url, $headers, $payload, 180);
                if ($err !== '' || $code >= 400 || $body === '') return false;
                if (@getimagesizefromstring($body) !== false) return ai_save_bytes($body, $dst);
                $data = json_decode($body, true);
                return is_array($data) && ai_save_from_data($data, $dst);
            }
        }
    } catch (Throwable $e) {
        error_log('AI jersey conversion failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * تبدیل عکس به نسخه «لباس تیم ملی»:
 * ابتدا تلاش با سرویس هوش مصنوعی خارجی؛ در صورت هرگونه مشکل
 * (تنظیم نبودن سرویس، قطع ارتباط، خطای API) همان عکس اصلی کاربر قرار می‌گیرد.
 */
function process_jersey_photo($src, $dst)
{
    if (ai_convert_image($src, $dst) && file_exists($dst)) {
        return $dst;
    }
    // fallback: عکس اصلی خود کاربر
    if (file_exists($dst)) @unlink($dst);
    return copy($src, $dst) ? $dst : $src;
}
