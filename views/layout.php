<?php
/**
 * autogallery — page shell.
 *
 * @var array  $config
 * @var Gallery $gallery
 * @var Album|null $album
 * @var bool   $pretty
 * @var string $route
 * @var string $pageTitle
 * @var string $view
 */

$title = $pageTitle !== ''
    ? $pageTitle . ' — ' . $config['site_title']
    : (string) $config['site_title'];

$currentSlug = ($route === 'album' && $album !== null) ? $album->slug : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e((string) $config['site_description']) ?>">
<link rel="stylesheet" href="<?= e(ag_asset('assets/css/main.css')) ?>">
<style>
:root {
  --accent: <?= e((string) $config['accent']) ?>;
  --paper: <?= e((string) $config['paper']) ?>;
  --ink: <?= e((string) $config['ink']) ?>;
}
</style>
</head>
<body>

<a class="skip" href="#main">Skip to the pictures</a>

<header class="masthead">
  <a class="wordmark" href="<?= e(ag_home_url()) ?>">
    <?php if (!empty($config['logo_image'])): ?>
      <img class="wordmark-image" src="<?= e(ag_asset((string) $config['logo_image'])) ?>"
           alt="<?= e((string) $config['logo_text']) ?>">
    <?php else: ?>
      <span class="wordmark-text"><?= e((string) $config['logo_text']) ?></span>
    <?php endif; ?>
    <?php if (!empty($config['logo_tagline'])): ?>
      <span class="wordmark-tagline"><?= e((string) $config['logo_tagline']) ?></span>
    <?php endif; ?>
  </a>

  <nav class="nav" aria-label="Galleries">
    <ul class="nav-list">
      <?php foreach ($gallery->albums() as $entry): ?>
        <?php
        $isActive = $currentSlug === $entry->slug
            || str_starts_with($currentSlug, $entry->slug . '/');
        ?>
        <li class="nav-item">
          <a class="nav-link<?= $isActive ? ' is-active' : '' ?>"
             href="<?= e(ag_album_url($entry->slug, $pretty)) ?>"
             <?= $isActive ? 'aria-current="page"' : '' ?>>
            <?php if (!empty($config['path_style_nav'])): ?>
              <span class="nav-prefix">gallery/</span><?= e($entry->slug) ?>
            <?php else: ?>
              <?= e($entry->title) ?>
            <?php endif; ?>
          </a>
        </li>
      <?php endforeach; ?>

      <?php if (!empty($contactEnabled)): ?>
        <li class="nav-item">
          <a class="nav-link<?= $route === 'contact' ? ' is-active' : '' ?>"
             href="<?= e(ag_contact_url($pretty)) ?>"
             <?= $route === 'contact' ? 'aria-current="page"' : '' ?>>
            <?= e(strtolower((string) $config['contact_heading'])) ?>
          </a>
        </li>
      <?php endif; ?>
    </ul>
  </nav>
</header>

<main id="main" class="wrap">
<?php require $view; ?>
</main>

<footer class="colophon">
  <p class="colophon-note"><?= e((string) $config['footer_note']) ?></p>
  <?php if (!empty($config['contact_email'])): ?>
    <p class="colophon-contact">
      <a href="mailto:<?= e((string) $config['contact_email']) ?>"><?= e((string) $config['contact_email']) ?></a>
    </p>
  <?php endif; ?>
  <p class="colophon-count"><?= e(ag_plural($gallery->totalAlbums(), 'album', 'albums')) ?></p>
</footer>

<script src="<?= e(ag_asset('assets/js/lightbox.js')) ?>" defer></script>
</body>
</html>
