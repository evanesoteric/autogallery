<?php
/**
 * @var array   $config
 * @var Gallery $gallery
 * @var bool    $pretty
 */
?>
<header class="page-head page-head--home">
  <h1 class="page-title"><?= e((string) $config['home_heading']) ?></h1>
  <?php if (!empty($config['intro'])): ?>
    <p class="page-lede"><?= e((string) $config['intro']) ?></p>
  <?php endif; ?>
</header>

<?php require __DIR__ . '/_album_grid.php'; ?>
