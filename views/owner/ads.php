<?php
/**
 * S5 Karim - My ads (advertiser or shop owner): the list, with their placement (JOIN), status, payment and statistics.
 * Only the page content. Variables: $ads (AdModel[], mine).
 */
$pageTitle = 'My ads';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
require View::file('partials/ad-tags');
?>
<div class="<?= $ui['card'] ?>">
  <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
    <div>
      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= count($ads) ?> ad<?= count($ads) === 1 ? '' : 's' ?></h3>
      <p class="<?= $ui['help'] ?>">An administrator checks every ad. Once it is approved you pay it, and it is shown on its dates.
        You can edit an ad while it is pending or rejected, and delete it unless it is paid and not over.</p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('owner-ad-stats')) ?>"><i class="bi bi-bar-chart" aria-hidden="true"></i> Statistics</a>
      <a class="<?= $ui['primary'] ?>" href="<?= e(route('owner-ad-form')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Create an ad</a>
    </div>
  </div>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr>
          <th class="<?= $ui['th'] ?>">Ad</th>
          <th class="<?= $ui['th'] ?>">Placement and area</th>
          <th class="<?= $ui['th'] ?>">Dates</th>
          <th class="<?= $ui['th'] ?>">Price</th>
          <th class="<?= $ui['th'] ?>">Status</th>
          <th class="<?= $ui['th'] ?>">Views / clicks</th>
          <th class="<?= $ui['th'] ?>">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (!$ads) : ?>
          <tr><td colspan="7" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">You have no ad yet. Create one: an administrator checks it first.</td></tr>
        <?php endif; ?>
        <?php foreach ($ads as $ad) : ?>
          <tr>
            <td class="px-5 py-4 text-start sm:px-6">
              <div class="flex items-center gap-3">
                <?php if ($ad->getImage() !== null) : ?>
                  <img class="ads-thumb" src="<?= e(url(AdController::IMAGE_DIR . '/' . $ad->getImage())) ?>" alt="">
                <?php else : ?>
                  <span class="ads-thumb ads-thumb-empty" aria-hidden="true"><i class="bi bi-image"></i></span>
                <?php endif; ?>
                <span>
                  <a class="<?= $ui['strong'] ?> sky-link" href="<?= e(route('owner-ad', ['id' => $ad->getId()])) ?>"><?= e($ad->getTitle()) ?></a>
                  <span class="<?= $ui['small'] ?>"><?= e($ad->getLink() ?? 'No link') ?></span>
                </span>
              </div>
            </td>
            <td class="<?= $ui['td'] ?>">
              <?= e($ad->getPlacementName()) ?>
              <span class="<?= $ui['small'] ?>"><?= e($ad->getArea()) ?></span>
            </td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap">
              <?= e($ad->getStartsAt()) ?> to <?= e($ad->getEndsAt()) ?>
              <span class="<?= $ui['small'] ?>"><?= (int) $ad->getDurationDays() ?> days</span>
            </td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap">
              <?= e(number_format($ad->getTotalPrice(), 3)) ?> TND
              <span class="<?= $ui['small'] ?>"><?= $ad->isPaid() ? 'Paid' : 'Unpaid' ?></span>
            </td>
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="<?= $ui['badge'] ?> <?= $adTags[$ad->getStatus()] ?? '' ?>"><?= e($ad->getStatusLabel()) ?></span>
              <?php if ($ad->getReviewNote() !== null) : ?>
                <span class="<?= $ui['small'] ?> mt-1">Note: <?= e($ad->getReviewNote()) ?></span>
              <?php else : ?>
                <span class="<?= $ui['small'] ?> mt-1"><?= e($ad->getStatusHelp()) ?></span>
              <?php endif; ?>
            </td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap">
              <?= (int) $ad->getViews() ?> / <?= (int) $ad->getClicks() ?>
              <span class="<?= $ui['small'] ?>"><?= e(number_format($ad->getCtr(), 1)) ?> % click rate</span>
            </td>
            <td class="<?= $ui['td'] ?>">
              <div class="flex flex-wrap items-center gap-3">
                <a class="sky-link text-sm font-medium" href="<?= e(route('owner-ad', ['id' => $ad->getId()])) ?>">View</a>
                <?php if ($ad->getStatus() === 'approved' && !$ad->isPaid()) : ?>
                  <a class="sky-link text-sm font-medium" href="<?= e(route('owner-ad-pay', ['id' => $ad->getId()])) ?>">Pay</a>
                <?php endif; ?>
                <?php if (in_array($ad->getStatus(), ['pending', 'rejected'], true)) : ?>
                  <a class="sky-link text-sm font-medium" href="<?= e(route('owner-ad-form', ['id' => $ad->getId()])) ?>">Edit</a>
                <?php endif; ?>
                <?php if (!$ad->isPaid() || $ad->getStatus() === 'expired') : ?>
                  <form method="post" action="<?= e(route('owner-ad-delete', ['id' => $ad->getId()])) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="sky-link text-sm font-medium" data-confirm="Delete the ad &quot;<?= e($ad->getTitle()) ?>&quot;? This cannot be undone.">Delete</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
