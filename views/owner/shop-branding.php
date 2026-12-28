<?php // New files are only read in the browser until the shop form is submitted. ?>
<section class="shop-section" aria-labelledby="brandingTitle">
  <h3 class="shop-heading" id="brandingTitle"><i class="bi bi-images" aria-hidden="true"></i> Logo and banner</h3>
  <div class="shop-branding">
    <div class="shop-uploads">
      <div>
        <label class="<?= e($ui['label']) ?>" for="logo"><?= $logo === null ? 'Logo (required)' : 'New logo (optional)' ?></label>
        <input class="<?= e($field('logo')) ?>" type="file" id="logo" name="logo" accept="<?= e(implode(',', $logoTypes)) ?>"
               data-shop-image data-max-bytes="<?= e((string) $maxLogoBytes) ?>" data-types="<?= e(implode(',', $logoTypes)) ?>"
               data-size-message="<?= e($logoSizeMessage) ?>" data-type-message="<?= e($logoTypeMessage) ?>"<?= $logo === null ? ' data-required' : '' ?>>
        <?= $error('logo', $logo === null && $images['logo']
            ? 'The preview uses a sample logo. Upload your own before saving.'
            : 'A square image works best inside the circle.') ?>
      </div>
      <div>
        <label class="<?= e($ui['label']) ?>" for="cover">Cover photo (optional)</label>
        <input class="<?= e($field('cover')) ?>" type="file" id="cover" name="cover" accept="<?= e(implode(',', $logoTypes)) ?>"
               data-shop-image data-max-bytes="<?= e((string) $maxCoverBytes) ?>" data-types="<?= e(implode(',', $logoTypes)) ?>"
               data-size-message="<?= e($coverSizeMessage) ?>" data-type-message="<?= e($logoTypeMessage) ?>">
        <?= $error('cover', 'Use a wide photo, ideally 1600 × 400 pixels.') ?>
        <?php if ($shop?->getCover() !== null) : ?>
          <label class="shop-remove"><input type="checkbox" name="remove_cover" value="1"> Remove the cover photo</label>
        <?php endif; ?>
      </div>
      <p class="shop-tip">JPG, PNG or WEBP · Up to 2 MB per file. Leave optional fields empty to keep your images.</p>
    </div>
    <div class="shop-preview" hidden>
      <h4><i class="bi bi-eye" aria-hidden="true"></i> Directory preview</h4>
      <div class="shop-card">
        <div class="shop-card-cover" data-preview-cover data-original="<?= e($images['cover'] ?? '') ?>"
             data-fallback="<?= e($images['fallbackCover'] ?? '') ?>"></div>
        <div class="ds-card-body">
          <div class="shop-head">
            <div class="shop-logo" aria-hidden="true" data-preview-logo data-original="<?= e($images['logo'] ?? '') ?>"></div>
            <div class="shop-identity">
              <h4 class="ds-card-title" data-preview-name></h4>
              <?php
              $tierName = $shop?->getPlanName() ?? 'Choose a plan';
              require VIEW_PATH . '/partials/shop-tier.php';
              ?>
            </div>
          </div>
          <p><i class="bi bi-geo-alt" aria-hidden="true"></i> <span data-preview-address></span></p>
          <p><i class="bi bi-clock" aria-hidden="true"></i> <span data-preview-day="<?= e((string) $today) ?>"></span></p>
        </div>
      </div>
    </div>
  </div>
</section>
