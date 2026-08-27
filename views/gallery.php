<?php
/**
 * @var array   $config
 * @var Gallery $gallery
 * @var bool    $pretty
 */
?>
<header class="page-head">
  <h1 class="page-title"><span class="album-title-prefix">gallery/</span></h1>
  <?php if (!empty($config['intro'])): ?>
    <p class="page-lede"><?= e((string) $config['intro']) ?></p>
  <?php endif; ?>
</header>

<?php require __DIR__ . '/_album_grid.php'; ?>
