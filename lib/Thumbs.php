<?php
declare(strict_types=1);

if (!defined('AUTOGALLERY')) {
    http_response_code(404);
    exit;
}

/**
 * autogallery — resized pictures.
 *
 * Thumbnails are made on first request and cached on disk, so a visitor never
 * downloads a 6MB photo to look at a 800px grid. Nothing is generated at
 * upload time and nothing needs rebuilding: add a picture, and its thumbnail
 * appears the first time somebody looks at it.
 */
final class Thumbs
{
    /** Width used for the cover picture on album cards. */
    public const CARD_WIDTH = 760;

    /**
     * The URL that serves a resized picture.
     *
     * @param string $rel Path relative to gallery/, e.g. "kitchen/sink.jpg"
     */
    public static function url(string $rel, int $width): string
    {
        return ag_base_path() . '/thumb.php?w=' . $width . '&f=' . rawurlencode($rel);
    }

    /**
     * Widths this installation will produce.
     *
     * Requests for any other width are refused, so nobody can fill the disk by
     * asking for thumbnails at ten thousand different sizes.
     *
     * @return int[]
     */
    public static function allowedWidths(array $config): array
    {
        $widths = [
            self::CARD_WIDTH,
            (int) ($config['thumb_width'] ?? 800),
            (int) ($config['large_width'] ?? 1800),
        ];

        return array_values(array_unique(array_filter($widths, fn (int $w): bool => $w > 0)));
    }

    /**
     * Resolve a request parameter to a real file inside the gallery.
     * Returns null for anything outside it — this is the security boundary.
     */
    public static function resolve(string $rel, string $galleryDir, array $extensions): ?string
    {
        if ($rel === '' || str_contains($rel, "\0")) {
            return null;
        }

        $root = realpath($galleryDir);
        if ($root === false) {
            return null;
        }

        $target = realpath($root . '/' . $rel);
        if ($target === false || !is_file($target)) {
            return null;
        }

        // realpath() has resolved any "..", so a simple prefix test is enough
        // to prove the file really lives under gallery/.
        if (!str_starts_with($target, rtrim($root, '/') . DIRECTORY_SEPARATOR)) {
            return null;
        }

        $ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
        if (!in_array($ext, array_map('strtolower', $extensions), true)) {
            return null;
        }

        return $target;
    }

    /**
     * Send a resized picture to the browser, generating and caching it first
     * if this is the first time anyone has asked for it at this size.
     */
    public static function serve(string $file, int $width, int $quality, string $cacheDir): void
    {
        $stat = stat($file);
        $stamp = $stat ? $stat['mtime'] . ':' . $stat['size'] : '0:0';
        $type = self::imageType($file);

        if ($type === null) {
            self::sendOriginal($file);

            return;
        }

        // Empty folders are routinely lost when a zip is extracted or a site is
        // uploaded over FTP, so make the cache directory rather than assume it.
        if (!self::ensureCacheDir($cacheDir)) {
            // Still resize — just stream it and keep no copy. Slower on every
            // request, but far better than sending a 6MB original.
            if (!self::streamResized($file, $type, $width, $quality)) {
                self::sendOriginal($file);
            }

            return;
        }

        $key = sha1($file . '|' . $stamp . '|' . $width . '|' . $quality);
        $cached = rtrim($cacheDir, '/') . '/' . $key . '.' . self::outputExtension($type);

        if (is_file($cached)) {
            self::sendFile($cached, self::mimeForExtension(pathinfo($cached, PATHINFO_EXTENSION)));

            return;
        }

        $generated = self::generate($file, $type, $width, $quality, $cached);

        if ($generated) {
            self::sendFile($cached, self::mimeForExtension(pathinfo($cached, PATHINFO_EXTENSION)));

            return;
        }

        // GD missing, image too large to process, or already small enough.
        self::sendOriginal($file);
    }

