<?php
declare(strict_types=1);

if (!defined('AUTOGALLERY')) {
    http_response_code(404);
    exit;
}

/**
 * autogallery — the part that reads the folder tree.
 *
 * Everything the site knows about itself comes from here. A directory inside
 * gallery/ is an album. The files inside it are its pictures. There is no
 * database, no index to rebuild and nothing to keep in sync.
 */

final class Image
{
    public function __construct(
        public readonly string $file,   // absolute path on disk
        public readonly string $rel,    // path relative to gallery/, e.g. "kitchen/sink.jpg"
        public readonly string $alt,
        public readonly int $width,     // 0 if the dimensions could not be read
        public readonly int $height,
    ) {
    }

    /** Thumbnail dimensions for a target width, never scaled up. */
    public function scaledTo(int $targetWidth): array
    {
        if ($this->width <= 0 || $this->height <= 0) {
            return [0, 0];
        }

        if ($targetWidth <= 0 || $this->width <= $targetWidth) {
            return [$this->width, $this->height];
        }

        $height = (int) round($this->height * ($targetWidth / $this->width));

        return [$targetWidth, max(1, $height)];
    }
}

final class Album
{
    /** @param Image[] $images @param Album[] $children */
    public function __construct(
        public readonly string $slug,      // "kitchen" or "paintings/2019"
        public readonly string $dir,       // absolute path on disk
        public readonly string $relDir,    // path relative to gallery/
        public readonly string $title,
        public readonly string $description,
        public readonly int $weight,
        public array $images = [],
        public array $children = [],
    ) {
    }

    public function count(): int
    {
        return count($this->images);
    }

    public function cover(): ?Image
    {
        return $this->images[0] ?? null;
    }

    /** "gallery/kitchen" — used for the path-style headings and menu. */
    public function pathLabel(): string
    {
        return 'gallery/' . $this->slug;
    }
}

final class Gallery
{
    private string $root;
    /** @var string[] */
    private array $extensions;
    private DimensionCache $dimensions;

    /** @var Album[] */
    private array $albums = [];
    /** @var array<string, Album> slug path => album, including nested ones */
    private array $index = [];

    public function __construct(string $root, array $extensions, DimensionCache $dimensions)
    {
        $this->root = rtrim($root, '/');
        $this->extensions = array_map('strtolower', $extensions);
        $this->dimensions = $dimensions;

        if (is_dir($this->root)) {
            $this->albums = $this->scan($this->root, '', '');
        }
    }

    /** @return Album[] Top-level albums, in menu order. */
    public function albums(): array
    {
        return $this->albums;
    }

    public function isEmpty(): bool
    {
        return $this->albums === [];
    }

    /** Look up an album by its slug path. Returns null if there isn't one. */
    public function find(string $slugPath): ?Album
    {
        $slugPath = trim($slugPath, '/');

        return $this->index[$slugPath] ?? null;
    }

    public function totalAlbums(): int
    {
        return count($this->index);
    }

    /**
     * Read one directory and everything below it.
     *
     * @return Album[]
     */
    private function scan(string $dir, string $slugPrefix, string $relPrefix): array
    {
        $entries = @scandir($dir);

        if ($entries === false) {
            return [];
        }

        $albums = [];
        $usedSlugs = [];

        // Directories first, sorted the way a person would expect: by any
        // leading number, then naturally by name so "img2" precedes "img10".
        $dirs = [];
        foreach ($entries as $entry) {
            if ($this->isIgnored($entry)) {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_dir($path)) {
                $dirs[] = $entry;
            }
        }

        usort($dirs, function (string $a, string $b): int {
            $weight = ag_order_weight($a) <=> ag_order_weight($b);

            return $weight !== 0 ? $weight : strnatcasecmp($a, $b);
        });

        foreach ($dirs as $name) {
            $path = $dir . '/' . $name;

            $slug = ag_slugify($name);
            if ($slug === '' || isset($usedSlugs[$slug])) {
                // Fall back to the raw folder name when two folders would
                // otherwise share a URL, so neither one becomes unreachable.
                $slug = strtolower($name);
            }
            $usedSlugs[$slug] = true;

            $slugPath = $slugPrefix === '' ? $slug : $slugPrefix . '/' . $slug;
            $relPath = $relPrefix === '' ? $name : $relPrefix . '/' . $name;

            [$title, $description] = $this->readAbout($path, $name);

            $album = new Album(
                slug: $slugPath,
                dir: $path,
                relDir: $relPath,
                title: $title,
                description: $description,
                weight: ag_order_weight($name),
                images: $this->readImages($path, $relPath),
                children: $this->scan($path, $slugPath, $relPath),
            );

            $this->index[$slugPath] = $album;
            $albums[] = $album;
        }

        return $albums;
    }

