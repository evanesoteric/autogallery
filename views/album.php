<?php
/**
 * @var array $config
 * @var Album $album
 * @var bool  $pretty
 */

$thumbWidth = (int) $config['thumb_width'];
$largeWidth = (int) $config['large_width'];
?>
<header class="album-head">
  <h1 class="album-title">
    <?php if (!empty($config['path_style_nav'])): ?>
      <span class="album-title-prefix">gallery/</span><?= e($album->slug) ?>
    <?php else: ?>
      <?= e($album->title) ?>
    <?php endif; ?>
  </h1>
  <?php if (!empty($config['show_counts'])): ?>
    <p class="album-count"><?= e(ag_plural($album->count(), 'frame', 'frames')) ?></p>
  <?php endif; ?>
</header>

<?php if ($album->description !== ''): ?>
  <div class="prose">
    <?php foreach (preg_split('/\n{2,}/', $album->description) ?: [] as $paragraph): ?>
      <p><?= nl2br(e(trim($paragraph))) ?></p>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($album->count() === 0): ?>
  <p class="empty">
    This folder is empty. Put pictures in
    <code>gallery/<?= e($album->relDir) ?>/</code> and they will show up here.
  </p>
<?php else: ?>
  <div class="masonry" data-lightbox-gallery>
    <?php foreach ($album->images as $image): ?>
      <?php
      [$w, $h] = $image->scaledTo($thumbWidth);
      $full = $largeWidth > 0
          ? Thumbs::url($image->rel, $largeWidth)
          : Thumbs::url($image->rel, $thumbWidth);
      ?>
      <figure class="tile">
        <a class="tile-link"
           href="<?= e($full) ?>"
           data-full="<?= e($full) ?>"
           data-caption="<?= e($image->alt) ?>">
          <img src="<?= e(Thumbs::url($image->rel, $thumbWidth)) ?>"
               <?= $w > 0 ? 'width="' . $w . '" height="' . $h . '"' : '' ?>
               loading="lazy" decoding="async"
               alt="<?= e($image->alt) ?>">
        </a>
      </figure>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($album->children !== []): ?>
  <nav class="subalbums" aria-label="Inside this album">
    <h2 class="subalbums-heading">Inside this album</h2>
    <ul class="subalbums-list">
      <?php foreach ($album->children as $child): ?>
        <li>
          <a class="subalbum-link" href="<?= e(ag_album_url($child->slug, $pretty)) ?>">
            <span class="nav-prefix">gallery/<?= e($album->slug) ?>/</span><?= e(basename($child->slug)) ?>
            <span class="subalbum-count"><?= (int) $child->count() ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </nav>
<?php endif; ?>
