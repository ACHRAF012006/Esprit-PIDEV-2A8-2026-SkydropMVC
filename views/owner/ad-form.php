<?php
/**
 * S5 Karim - Create or edit (while pending or rejected) one of my ads. Only the page content.
 * Variables: $ad (?AdModel, null = new ad), $placements (AdPlacementModel[], available), $areas, $durations,
 * $today and $lastStart (Y-m-d), $maxStartDays, $maxImageMb, $errors, $old.
 * assets/js/ads.js shows the last day and the price before saving and checks the image and the first day;
 * the server checks everything again and computes the last day and the price itself.
 */
$pageTitle = $ad ? 'Edit an ad' : 'Create an ad';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
$value = static fn (string $name, string $current): string => (string) ($old[$name] ?? $current);
$placementId = $value('placement_id', $ad ? (string) $ad->getPlacementId() : '');
$area = $value('area', $ad ? $ad->getArea() : 'All Tunisia');
$duration = $value('duration_days', $ad ? (string) $ad->getDurationDays() : '7');
$needsImage = $ad === null || $ad->getImage() === null;
?>
<div class="<?= $ui['card'] ?> p-5 sm:p-6">
  <?php if ($ad && $ad->getStatus() === 'rejected') : ?>
    <p class="ds-note mb-5"><strong>Rejected.</strong> <?= e((string) $ad->getReviewNote()) ?> Saving sends the ad again for approval.</p>
  <?php endif; ?>
  <form method="post" action="<?= e(route('owner-ad-form')) ?>" enctype="multipart/form-data" novalidate data-validate data-ad-form
        data-today="<?= e($today) ?>" data-last-start="<?= e($lastStart) ?>" data-max-start-days="<?= (int) $maxStartDays ?>"
        data-max-image="<?= (int) ($maxImageMb * 1048576) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $ad ? (int) $ad->getId() : 0 ?>">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div class="sm:col-span-2">
        <label class="<?= $ui['label'] ?>" for="title">Title</label>
        <input class="<?= $field('title') ?>" type="text" id="title" name="title" data-required data-min-length="5" data-max-length="80"
               value="<?= e($value('title', $ad ? $ad->getTitle() : '')) ?>" maxlength="80" autocomplete="off">
        <?= $error('title', '5 to 80 characters.') ?>
      </div>
      <div class="sm:col-span-2">
        <label class="<?= $ui['label'] ?>" for="description">Description</label>
        <textarea class="<?= $field('description') ?> ads-textarea" id="description" name="description" rows="4" data-required data-min-length="10" data-max-length="300"
                  maxlength="300"><?= e($value('description', $ad ? $ad->getDescription() : '')) ?></textarea>
        <?= $error('description', '10 to 300 characters: the offer, in a few sentences.') ?>
      </div>
      <div class="sm:col-span-2">
        <label class="<?= $ui['label'] ?>" for="image">Image<?= $needsImage ? '' : ' (optional: keep the current one)' ?></label>
        <?php if (!$needsImage) : ?>
          <img class="ads-thumb mb-2" src="<?= e(url(AdController::IMAGE_DIR . '/' . $ad->getImage())) ?>" alt="Current image">
        <?php endif; ?>
        <input class="<?= $field('image') ?> ads-file" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"
               <?= $needsImage ? 'data-required' : '' ?>>
        <?= $error('image', 'JPG, PNG or WEBP, ' . $maxImageMb . ' MB or less.' . ($errors ? ' Choose the file again after an error.' : '')) ?>
      </div>
      <div class="sm:col-span-2">
        <label class="<?= $ui['label'] ?>" for="link">Destination link (optional)</label>
        <input class="<?= $field('link') ?>" type="url" id="link" name="link" data-max-length="255"
               data-pattern="^https?://\S+$" data-pattern-message="Write a link that starts with http:// or https://, or leave it empty."
               value="<?= e($value('link', $ad ? (string) $ad->getLink() : '')) ?>" maxlength="255" placeholder="https://" autocomplete="off">
        <?= $error('link', 'The page the ad opens, starting with http:// or https://.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="placement_id">Placement</label>
        <select class="<?= $field('placement_id') ?>" id="placement_id" name="placement_id" data-required>
          <option value="">Choose a placement</option>
          <?php foreach ($placements as $p) : ?>
            <option value="<?= (int) $p->getId() ?>" data-price="<?= e(number_format($p->getPricePerDay(), 3, '.', '')) ?>"
              <?= (string) $p->getId() === $placementId ? 'selected' : '' ?>><?= e($p->getName()) ?> (<?= e(number_format($p->getPricePerDay(), 3)) ?> TND per day)</option>
          <?php endforeach; ?>
        </select>
        <?= $error('placement_id', 'Where the ad appears. The price per day depends on the placement.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="area">Geographical area</label>
        <select class="<?= $field('area') ?>" id="area" name="area" data-required>
          <?php foreach ($areas as $name) : ?>
            <option value="<?= e($name) ?>" <?= $name === $area ? 'selected' : '' ?>><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $error('area', 'Visitors who choose this area see the ad; "All Tunisia" is shown everywhere.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="duration_days">Duration</label>
        <select class="<?= $field('duration_days') ?>" id="duration_days" name="duration_days" data-required>
          <?php foreach ($durations as $days) : ?>
            <option value="<?= (int) $days ?>" <?= (string) $days === $duration ? 'selected' : '' ?>><?= (int) $days ?> days</option>
          <?php endforeach; ?>
        </select>
        <?= $error('duration_days', 'The last day is computed from the first day and the duration.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="starts_at">First day</label>
        <input class="<?= $field('starts_at') ?>" type="date" id="starts_at" name="starts_at" data-required min="<?= e($today) ?>" max="<?= e($lastStart) ?>"
               data-pattern="^\d{4}-\d{2}-\d{2}$" data-pattern-message="Write a date, for example 2026-12-01."
               value="<?= e($value('starts_at', $ad ? $ad->getStartsAt() : '')) ?>">
        <?= $error('starts_at', 'Today or within the next ' . (int) $maxStartDays . ' days.') ?>
      </div>
    </div>

    <div class="ads-price mt-5 rounded-xl border border-gray-200 px-4 py-3 dark:border-white/5">
      <span class="<?= $ui['small'] ?>">Price <span class="simulation-badge">Simulation</span></span>
      <output class="<?= $ui['strong'] ?>" id="adPricePreview" for="placement_id duration_days starts_at" aria-live="polite">
        <?= $ad ? e($ad->getDurationDays() . ' days, ' . number_format($ad->getTotalPrice(), 3) . ' TND') : 'Duration x price per day of the placement.' ?>
      </output>
      <span class="<?= $ui['small'] ?>">The server computes the final price again when you save. You pay only after an administrator approves the ad.</span>
    </div>

    <?php if ($fee !== null) : ?>
      <div class="ads-price mt-3 rounded-xl border border-gray-200 px-4 py-3 dark:border-white/5">
        <span class="<?= $ui['small'] ?>">Creation fee <span class="simulation-badge">Simulation</span></span>
        <span class="<?= $ui['strong'] ?>"><?= e(money($fee)) ?>, taken from your wallet when you send the ad</span>
        <span class="<?= $ui['small'] ?>">Your wallet: <?= e(money($balance)) ?>. The fee is not given back if the ad is rejected or deleted.</span>
        <?php if ($balance < $fee) : ?>
          <p class="ds-note mt-2"><strong>Not enough money.</strong> Top up your wallet first:
            <a class="sky-link" href="<?= e(route('my-wallet')) ?>">My wallet</a>.</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="mt-6 flex flex-wrap items-center gap-3">
      <button type="submit" class="<?= $ui['primary'] ?>"><?= $ad ? 'Save and send for approval' : 'Send the ad for approval' ?></button>
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('owner-ads')) ?>">Cancel</a>
    </div>
  </form>
</div>