    /**
     * Optional per-album text. Drop an "_about.txt" in the folder: the first
     * line becomes the title, anything after it becomes the description.
     *
     * @return array{0: string, 1: string}
     */
    private function readAbout(string $dir, string $folderName): array
    {
        $file = $dir . '/_about.txt';

        if (is_file($file) && is_readable($file)) {
            $raw = (string) file_get_contents($file);
            $raw = str_replace(["\r\n", "\r"], "\n", $raw);
            $parts = explode("\n", $raw, 2);

            $title = trim($parts[0]);
            $description = trim($parts[1] ?? '');

            if ($title !== '') {
                return [$title, $description];
            }
        }

        return [ag_titleize($folderName), ''];
    }

    /** @return Image[] */
    private function readImages(string $dir, string $relDir): array
    {
        $entries = @scandir($dir);

        if ($entries === false) {
            return [];
        }

        $names = [];
        foreach ($entries as $entry) {
            if ($this->isIgnored($entry)) {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_file($path) && $this->hasImageExtension($entry)) {
                $names[] = $entry;
            }
        }

        usort($names, 'strnatcasecmp');

        $images = [];
        foreach ($names as $name) {
            $path = $dir . '/' . $name;
            $rel = $relDir . '/' . $name;
            [$width, $height] = $this->dimensions->get($path, $rel);

            $images[] = new Image(
                file: $path,
                rel: $rel,
                alt: ag_alt_text($name),
                width: $width,
                height: $height,
            );
        }

        return $images;
    }

    /** Skip dotfiles, our own metadata files, and anything starting with "_". */
    private function isIgnored(string $entry): bool
    {
        return $entry === '' || $entry[0] === '.' || $entry[0] === '_';
    }

    private function hasImageExtension(string $filename): bool
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return in_array($ext, $this->extensions, true);
    }
}

/**
 * Remembers image dimensions between requests.
 *
 * Reading the header of every picture on every page load is wasteful once an
 * album gets large, so results are cached against each file's size and
 * modification time. Replace a picture and the entry invalidates itself.
 */
final class DimensionCache
{
    private string $file;
    private array $data = [];
    private bool $dirty = false;
    private bool $usable;

    public function __construct(string $cacheDir)
    {
        $this->file = rtrim($cacheDir, '/') . '/dimensions.json';
        $this->usable = is_dir($cacheDir) && is_writable($cacheDir);

        if (is_file($this->file)) {
            $decoded = json_decode((string) file_get_contents($this->file), true);
            if (is_array($decoded)) {
                $this->data = $decoded;
            }
        }
    }

    /** @return array{0: int, 1: int} */
    public function get(string $absolutePath, string $key): array
    {
        $stat = @stat($absolutePath);
        $stamp = $stat ? $stat['mtime'] . ':' . $stat['size'] : '0:0';

        if (isset($this->data[$key]) && ($this->data[$key]['stamp'] ?? null) === $stamp) {
            return [(int) $this->data[$key]['w'], (int) $this->data[$key]['h']];
        }

        $size = @getimagesize($absolutePath);
        $width = $size ? (int) $size[0] : 0;
        $height = $size ? (int) $size[1] : 0;

        // A picture taken sideways reports its dimensions before rotation.
        if ($width > 0 && $this->isRotatedQuarterTurn($absolutePath)) {
            [$width, $height] = [$height, $width];
        }

        $this->data[$key] = ['stamp' => $stamp, 'w' => $width, 'h' => $height];
        $this->dirty = true;

        return [$width, $height];
    }

    private function isRotatedQuarterTurn(string $path): bool
    {
        if (!function_exists('exif_read_data')) {
            return false;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext !== 'jpg' && $ext !== 'jpeg') {
            return false;
        }

        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        return in_array($orientation, [5, 6, 7, 8], true);
    }

    /** Written once at the end of the request, atomically. */
    public function flush(): void
    {
        if (!$this->dirty || !$this->usable) {
            return;
        }

        $json = json_encode($this->data);
        if ($json === false) {
            return;
        }

        $temp = $this->file . '.' . getmypid() . '.tmp';
        if (@file_put_contents($temp, $json, LOCK_EX) !== false) {
            @rename($temp, $this->file);
        }

        $this->dirty = false;
    }
}
