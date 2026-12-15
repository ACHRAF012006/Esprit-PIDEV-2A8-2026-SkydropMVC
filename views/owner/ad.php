<?php
/**
 * S5 Karim - One of my ads in detail: the ad as customers see it, its campaign (placement, area, duration, dates),
 * its status, its payment and its statistics. Only the page content. Variables: $ad (AdModel).
 */
$pageTitle = 'Ad: ' . $ad->getTitle();
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
require View::file('partials/ad-tags');
$payable = $ad->getStatus() === 'approved' && !$ad->isPaid();
?>
<div class="grid grid-cols-12 gap-6">
  <div class="<?= $ui['card'] ?> col-span-12 p-5 sm:p-6 xl:col-span-7">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e($ad->getTitle()) ?></h3>
        <p class="<?= $ui['small'] ?>">Sent on <?= e(substr($ad->getCreatedAt(), 0, 10)) ?></p>
      </div>
      <span class="<?= $ui['badge'] ?> <?= $adTags[$ad->getStatus()] ?? '' ?>"><?= e($ad->getStatusLabel()) ?></span>
    </div>

    <div class="mt-5 rounded-xl border border-gray-200 p-4 dark:border-white/5">
      <span class="<?= $ui['small'] ?>">The ad, as the customers see it</span>
      <?php if ($ad->getImage() !== null) : ?>
        <img class="ads-image mt-2" src="<?= e(url(AdController::IMAGE_DIR . '/' . $ad->getImage())) ?>" alt="Image of the ad <?= e($ad->getTitle()) ?>">
      <?php endif; ?>
      <p class="ads-preview mt-2 text-sm text-gray-800 dark:text-white/90"><?= e($ad->getDescription()) ?></p>
      <p class="<?= $ui['small'] ?> mt-2 ads-preview"><?= e($ad->getLink() ?? 'No link') ?></p>
    </div>

    <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div><dt class="<?= $ui['small'] ?>">Placement</dt><dd class="<?= $ui['strong'] ?>"><?= e($ad->getPlacementName()) ?></dd></div>
      <div><dt class="<?= $ui['small'] ?>">Area</dt><dd class="<?= $ui['strong'] ?>"><?= e($ad->getArea()) ?></dd></div>
      <div><dt class="<?= $ui['small'] ?>">Duration</dt><dd class="<?= $ui['strong'] ?>"><?= (int) $ad->getDurationDays() ?> days</dd></div>
      <div><dt class="<?= $ui['small'] ?>">Dates</dt><dd class="<?= $ui['strong'] ?>"><?= e($ad->getStartsAt()) ?> to <?= e($ad->getEndsAt()) ?></dd></div>
      <div class="sm:col-span-2"><dt class="<?= $ui['small'] ?>">Status</dt>
        <dd class="<?= $ui['strong'] ?>"><?= e($ad->getStatusHelp()) ?><?= $ad->getReviewNote() !== null ? ' Note of the administrator: ' . e($ad->getReviewNote()) : '' ?></dd></div>
    </dl>

    <div class="mt-6 flex flex-wrap items-center gap-3">
      <?php if (in_array($ad->getStatus(), ['pending', 'rejected'], true)) : ?>
        <a class="<?= $ui['primary'] ?>" href="<?= e(route('owner-ad-form', ['id' => $ad->getId()])) ?>"><?= $ad->getStatus() === 'rejected' ? 'Correct and send again' : 'Edit' ?></a>
      <?php endif; ?>
      <?php if (!$ad->isPaid() || $ad->getStatus() === 'expired') : ?>
        <form method="post" action="<?= e(route('owner-ad-delete', ['id' => $ad->getId()])) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="<?= $ui['outline'] ?>" data-confirm="Delete the ad &quot;<?= e($ad->getTitle()) ?>&quot;? This cannot be undone.">Delete</button>
        </form>
      <?php endif; ?>
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('owner-ads')) ?>">Back to my ads</a>
    </div>
  </div>

  <div class="col-span-12 flex flex-col gap-6 xl:col-span-5">
    <div class="<?= $ui['card'] ?> p-5 sm:p-6">
      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Payment <span class="simulation-badge">Simulation</span></h3>
      <dl class="mt-4 flex flex-col gap-3">
        <div class="flex items-center justify-between gap-3"><dt class="<?= $ui['small'] ?>">Price</dt>
          <dd class="<?= $ui['strong'] ?>"><?= e(number_format($ad->getTotalPrice(), 3)) ?> TND</dd></div>
        <div class="flex items-center justify-between gap-3"><dt class="<?= $ui['small'] ?>">Payment</dt>
          <dd><span class="<?= $ui['badge'] ?> <?= $payTags[$ad->getPaymentStatus()] ?? '' ?>"><?= $ad->isPaid() ? 'Paid' : 'Unpaid' ?></span></dd></div>
        <?php if ($ad->isPaid()) : ?>
          <div class="flex items-center justify-between gap-3"><dt class="<?= $ui['small'] ?>">Paid on</dt>
            <dd class="<?= $ui['strong'] ?>"><?= e((string) $ad->getPaidAt()) ?></dd></div>
          <div class="flex items-center justify-between gap-3"><dt class="<?= $ui['small'] ?>">Method and reference</dt>
            <dd class="<?= $ui['strong'] ?>"><?= e($ad->getPaymentMethodLabel()) ?>, <?= e((string) $ad->getPaymentRef()) ?></dd></div>
        <?php endif; ?>
      </dl>
      <?php if ($payable) : ?>
        <a class="<?= $ui['primary'] ?> mt-4" href="<?= e(route('owner-ad-pay', ['id' => $ad->getId()])) ?>">Pay <?= e(number_format($ad->getTotalPrice(), 3)) ?> TND</a>
      <?php elseif (!$ad->isPaid()) : ?>
        <p class="<?= $ui['help'] ?>">You can pay once an administrator approves the ad. It is shown only when it is approved and paid.</p>
      <?php endif; ?>
    </div>

    <div class="<?= $ui['card'] ?> p-5 sm:p-6">
      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Statistics</h3>
      <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div><dt class="<?= $ui['small'] ?>">Views</dt><dd class="text-title-sm font-bold text-gray-800 dark:text-white/90"><?= (int) $ad->getViews() ?></dd></div>
        <div><dt class="<?= $ui['small'] ?>">Clicks</dt><dd class="text-title-sm font-bold text-gray-800 dark:text-white/90"><?= (int) $ad->getClicks() ?></dd></div>
        <div><dt class="<?= $ui['small'] ?>">Click rate</dt><dd class="text-title-sm font-bold text-gray-800 dark:text-white/90"><?= e(number_format($ad->getCtr(), 1)) ?> %</dd></div>
      </dl>
      <p class="<?= $ui['help'] ?> mt-3">A view is counted when the ad is shown on the site, a click when a visitor opens its link (once per visitor; your own visits do not count).</p>
      <?php $notCounted = $clicks['counts']['repeat'] + $clicks['counts']['suspicious']; ?>
      <?php if ($notCounted > 0) : ?>
        <p class="<?= $ui['help'] ?> mt-2">Protected: <?= (int) $notCounted ?> click<?= $notCounted === 1 ? ' was' : 's were' ?> not counted
          (<?= (int) $clicks['counts']['repeat'] ?> repeated in the same visit, <?= (int) $clicks['counts']['suspicious'] ?> suspicious: too many from one IP), so you only see real clicks.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
