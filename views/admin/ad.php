<?php
/**
 * S5 Karim - Administrator: one ad in detail, with the decisions its status allows: approve or reject (pending),
 * suspend (approved or active), activate again (suspended), delete (unless paid and not over). Only the page content.
 * Variables: $ad (AdModel), $placement (?AdPlacementModel), $errors, $old.
 */
$pageTitle = 'Ad: ' . $ad->getTitle();
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
require View::file('partials/ad-tags');
$status = $ad->getStatus();
// The one form with a note that this status allows: reject a pending ad, or suspend an approved or active one.
$noteForm = match (true) {
    $status === 'pending' => ['route' => 'admin-ad-reject', 'title' => 'Reject the ad', 'button' => 'Reject with this note',
        'help' => 'Say what to change. The advertiser reads this note, corrects the ad and sends it again.'],
    in_array($status, ['approved', 'active'], true) => ['route' => 'admin-ad-suspend', 'title' => 'Suspend the ad', 'button' => 'Suspend with this note',
        'help' => 'The ad stops being shown at once. The advertiser reads this note. You can activate it again later.'],
    default => null,
};
?>
<div class="grid grid-cols-12 gap-6">
  <div class="<?= $ui['card'] ?> col-span-12 p-5 sm:p-6 xl:col-span-7">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e($ad->getTitle()) ?></h3>
        <p class="<?= $ui['small'] ?>">by <?= e($ad->getAdvertiserName()) ?>, sent on <?= e(substr($ad->getCreatedAt(), 0, 10)) ?></p>
      </div>
      <span class="<?= $ui['badge'] ?> <?= $adTags[$status] ?? '' ?>"><?= e($ad->getStatusLabel()) ?></span>
    </div>

    <div class="mt-5 rounded-xl border border-gray-200 p-4 dark:border-white/5">
      <span class="<?= $ui['small'] ?>">The ad, as the customers see it</span>
      <?php if ($ad->getImage() !== null) : ?>
        <img class="ads-image mt-2" src="<?= e(url(AdController::IMAGE_DIR . '/' . $ad->getImage())) ?>" alt="Image of the ad <?= e($ad->getTitle()) ?>">
      <?php else : ?>
        <p class="<?= $ui['small'] ?> mt-2">No image (demo ad).</p>
      <?php endif; ?>
      <p class="ads-preview mt-2 text-sm text-gray-800 dark:text-white/90"><?= e($ad->getDescription()) ?></p>
    </div>

    <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div><dt class="<?= $ui['small'] ?>">Placement</dt><dd class="<?= $ui['strong'] ?>"><?= e($ad->getPlacementName()) ?><?= $placement && !$placement->isActive() ? ' (not available)' : '' ?></dd></div>
      <div><dt class="<?= $ui['small'] ?>">Ads shown at the same time there</dt><dd class="<?= $ui['strong'] ?>">At most <?= $placement ? (int) $placement->getMaxAds() : 0 ?></dd></div>
      <div><dt class="<?= $ui['small'] ?>">Geographical area</dt><dd class="<?= $ui['strong'] ?>"><?= e($ad->getArea()) ?></dd></div>
      <div><dt class="<?= $ui['small'] ?>">Duration and dates</dt><dd class="<?= $ui['strong'] ?>"><?= (int) $ad->getDurationDays() ?> days, <?= e($ad->getStartsAt()) ?> to <?= e($ad->getEndsAt()) ?></dd></div>
      <div><dt class="<?= $ui['small'] ?>">Price <span class="simulation-badge">Simulation</span></dt><dd class="<?= $ui['strong'] ?>"><?= e(number_format($ad->getTotalPrice(), 3)) ?> TND</dd></div>
      <div><dt class="<?= $ui['small'] ?>">Payment</dt>
        <dd class="<?= $ui['strong'] ?>"><span class="<?= $ui['badge'] ?> <?= $payTags[$ad->getPaymentStatus()] ?? '' ?>"><?= $ad->isPaid() ? 'Paid' : 'Unpaid' ?></span>
          <?= $ad->isPaid() ? e(' ' . $ad->getPaymentMethodLabel() . ', ' . $ad->getPaymentRef() . ', ' . $ad->getPaidAt()) : '' ?></dd></div>
      <div><dt class="<?= $ui['small'] ?>">Views / clicks</dt><dd class="<?= $ui['strong'] ?>"><?= (int) $ad->getViews() ?> / <?= (int) $ad->getClicks() ?> (<?= e(number_format($ad->getCtr(), 1)) ?> %)</dd></div>
      <div class="sm:col-span-2"><dt class="<?= $ui['small'] ?>">Link</dt><dd class="<?= $ui['strong'] ?> ads-preview"><?= e($ad->getLink() ?? 'No link') ?></dd></div>
      <?php if ($ad->getReviewNote() !== null) : ?>
        <div class="sm:col-span-2"><dt class="<?= $ui['small'] ?>">Note (shown to the advertiser)</dt><dd class="<?= $ui['strong'] ?>"><?= e($ad->getReviewNote()) ?></dd></div>
      <?php endif; ?>
      <div class="sm:col-span-2"><dt class="<?= $ui['small'] ?>">Shown on the site</dt>
        <dd class="<?= $ui['strong'] ?>"><?= $status === 'active' ? 'Yes, today' : 'No: an ad is shown only when it is approved, paid and today is between its dates' ?></dd></div>
    </dl>

    <div class="mt-6 flex flex-wrap items-center gap-3">
      <?php if ($status === 'pending') : ?>
        <form method="post" action="<?= e(route('admin-ad-approve', ['id' => $ad->getId()])) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="<?= $ui['primary'] ?>">Approve</button>
        </form>
      <?php elseif ($status === 'suspended') : ?>
        <form method="post" action="<?= e(route('admin-ad-activate', ['id' => $ad->getId()])) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="<?= $ui['primary'] ?>">Activate again</button>
        </form>
      <?php endif; ?>
      <?php if (!$ad->isPaid() || $status === 'expired') : ?>
        <form method="post" action="<?= e(route('admin-ad-delete', ['id' => $ad->getId()])) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="<?= $ui['outline'] ?>" data-confirm="Delete the ad &quot;<?= e($ad->getTitle()) ?>&quot;? This cannot be undone.">Delete</button>
        </form>
      <?php endif; ?>
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-ads')) ?>">Back to the ads</a>
    </div>
  </div>

  <div class="<?= $ui['card'] ?> col-span-12 p-5 sm:p-6 xl:col-span-5">
    <?php if ($noteForm !== null) : ?>
      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e($noteForm['title']) ?></h3>
      <p class="<?= $ui['help'] ?>"><?= e($noteForm['help']) ?></p>
      <form class="mt-4" method="post" action="<?= e(route($noteForm['route'], ['id' => $ad->getId()])) ?>" novalidate data-validate>
        <?= csrf_field() ?>
        <label class="<?= $ui['label'] ?>" for="review_note">Note for the advertiser</label>
        <textarea class="<?= $field('review_note') ?> ads-textarea" id="review_note" name="review_note" rows="4" maxlength="255"
                  data-required data-min-length="5" data-max-length="255"><?= e((string) ($old['review_note'] ?? '')) ?></textarea>
        <?= $error('review_note', '5 to 255 characters.') ?>
        <button type="submit" class="<?= $ui['outline'] ?> mt-4"><?= e($noteForm['button']) ?></button>
      </form>
    <?php else : ?>
      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Decision</h3>
      <p class="<?= $ui['help'] ?>">This ad is <?= e(strtolower($ad->getStatusLabel())) ?>: <?= e(strtolower($ad->getStatusHelp())) ?>
        A pending ad can be approved or rejected, an approved or active ad suspended, a suspended ad activated again.</p>
    <?php endif; ?>
  </div>

  <div class="<?= $ui['card'] ?> col-span-12 p-5 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Click check</h3>
      <?php if ($clicks['counts']['suspicious'] > 0) : ?>
        <span class="<?= $ui['badge'] ?> bg-red-50 text-red-600"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= (int) $clicks['counts']['suspicious'] ?> suspicious clicks</span>
      <?php else : ?>
        <span class="<?= $ui['badge'] ?> bg-green-50 text-green-600">No suspicious click</span>
      <?php endif; ?>
    </div>
    <p class="<?= $ui['help'] ?>">Every click on the ad's link is checked. Only counted clicks are shown to the advertiser as clicks. From one IP,
      at most <?= (int) AdController::CLICK_LIMIT ?> clicks on this ad within <?= (int) AdController::CLICK_WINDOW ?> minutes are believed; the next ones are suspicious.</p>
    <dl class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
      <?php foreach ($verdicts as $key => $label) : ?>
        <div><dt class="<?= $ui['small'] ?>"><?= e($label) ?></dt><dd class="text-title-sm font-bold text-gray-800 dark:text-white/90"><?= (int) $clicks['counts'][$key] ?></dd></div>
      <?php endforeach; ?>
    </dl>
    <?php if ($clicks['sources']) : ?>
      <div class="mt-4 max-w-full overflow-x-auto">
        <table class="min-w-full">
          <thead class="border-y border-gray-100 dark:border-white/5">
            <tr><th class="<?= $ui['th'] ?>">Source (IP)</th><th class="<?= $ui['th'] ?>">Suspicious clicks</th><th class="<?= $ui['th'] ?>">First</th><th class="<?= $ui['th'] ?>">Last</th></tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-white/5">
            <?php foreach ($clicks['sources'] as $source) : ?>
              <tr>
                <td class="<?= $ui['td'] ?>"><?= e($source['ip']) ?></td>
                <td class="<?= $ui['td'] ?>"><?= (int) $source['n'] ?></td>
                <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e((string) $source['first_at']) ?></td>
                <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e((string) $source['last_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="<?= $ui['help'] ?> mt-2">The end of each IP is hidden. If the clicks look like an attack, suspend the ad with a note.</p>
    <?php endif; ?>
  </div>
</div>
