<?php
declare(strict_types=1);

/**
 * autogallery — front controller.
 *
 * Every page request lands here. It works out which album (if any) is being
 * asked for, reads the folder tree, and renders a view.
 */

// Marks that library files are being loaded by the application, not requested
// directly. They refuse to run without it.
define('AUTOGALLERY', true);

// Never show PHP errors to visitors — a stray warning can leak server paths.
// Errors still go to the host's log. Remove these two lines while debugging.
@ini_set('display_errors', '0');
error_reporting(E_ALL);

$config = require __DIR__ . '/config.php';

require __DIR__ . '/lib/helpers.php';
require __DIR__ . '/lib/Gallery.php';
require __DIR__ . '/lib/Thumbs.php';

$pretty = (bool) ($config['pretty_urls'] ?? true);
$galleryDir = __DIR__ . '/' . trim((string) $config['gallery_dir'], '/');
$cacheDir = __DIR__ . '/cache';

$dimensions = new DimensionCache($cacheDir);
$gallery = new Gallery($galleryDir, (array) $config['extensions'], $dimensions);

/* --------------------------------------------------------------------------
   Routing
   -------------------------------------------------------------------------- */

[$route, $slug] = ag_route();

$album = null;
$status = 200;

if ($route === 'album') {
    $album = $gallery->find($slug);

    if ($album === null) {
        $route = '404';
        $status = 404;
    }
}

// The contact page only exists when there's an email to show and the page
// hasn't been switched off. The footer link follows the same rule (see layout).
$contactEnabled = !empty($config['contact_email']) && !empty($config['contact_page']);

if ($route === 'contact' && !$contactEnabled) {
    $route = '404';
    $status = 404;
}

/* --------------------------------------------------------------------------
   Render
   -------------------------------------------------------------------------- */

http_response_code($status);
header('Content-Type: text/html; charset=utf-8');

// Baseline hardening. Scripts are external files only and there are no inline
// event handlers, so script-src can stay strict; the one inline <style> block
// (the config-driven colours) is why style-src allows 'unsafe-inline'.
header(
    "Content-Security-Policy: "
    . "default-src 'self'; "
    . "img-src 'self' data:; "
    . "style-src 'self' 'unsafe-inline'; "
    . "script-src 'self'; "
    . "form-action 'self'; "
    . "base-uri 'self'; "
    . "frame-ancestors 'self'; "
    . "object-src 'none'"
);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

$view = match ($route) {
    'album' => __DIR__ . '/views/album.php',
    'gallery' => __DIR__ . '/views/gallery.php',
    'contact' => __DIR__ . '/views/contact.php',
    '404' => __DIR__ . '/views/notfound.php',
    default => __DIR__ . '/views/home.php',
};

$pageTitle = match ($route) {
    'album' => $album?->title ?? '',
    'gallery' => 'Gallery',
    'contact' => (string) $config['contact_heading'],
    '404' => 'Not found',
    default => '',
};

require __DIR__ . '/views/layout.php';

$dimensions->flush();

/**
 * Work out what was asked for.
 *
 * Accepts both pretty paths (/gallery/kitchen) and plain query strings
 * (index.php?album=kitchen), so the site still works on hosts where URL
 * rewriting is unavailable.
 *
 * @return array{0: string, 1: string} [route, slug]
 */
function ag_route(): array
{
    $albumParam = $_GET['album'] ?? null;
    if (is_string($albumParam) && trim($albumParam, '/') !== '') {
        return ['album', trim($albumParam, '/')];
    }

    $pageParam = $_GET['page'] ?? null;
    if (is_string($pageParam)) {
        if ($pageParam === 'contact') {
            return ['contact', ''];
        }
        if ($pageParam === 'gallery') {
            return ['gallery', ''];
        }
    }

    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = (string) parse_url($uri, PHP_URL_PATH);
    $path = rawurldecode($path);

    // Strip the folder the application is installed in, so it works whether
    // it sits at the domain root or at /photos/.
    $base = ag_base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }

    $path = trim($path, '/');

    // Requests that reached index.php directly without a query string.
    if ($path === '' || $path === 'index.php') {
        return ['home', ''];
    }

    $segments = array_values(array_filter(explode('/', $path), fn ($s): bool => $s !== ''));

    if ($segments[0] === 'contact') {
        return ['contact', ''];
    }

    if ($segments[0] === 'gallery') {
        $rest = array_slice($segments, 1);

        return $rest === [] ? ['gallery', ''] : ['album', implode('/', $rest)];
    }

    return ['404', ''];
}
