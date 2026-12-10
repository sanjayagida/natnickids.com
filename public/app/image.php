<?php
declare(strict_types=1);

const IMG_SIZES = [400, 900];

function img_url(?array $img, int $size = 900): string
{
    if (!$img) {
        return '';
    }
    $path = (string)($img['path'] ?? '');
    if ($path !== '') {
        $ext = (string)($img['ext'] ?? 'webp');
        $candidate = '/' . ltrim($path, '/') . '-' . $size . '.' . $ext;
        if (is_file(PUBLIC_DIR . $candidate)) {
            return $candidate;
        }
        // Fallback to 900 if 400 missing or vice versa
        foreach (IMG_SIZES as $s) {
            $alt = '/' . ltrim($path, '/') . '-' . $s . '.' . $ext;
            if (is_file(PUBLIC_DIR . $alt)) {
                return $alt;
            }
        }
    }
    return (string)($img['source_url'] ?? '');
}

function img_tag(?array $img, string $alt = '', string $sizes = '(min-width: 900px) 25vw, 48vw', string $class = ''): string
{
    $src = img_url($img, 400);
    $large = img_url($img, 900);
    if ($src === '' && $large === '') {
        return '<div class="img-placeholder" aria-hidden="true"><span>Book</span></div>';
    }
    $attrs = 'src="' . e($src ?: $large) . '" alt="' . e($alt) . '" loading="lazy" decoding="async"';
    if ($src !== '' && $large !== '' && $src !== $large) {
        $attrs .= ' srcset="' . e($src) . ' 400w, ' . e($large) . ' 900w" sizes="' . e($sizes) . '"';
    }
    if (!empty($img['width']) && !empty($img['height'])) {
        $attrs .= ' width="' . (int)$img['width'] . '" height="' . (int)$img['height'] . '"';
    }
    if ($class !== '') {
        $attrs .= ' class="' . e($class) . '"';
    }
    return '<img ' . $attrs . '>';
}

/**
 * Process an uploaded image into uploads/YYYY/MM/{rand}-{400,900}.webp and insert into images table.
 */
function image_save_upload(array $file): int
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed (code ' . ($file['error'] ?? -1) . ').');
    }
    $tmp = (string)$file['tmp_name'];
    $info = @getimagesize($tmp);
    if (!$info) {
        throw new RuntimeException('Invalid image file.');
    }
    [$w, $h, $type] = $info;
    if ($w * $h > 40_000_000) {
        throw new RuntimeException('Image resolution is too large.');
    }
    $img = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_PNG  => @imagecreatefrompng($tmp),
        IMAGETYPE_GIF  => @imagecreatefromgif($tmp),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        default => false,
    };
    if (!$img) {
        throw new RuntimeException('Unsupported image format (use JPG, PNG, GIF, or WebP).');
    }

    if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmp);
        $rot = match ((int)($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
        if ($rot) {
            $img = imagerotate($img, $rot, 0);
            $w = imagesx($img);
            $h = imagesy($img);
        }
    }

    $flat = imagecreatetruecolor($w, $h);
    imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
    imagecopy($flat, $img, 0, 0, 0, 0, $w, $h);
    imagedestroy($img);

    $sub = 'uploads/' . date('Y/m');
    $absDir = PUBLIC_DIR . '/' . $sub;
    if (!is_dir($absDir) && !mkdir($absDir, 0755, true) && !is_dir($absDir)) {
        imagedestroy($flat);
        throw new RuntimeException('Cannot create upload folder.');
    }
    $baseName = bin2hex(random_bytes(8));
    $relPath = $sub . '/' . $baseName;
    $ext = function_exists('imagewebp') ? 'webp' : 'jpg';

    $savedW = $w;
    $savedH = $h;
    foreach ([900, 400] as $target) {
        $scale = min(1.0, $target / max($w, $h));
        $nw = max(1, (int)round($w * $scale));
        $nh = max(1, (int)round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $flat, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $out = PUBLIC_DIR . '/' . $relPath . '-' . $target . '.' . $ext;
        if ($ext === 'webp') {
            imagewebp($dst, $out, $target === 400 ? 78 : 84);
        } else {
            imagejpeg($dst, $out, 84);
        }
        if ($target === 900) {
            $savedW = $nw;
            $savedH = $nh;
        }
        imagedestroy($dst);
    }
    imagedestroy($flat);

    db_query(
        'INSERT INTO images (path, ext, width, height) VALUES (?, ?, ?, ?)',
        [$relPath, $ext, $savedW, $savedH]
    );
    return (int)db()->lastInsertId();
}
