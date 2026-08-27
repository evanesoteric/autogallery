<?php
/**
 * autogallery — the grid of album cards.
 *
 * @var array   $config
 * @var Gallery $gallery
 * @var bool    $pretty
 */
?>
<?php if ($gallery->isEmpty()): ?>
  <p class="empty">
    No albums yet. Make a folder inside <code>gallery/</code> — say
    <code>gallery/kitchen/</code> — and put your pictures in it.
    It will appear here and in the menu above straight away.
  </p>
<?php else: ?>
  <ul class="albums">
    <?php foreach ($gallery->albums() as $entry): ?>
      <?php $cover = $entry->cover(); ?>
      <li class="album-card">
        <a class="album-card-link" href="<?= e(ag_album_url($entry->slug, $pretty)) ?>">
          <span class="album-card-frame">
            <?php if ($cover !== null): ?>
              <img src="<?= e(Thumbs::url($cover->rel, Thumbs::CARD_WIDTH)) ?>"
                   loading="lazy" decoding="async" alt="">
            <?php else: ?>
              <span class="album-card-blank">empty</span>
            <?php endif; ?>
          </span>
          <span class="album-card-label">
            <span class="album-card-name">
              <?php if (!empty($config['path_style_nav'])): ?>
                <span class="nav-prefix">gallery/</span><?= e($entry->slug) ?>
              <?php else: ?>
                <?= e($entry->title) ?>
              <?php endif; ?>
            </span>
            <?php if (!empty($config['show_counts'])): ?>
              <span class="album-card-count"><?= (int) $entry->count() ?></span>
            <?php endif; ?>
          </span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
