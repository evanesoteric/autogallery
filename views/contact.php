<?php
/**
 * @var array $config
 */

$email = (string) $config['contact_email'];
$phone = (string) ($config['contact_phone'] ?? '');
$address = (string) ($config['contact_address'] ?? '');
?>
<header class="page-head">
  <h1 class="page-title"><?= e((string) $config['contact_heading']) ?></h1>
  <?php if (!empty($config['contact_intro'])): ?>
    <p class="page-lede"><?= e((string) $config['contact_intro']) ?></p>
  <?php endif; ?>
</header>

<dl class="contact-details">
  <div class="contact-row">
    <dt>Email</dt>
    <dd><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></dd>
  </div>

  <?php if ($phone !== ''): ?>
    <div class="contact-row">
      <dt>Phone</dt>
      <dd><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $phone) ?? '') ?>"><?= e($phone) ?></a></dd>
    </div>
  <?php endif; ?>

  <?php if ($address !== ''): ?>
    <div class="contact-row">
      <dt>Address</dt>
      <dd><?= nl2br(e($address)) ?></dd>
    </div>
  <?php endif; ?>
</dl>
