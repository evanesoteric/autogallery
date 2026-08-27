# autogallery

An automated gallery engine, in PHP.

Make a folder. Put pictures in it. The folder becomes a page, a menu entry, and
a masonry grid of those pictures.

```
gallery/kitchen/     ->  yoursite.com/gallery/kitchen
gallery/buildings/   ->  yoursite.com/gallery/buildings
gallery/paintings/   ->  yoursite.com/gallery/paintings
```

No database. No build step. No admin login. No dependencies to install. Upload
a folder over FTP or drop it in your host's file manager, and the page exists on
the next request.

PHP, JavaScript and CSS. Nothing else.

---

## Install

1. Upload everything to your web space.
2. Open `yoursite.com/check.php` in a browser.

That second step is the whole installation guide. It checks your PHP version,
whether image resizing is available, whether the cache folder can be written to,
and how many pictures it can find — and tells you in plain language what to do
about anything that's wrong. Delete `check.php` once it's happy.

Then put your pictures in:

```
gallery/
  kitchen/
    before.jpg
    after.jpg
  buildings/
    town-hall.jpg
```

That's it. Reload the site.

**If your album links lead to "Not Found" pages,** your host doesn't allow URL
rewriting. Open `config.php` and set `'pretty_urls' => false`. Addresses become
`index.php?album=kitchen` instead of `gallery/kitchen`, and everything works.

---

## Permissions

A helper script sets safe, least-privilege permissions: your code and pictures
read-only, and only `cache/` (where thumbnails are written) writable. Run it once
after uploading, over SSH:

```sh
./set-permissions.sh
```

If the site can't save thumbnails afterwards, `cache/` needs to belong to your
web server's user. Set that too:

```sh
sudo ./set-permissions.sh -u www-data -g www-data
```

(`www-data` on Debian/Ubuntu; `apache` or `nginx` on RHEL/Fedora; often your own
login name on shared hosting, where you can skip `-u` entirely.) Add `-n` to
preview the changes without making them, and `-h` for full help. No SSH access?
Most of what it does you can do in your FTP client or file manager: set folders
to 755 and files to 644, then set the `cache` folder to 775.

---

## Everything you can change is in `config.php`

It's commented line by line. The parts you're most likely to want:

```php
'logo_text'    => 'autogallery',                  // the wordmark, top-left
'logo_tagline' => 'an automated gallery engine',  // the small line under it
'logo_image'   => '',                             // a path here uses an image instead

'accent' => '#1f4a7a',   // links, focus rings, the active menu underline
'paper'  => '#e8e9e9',   // page background
'ink'    => '#15181b',   // text

'thumb_width'   => 800,   // thumbnail size in the grid
'large_width'   => 1800,  // size shown when a visitor clicks; 0 = the original
'contact_email' => '',
```

Those three colours drive **everything**. Rules, dimmed text, card surfaces and
shadows are all mixed from them in CSS, so changing `accent` to `#7a1f4a`
re-tones the entire site without touching a stylesheet.

---

## How folders become pages

**Naming.** `gallery/old-barns/` becomes `/gallery/old-barns`, titled
"Old Barns". Hyphens and underscores become spaces.

**Ordering.** Menu order is alphabetical by default. To control it, put a number
in front of the folder name:

```
gallery/01-kitchen/
gallery/02-buildings/
gallery/03-paintings/
```

The number sets the order and is **stripped from the address** — `01-kitchen`
still lives at `/gallery/kitchen`. Rename folders freely; nothing needs
rebuilding.

A folder genuinely called `3d-prints` keeps its name, because the number only
counts as an ordering prefix when a dash, underscore or space follows it.

**Nesting works.** `gallery/paintings/2019/` becomes `/gallery/paintings/2019`,
and the parent album lists it at the bottom. Only top-level albums go in the
main menu, to keep it navigable.

**Ignored.** Anything starting with `.` or `_`, and any file that isn't a
`.jpg`, `.jpeg`, `.png`, `.gif`, `.webp` or `.avif`.

**Order within an album.** Filename order, but numerically aware, so `img2.jpg`
comes before `img10.jpg` rather than after it.

---

## Writing about an album

Optional. Put a file called `_about.txt` inside the folder:

```
The Kitchen

Eight months, two contractors, and one load-bearing surprise.
```

The first line becomes the album's title. Everything after it appears above the
pictures. Leave the file out and the folder name is used.

---

## Pictures

Thumbnails are made the first time somebody looks at an album and cached on
disk, so you can upload straight off a camera or phone without thinking about
it. Nothing is generated at upload time and nothing needs rebuilding.

- Pictures are **never enlarged**. Ask for a size bigger than the original and
  you get the original, untouched.
- Photographs taken sideways are turned the right way up, using the orientation
  the camera recorded.
- Every `<img>` carries its real width and height, so the page doesn't jump
  around while it loads, and everything below the fold loads lazily.
- If the cache folder can't be written to, the site still resizes — it just
  can't keep a copy, so it's slower. `check.php` will tell you.

**Alt text** is derived from the filename, so `north-window.jpg` becomes
"North Window". Filenames that carry no meaning — `IMG_4821.jpg`,
`DSC0001.JPG` — get an empty alt instead, which tells a screen reader to skip
past rather than read gibberish aloud. If the pictures matter, name the files.

