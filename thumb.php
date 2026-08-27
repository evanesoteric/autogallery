<?php
declare(strict_types=1);

/**
 * autogallery — serves one resized picture.
 *
 * Called as thumb.php?w=800&f=kitchen/sink.jpg
 */

define('AUTOGALLERY', true);
@ini_set('display_errors', '0');
error_reporting(E_ALL);

$config = require __DIR__ . '/config.php';
require __DIR__ . '/lib/helpers.php';
require __DIR__ . '/lib/Thumbs.php';

$rel = (string) ($_GET['f'] ?? '');
$width = (int) ($_GET['w'] ?? 0);

$galleryDir = __DIR__ . '/' . trim((string) $config['gallery_dir'], '/');
$cacheDir = __DIR__ . '/cache/thumbs';

if (!in_array($width, Thumbs::allowedWidths($config), true)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Unsupported width.';
    exit;
}

$file = Thumbs::resolve($rel, $galleryDir, (array) $config['extensions']);

if ($file === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Picture not found.';
    exit;
}

Thumbs::serve($file, $width, (int) $config['thumb_quality'], $cacheDir);