    /** Create the thumbnail cache if it isn't there. Returns false if unusable. */
    private static function ensureCacheDir(string $dir): bool
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return is_dir($dir) && is_writable($dir);
    }

    /**
     * Resize straight to the browser, keeping no copy. Used only when the
     * cache directory cannot be written to.
     */
    private static function streamResized(string $file, int $type, int $width, int $quality): bool
    {
        $image = self::buildResized($file, $type, $width);

        if ($image === null) {
            return false;
        }

        header('Content-Type: ' . self::mimeForExtension(self::outputExtension($type)));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=86400');

        $ok = self::write($image, $type, null, $quality);
        imagedestroy($image);

        return $ok;
    }

    /** Build the resized file. Returns false if we should serve the original. */
    private static function generate(string $file, int $type, int $width, int $quality, string $cached): bool
    {
        $dst = self::buildResized($file, $type, $width);

        if ($dst === null) {
            return false;
        }

        $temp = $cached . '.' . getmypid() . '.tmp';
        $ok = self::write($dst, $type, $temp, $quality);
        imagedestroy($dst);

        if (!$ok) {
            @unlink($temp);

            return false;
        }

        if (!@rename($temp, $cached)) {
            @unlink($temp);

            return false;
        }

        @chmod($cached, 0644);

        return true;
    }

    /**
     * Produce the resized GD image, or null when the original should be used
     * as-is (already small enough, too large to process, or GD unavailable).
     *
     * @return \GdImage|null
     */
    private static function buildResized(string $file, int $type, int $width)
    {
        if (!function_exists('imagecreatetruecolor')) {
            return null;
        }

        $size = @getimagesize($file);
        if ($size === false) {
            return null;
        }

        [$srcW, $srcH] = [(int) $size[0], (int) $size[1]];
        if ($srcW < 1 || $srcH < 1) {
            return null;
        }

        $orientation = self::orientation($file, $type);
        $quarterTurn = in_array($orientation, [5, 6, 7, 8], true);

        // Already small enough and the right way up: the original is the best
        // possible answer, so don't re-encode it and lose quality for nothing.
        $effectiveWidth = $quarterTurn ? $srcH : $srcW;
        if ($effectiveWidth <= $width && $orientation === 1) {
            return null;
        }

        if (!self::canAffordPixels($srcW, $srcH)) {
            return null;
        }

        $src = self::load($file, $type);
        if ($src === null) {
            return null;
        }

        if ($orientation !== 1) {
            $src = self::applyOrientation($src, $orientation);
            $srcW = imagesx($src);
            $srcH = imagesy($src);
        }

        $dstW = min($width, $srcW);
        $dstH = max(1, (int) round($srcH * ($dstW / $srcW)));

        $dst = imagecreatetruecolor($dstW, $dstH);

        // Keep transparency in formats that have it, instead of filling the
        // clear areas with black.
        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefill($dst, 0, 0, $transparent);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        imagedestroy($src);

        return $dst;
    }

    /** Refuse pictures that would exhaust the memory limit mid-request. */
    private static function canAffordPixels(int $width, int $height): bool
    {
        $limit = self::memoryLimitBytes();
        if ($limit <= 0) {
            return true; // unlimited
        }

        // Four bytes per pixel for the source, plus headroom for the copy.
        $needed = (int) ($width * $height * 4 * 1.8);

        return ($needed + memory_get_usage(true)) < $limit;
    }

    private static function memoryLimitBytes(): int
    {
        $raw = trim((string) ini_get('memory_limit'));

        if ($raw === '' || $raw === '-1') {
            return 0;
        }

        $unit = strtolower(substr($raw, -1));
        $value = (int) $raw;

        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => $value,
        };
    }

    private static function imageType(string $file): ?int
    {
        $size = @getimagesize($file);

        if ($size === false || !isset($size[2])) {
            return null;
        }

        $type = (int) $size[2];
        $supported = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];

        if (defined('IMAGETYPE_AVIF')) {
            $supported[] = IMAGETYPE_AVIF;
        }

        return in_array($type, $supported, true) ? $type : null;
    }

    private static function load(string $file, int $type)
    {
        $image = match ($type) {
            IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($file) : false,
            IMAGETYPE_PNG => function_exists('imagecreatefrompng') ? @imagecreatefrompng($file) : false,
            IMAGETYPE_GIF => function_exists('imagecreatefromgif') ? @imagecreatefromgif($file) : false,
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : false,
            default => (defined('IMAGETYPE_AVIF') && $type === IMAGETYPE_AVIF && function_exists('imagecreatefromavif'))
                ? @imagecreatefromavif($file)
                : false,
        };

        return $image === false ? null : $image;
    }

    private static function write($image, int $type, ?string $path, int $quality): bool
    {
        $quality = max(1, min(100, $quality));

        return match ($type) {
            IMAGETYPE_JPEG => @imagejpeg($image, $path, $quality),
            // PNG takes a 0-9 compression level, not a quality percentage.
            IMAGETYPE_PNG => @imagepng($image, $path, 6),
            IMAGETYPE_GIF => @imagegif($image, $path),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? @imagewebp($image, $path, $quality) : false,
            default => (defined('IMAGETYPE_AVIF') && $type === IMAGETYPE_AVIF && function_exists('imageavif'))
                ? @imageavif($image, $path, $quality)
                : false,
        };
    }

    /** EXIF orientation, or 1 when there isn't one. */
    private static function orientation(string $file, int $type): int
    {
        if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($file);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        return ($orientation >= 1 && $orientation <= 8) ? $orientation : 1;
    }

    /** Put a photo taken sideways the right way up. */
    private static function applyOrientation($image, int $orientation)
    {
        $rotate = match ($orientation) {
            3, 4 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => 0,
        };

        if ($rotate !== 0) {
            $rotated = @imagerotate($image, (float) $rotate, 0);
            if ($rotated !== false) {
                imagedestroy($image);
                $image = $rotated;
            }
        }

        if (in_array($orientation, [2, 4, 5, 7], true) && function_exists('imageflip')) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    private static function outputExtension(int $type): string
    {
        return match ($type) {
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
            default => (defined('IMAGETYPE_AVIF') && $type === IMAGETYPE_AVIF) ? 'avif' : 'jpg',
        };
    }

    private static function mimeForExtension(string $ext): string
    {
        return match (strtolower($ext)) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            default => 'image/jpeg',
        };
    }

    private static function sendOriginal(string $file): void
    {
        $ext = pathinfo($file, PATHINFO_EXTENSION);
        self::sendFile($file, self::mimeForExtension($ext));
    }

    /** Stream a file with caching headers, honouring conditional requests. */
    private static function sendFile(string $file, string $mime): void
    {
        $stat = stat($file);
        $mtime = $stat ? (int) $stat['mtime'] : time();
        $etag = '"' . sha1($file . $mtime . ($stat['size'] ?? 0)) . '"';

        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=31536000');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        header('ETag: ' . $etag);

        $sentEtag = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
        $sentTime = (string) ($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '');

        if ($sentEtag === $etag || ($sentTime !== '' && @strtotime($sentTime) >= $mtime)) {
            http_response_code(304);

            return;
        }

        if ($stat) {
            header('Content-Length: ' . $stat['size']);
        }

        readfile($file);
    }
}