The grid is CSS columns: no JavaScript, no layout thrash. The one trade-off is
reading order — pictures flow down each column rather than across rows. True
left-to-right masonry needs JavaScript, and for a wall of pictures it isn't
worth it.

---

## Contact

There's no form and no server-side mail — just your email address, shown as a
link. Put it in `config.php`:

```php
'contact_email' => 'hello@example.com',
```

That one line does two things: it adds a `mailto:` link to the footer of every
page, and it adds a small **Contact** page to the menu. Leave it blank and both
disappear.

If you want the footer link but not the separate page:

```php
'contact_page' => false,
```

The contact page can also show a phone number and postal address, if you fill
those in — they're optional and appear under the email.

---

## Security

The app has a deliberately small attack surface — three request parameters and
no database, login, uploads, or user accounts. What protects it:

**The image endpoint (`thumb.php`) is the one place that touches the
filesystem with user input.** The requested path is canonicalised with
`realpath()` and must land inside `gallery/`, so `../`, encoded traversal,
null bytes, and `php://`/`file://` wrappers all get a 404. Only the file
extensions in your config are served, and only the exact thumbnail widths your
config uses will generate a file — nobody can fill your disk by requesting ten
thousand sizes.

**Output is escaped everywhere.** Every value that reaches a page — album
titles, descriptions from `_about.txt`, folder names — is HTML-escaped on the
way out, so a folder called `<script>...` becomes inert text. Album slugs are
reduced to `a-z 0-9 -`, and URLs are percent-encoded.

**Response headers are locked down.** HTML pages carry a Content-Security-Policy
(scripts run only from your own domain; no inline scripts), plus
`X-Content-Type-Options: nosniff`, `X-Frame-Options`, and a referrer policy.
Images are served with `nosniff` so a mislabelled file can't be sniffed as
something executable.

**Internal files can't be reached.** `config.php` and the `lib/` classes refuse
to run unless loaded by the app, and `.htaccess` denies them directly too (with
nginx equivalents noted in the file). PHP errors are kept out of responses so
paths don't leak; they still go to your host's log.

**Decompression bombs are refused** — an image whose pixel dimensions would
exhaust the memory limit is rejected before it's decoded.

There's no `eval`, `system`, `unserialize`, or dynamic file inclusion anywhere
in the code.

Note that `_about.txt` files are readable directly on servers without the
`.htaccess` rules (e.g. plain nginx). That's harmless — they contain only the
album title and description, which are already shown on the page — but the
`.htaccess` and the nginx snippet block them anyway for tidiness.

---

## Requirements

- PHP 8.0 or newer
- The `gd` extension for resizing (without it, visitors download full-size
  photographs — it works, but it's slow)
- The `exif` extension to rotate sideways photographs (optional)
- Apache or LiteSpeed for tidy addresses; anything else works with
  `'pretty_urls' => false`

The stylesheet uses `color-mix()` and `aspect-ratio`, which need a browser from
2023 or later. Without JavaScript, every thumbnail is still a plain link to the
full picture — the gallery works, it just opens pictures in a new page.

---

## Local testing with Podman

A `Containerfile` builds a self-contained Apache + PHP 8.3 environment (with
`gd` and `exif`) so you can run the site locally exactly as it'll run on a host.

```sh
./podman-run.sh
```

That builds the image on first run and serves the current folder at
<http://localhost:8080>. Edit files and refresh — your working directory is
mounted live. Pass a different port with `./podman-run.sh 9000`, or force a
rebuild with `./podman-run.sh --build`.

To do it by hand instead:

```sh
podman build -t autogallery-php .
podman run --rm -p 8080:80 -v "$(pwd):/var/www/html:z" --userns=keep-id autogallery-php
```

Two things differ from Docker, both handled by the script:

- **Port.** Rootless Podman can't bind port 80, so map a high host port
  (`-p 8080:80`) rather than using `--network=host`. If you run rootful (`sudo`)
  and want host networking, `--network=host` still works.
- **File ownership.** `--userns=keep-id` maps your host user into the container
  so files the app writes to `cache/` stay owned by you, not a high subuid. The
  `:z` on the volume relabels it for SELinux (Fedora/RHEL) and is harmless
  elsewhere.

The Containerfile is a plain OCI build, so `docker build` / `docker run` still
work on it too if you ever switch back.

---

## Layout

```
config.php        every setting, heavily commented
index.php         works out which page was asked for and renders it
thumb.php         serves one resized picture
check.php         installation diagnostics — delete when done
.htaccess         tidy addresses

lib/
  helpers.php     escaping, slugs, titles, URLs
  Gallery.php     reads the folder tree into albums
  Thumbs.php      resizing and caching
  Contact.php     the message form

views/            one file per page, plus the shared layout
assets/           one stylesheet, one lightbox
gallery/          your folders of pictures
cache/thumbs/     generated automatically
```

The sample albums in `gallery/` are placeholder gradients, not photographs.
Delete them.

---

## Removing autogallery's demo content

```sh
rm -rf gallery/kitchen gallery/paintings gallery/03-buildings
rm check.php
```
