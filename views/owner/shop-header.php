<?php // Saved shop details stay separate from the draft preview in the form. ?>
<section class="shop-profile">
  <div class="shop-card-cover">
    <?php if ($images['cover']) : ?><img src="<?= e($images['cover']) ?>" alt=""><?php endif; ?>
  </div>
  <div class="shop-profile-row">
    <div class="shop-logo" aria-hidden="true">
      <?php if ($images['logo']) : ?>
        <img src="<?= e($images['logo']) ?>" alt="">
      <?php elseif ($shop) : ?>
        <?= e(mb_strtoupper(mb_substr($shop->getName(), 0, 1))) ?>
      <?php else : ?>
        <i class="bi bi-shop"></i>
      <?php endif; ?>
    </div>
    <div class="shop-profile-info">
      <h2><?= e($shop ? $shop->getName() : 'Your new shop') ?></h2>
      <?php if ($shop) : ?>
        <div class="shop-badges">
          <?php
          $tierName = $shop->getPlanName();
          require VIEW_PATH . '/partials/shop-tier.php';
          ?>
          <span class="shop-state <?= e($statusClass[$shop->getStatus()]) ?>"><?= e($shop->getStatusLabel()) ?></span>
          <span>Since <?= e(substr($shop->getCreatedAt(), 0, 10)) ?></span>
        </div>
      <?php else : ?>
        <p>Choose a plan and fill in your details. Your shop will appear in the directory after approval.</p>
      <?php endif; ?>
    </div>
    <?php if ($shop && $shop->getStatus() === 'approved') : ?>
      <?php $shopUrl = route('shop', ['id' => $shop->getId()]); ?>
      <div class="shop-profile-actions">
        <button type="button" class="<?= e($ui['outline']) ?>" data-shop-qr="<?= e($shopUrl) ?>" data-name="<?= e($shop->getName()) ?>">
          <i class="bi bi-qr-code" aria-hidden="true"></i> Shop QR code
        </button>
        <a class="<?= e($ui['primary']) ?>" href="<?= e($shopUrl) ?>">See my shop page <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
      </div>
      <?php require VIEW_PATH . '/partials/shop-qr.php'; ?>
    <?php endif; ?>
  </div>
  <?php if ($shop && $shop->getStatus() === 'pending') : ?>
    <p class="shop-review">An administrator is reviewing your shop. It will appear in the directory after approval.</p>
  <?php elseif ($shop && $shop->getStatus() === 'rejected') : ?>
    <p class="shop-review"><strong>Administrator feedback</strong> <?= e((string) $shop->getReviewNote()) ?></p>
  <?php endif; ?>
</section>
