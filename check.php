<?php
declare(strict_types=1);

/**
 * autogallery — installation check.
 *
 * Open this in a browser if something isn't working. It reports what's wrong
 * in plain language. Delete this file once the site is running.
 */

define('AUTOGALLERY', true);

$config = require __DIR__ . '/config.php';
require __DIR__ . '/lib/helpers.php';

$galleryDir = __DIR__ . '/' . trim((string) $config['gallery_dir'], '/');
$cacheDir = __DIR__ . '/cache';
$thumbDir = $cacheDir . '/thumbs';

$checks = [];

/* PHP version ---------------------------------------------------------- */
$checks[] = [
    'ok' => PHP_VERSION_ID >= 80000,
    'name' => 'PHP version',
    'detail' => 'You are running PHP ' . PHP_VERSION . '.',
    'fix' => 'autogallery needs PHP 8.0 or newer. Most hosts let you switch '
        . 'version in the control panel.',
];

/* GD ------------------------------------------------------------------- */
$hasGd = function_exists('imagecreatetruecolor');
$checks[] = [
    'ok' => $hasGd,
    'name' => 'Image resizing (GD)',
    'detail' => $hasGd
        ? 'Available. Pictures will be resized for fast loading.'
        : 'Not available.',
    'fix' => 'Without GD, visitors download full-size photographs, which is '
        . 'slow. Ask your host to enable the PHP "gd" extension.',
];

/* EXIF ----------------------------------------------------------------- */
$hasExif = function_exists('exif_read_data');
$checks[] = [
    'ok' => $hasExif,
    'name' => 'Photo rotation (EXIF)',
    'detail' => $hasExif
        ? 'Available. Photographs taken sideways will be turned the right way up.'
        : 'Not available.',
    'fix' => 'Without this, some phone photographs may appear on their side. '
        . 'Ask your host to enable the PHP "exif" extension.',
];

/* Gallery folder ------------------------------------------------------- */
$galleryExists = is_dir($galleryDir);
$checks[] = [
    'ok' => $galleryExists,
    'name' => 'Gallery folder',
    'detail' => $galleryExists
        ? 'Found at ' . htmlspecialchars($galleryDir) . '.'
        : 'Missing: ' . htmlspecialchars($galleryDir),
    'fix' => 'Create a folder called "' . htmlspecialchars((string) $config['gallery_dir'])
        . '" next to index.php, then put your album folders inside it.',
];

/* Cache ---------------------------------------------------------------- */
if (!is_dir($thumbDir)) {
    @mkdir($thumbDir, 0755, true);
}
$cacheWritable = is_dir($thumbDir) && is_writable($thumbDir);
$checks[] = [
    'ok' => $cacheWritable,
    'name' => 'Thumbnail cache',
    'detail' => $cacheWritable
        ? 'Writable. Resized pictures will be stored and reused.'
        : 'Not writable: ' . htmlspecialchars($thumbDir),
    'fix' => 'The site still works, but it re-shrinks every picture on every '
        . 'visit, which is slow. Set the "cache" folder to permission 755 '
        . '(or 775) in your FTP client or file manager.',
];

/* Albums found --------------------------------------------------------- */
$albumCount = 0;
$imageCount = 0;
if ($galleryExists) {
    $extensions = array_map('strtolower', (array) $config['extensions']);
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($galleryDir, FilesystemIterator::SKIP_DOTS)
    );
    $seenDirs = [];
    foreach ($iterator as $item) {
        /** @var SplFileInfo $item */
        if ($item->isFile()) {
            $ext = strtolower($item->getExtension());
            if (in_array($ext, $extensions, true)) {
                $imageCount++;
                $seenDirs[$item->getPath()] = true;
            }
        }
    }
    $albumCount = count($seenDirs);
}

$checks[] = [
    'ok' => $imageCount > 0,
    'name' => 'Pictures found',
    'detail' => $imageCount . ' picture' . ($imageCount === 1 ? '' : 's')
        . ' across ' . $albumCount . ' folder' . ($albumCount === 1 ? '' : 's') . '.',
    'fix' => 'Put some pictures inside a folder in "'
        . htmlspecialchars((string) $config['gallery_dir'])
        . '". Files must end in ' . htmlspecialchars(implode(', ', (array) $config['extensions'])) . '.',
];

/* Pretty URLs ---------------------------------------------------------- */
$rewriteLikely = function_exists('apache_get_modules')
    ? in_array('mod_rewrite', apache_get_modules(), true)
    : null;

$checks[] = [
    'ok' => true,
    'name' => 'Address style',
    'detail' => !empty($config['pretty_urls'])
        ? 'Set to tidy addresses like /gallery/kitchen.'
        : 'Set to plain addresses like /index.php?album=kitchen.',
    'fix' => 'If your album links lead to "Not Found" pages, open config.php '
        . "and set 'pretty_urls' => false. That works on every host.",
];

$failures = count(array_filter($checks, fn (array $c): bool => !$c['ok']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>autogallery — installation check</title>
<link rel="stylesheet" href="<?= e(ag_asset('assets/css/main.css')) ?>">
<style>
:root {
  --accent: <?= e((string) $config['accent']) ?>;
  --paper: <?= e((string) $config['paper']) ?>;
  --ink: <?= e((string) $config['ink']) ?>;
}
.check-list { list-style: none; margin: 0; padding: 0; max-width: 44rem; }
.check {
  padding: var(--s3) 0;
  border-top: 1px solid var(--rule);
  display: grid;
  grid-template-columns: 1.75rem 1fr;
  gap: var(--s2);
  align-items: start;
}
.check-mark { font-size: 1.1rem; line-height: 1.3; }
.check-mark--ok { color: var(--accent); }
.check-mark--bad { color: #b3261e; }
.check-name { font-weight: 700; letter-spacing: -0.02em; }
.check-detail { margin: 0.3rem 0 0; color: var(--dim); font-size: var(--step--1); }
.check-fix {
  margin: var(--s2) 0 0;
  padding: var(--s2);
  background: var(--sunk);
  border-left: 3px solid var(--accent);
  font-size: var(--step--1);
  line-height: 1.6;
}
</style>
</head>
<body>
<main id="main" class="wrap">
  <header class="page-head">
    <h1 class="page-title">Installation check</h1>
    <p class="page-lede">
      <?= $failures === 0
          ? 'Everything looks right. You can delete check.php now.'
          : $failures . ' thing' . ($failures === 1 ? '' : 's') . ' need attention. Each one below tells you what to do.' ?>
    </p>
  </header>

  <ul class="check-list">
    <?php foreach ($checks as $check): ?>
      <li class="check">
        <span class="check-mark <?= $check['ok'] ? 'check-mark--ok' : 'check-mark--bad' ?>"
              aria-hidden="true"><?= $check['ok'] ? '&#10003;' : '&#10007;' ?></span>
        <span>
          <span class="check-name"><?= e($check['name']) ?></span>
          <span class="visually-hidden"><?= $check['ok'] ? ' — passed' : ' — needs attention' ?></span>
          <p class="check-detail"><?= $check['detail'] ?></p>
          <?php if (!$check['ok']): ?>
            <p class="check-fix"><?= $check['fix'] ?></p>
          <?php endif; ?>
        </span>
      </li>
    <?php endforeach; ?>
  </ul>

  <p class="check-detail" style="margin-top: var(--s4)">
    <a href="<?= e(ag_home_url()) ?>">Go to the site</a>
  </p>
</main>
</body>
</html>
