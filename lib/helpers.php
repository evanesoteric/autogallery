<?php
declare(strict_types=1);

if (!defined('AUTOGALLERY')) {
    http_response_code(404);
    exit;
}

/**
 * autogallery — small shared helpers.
 */

/** Escape for HTML output. Every value that reaches a template goes through this. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Turn a folder name into a URL segment.
 * "02-Old Barns" -> "old-barns"
 */
function ag_slugify(string $name): string
{
    $name = ag_strip_order_prefix($name);

    // Best-effort transliteration so "Café" becomes "cafe" rather than "caf".
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        if ($converted !== false) {
            $name = $converted;
        }
    }

    $name = strtolower($name);
    $name = preg_replace('/[^a-z0-9]+/', '-', $name) ?? '';
    $name = trim($name, '-');

    return $name;
}

/**
 * Turn a folder name into a readable title.
 * "02-old_barns" -> "Old Barns"
 */
function ag_titleize(string $name): string
{
    $name = ag_strip_order_prefix($name);
    $name = str_replace(['-', '_'], ' ', $name);
    $name = preg_replace('/\s+/', ' ', $name) ?? $name;
    $name = trim($name);

    if ($name === '') {
        return $name;
    }

    return function_exists('mb_convert_case')
        ? mb_convert_case($name, MB_CASE_TITLE, 'UTF-8')
        : ucwords($name);
}

/**
 * Remove a leading "01-" / "02_" / "3 " ordering prefix.
 *
 * The separator is required, so a folder genuinely called "3d-prints" keeps
 * its name instead of becoming "D Prints".
 */
function ag_strip_order_prefix(string $name): string
{
    if (preg_match('/^\d+[-_ ]+(.*)$/', $name, $m) && $m[1] !== '') {
        return $m[1];
    }

    return $name;
}

/** The ordering number in a folder name, or a large default so it sorts last. */
function ag_order_weight(string $name): int
{
    if (preg_match('/^(\d+)[-_ ]+(.+)$/', $name, $m)) {
        return (int) $m[1];
    }

    return PHP_INT_MAX;
}

/**
 * The URL path this application is installed at, with no trailing slash.
 * Works whether the site lives at the domain root or in a subfolder.
 */
function ag_base_path(): string
{
    static $base = null;

    if ($base !== null) {
        return $base;
    }

    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $dir = str_replace('\\', '/', dirname($script));
    $dir = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');

    // SCRIPT_NAME comes from the web server and is normally trustworthy, but
    // some CGI setups let path information leak into it. The value ends up in
    // href/src attributes, so keep it to characters that can legitimately
    // appear in an installation path — ordinary URL path segments. Anything
    // else means a misconfigured server, and an empty base (root-relative
    // URLs) is the safe fallback. Templates still escape on output; this is
    // belt and braces.
    if ($dir !== '' && preg_match('#^(/[A-Za-z0-9._~-]+)+$#', $dir) !== 1) {
        $dir = '';
    }

    $base = $dir;

    return $base;
}

/**
 * A URL for a static file shipped with the app, e.g. assets/css/main.css
 *
 * A ?v=<mtime> is appended so that when you edit the file, its URL changes and
 * browsers fetch the new version instead of a stale cached copy. This is what
 * stops an old main.css or lightbox.js lingering after an update.
 */
function ag_asset(string $path): string
{
    $rel = ltrim($path, '/');
    $url = ag_base_path() . '/' . $rel;

    $full = __DIR__ . '/../' . $rel;
    $mtime = @filemtime($full);
    if ($mtime !== false) {
        $url .= '?v=' . $mtime;
    }

    return $url;
}

/** The home page URL. */
function ag_home_url(): string
{
    return ag_base_path() . '/';
}

/** The URL for one album, given its slug path ("kitchen" or "paintings/2019"). */
function ag_album_url(string $slugPath, bool $pretty): string
{
    $parts = array_map('rawurlencode', explode('/', $slugPath));
    $encoded = implode('/', $parts);

    return $pretty
        ? ag_base_path() . '/gallery/' . $encoded
        : ag_base_path() . '/index.php?album=' . $encoded;
}

/** The URL for the gallery index. */
function ag_gallery_url(bool $pretty): string
{
    return $pretty
        ? ag_base_path() . '/gallery'
        : ag_base_path() . '/index.php?page=gallery';
}

/** The URL for the contact page. */
function ag_contact_url(bool $pretty): string
{
    return $pretty
        ? ag_base_path() . '/contact'
        : ag_base_path() . '/index.php?page=contact';
}

/**
 * Alt text derived from a filename.
 *
 * "north-window.jpg" becomes "North Window". Filenames that carry no meaning
 * ("IMG_4821.jpg", "DSC0001.JPG") get an empty alt, which tells a screen
 * reader to skip past rather than read gibberish aloud.
 */
function ag_alt_text(string $filename): string
{
    $stem = pathinfo($filename, PATHINFO_FILENAME);

    if (preg_match('/^(img|dsc|dscf|dscn|pxl|p|photo|image|screenshot)[-_ ]*\d+$/i', $stem)) {
        return '';
    }

    $title = ag_titleize($stem);

    if (preg_match_all('/\p{L}/u', $title) < 3) {
        return '';
    }

    return $title;
}

/** Human-readable "3 frames" / "1 frame". */
function ag_plural(int $count, string $singular, string $plural): string
{
    return $count . ' ' . ($count === 1 ? $singular : $plural);
}
