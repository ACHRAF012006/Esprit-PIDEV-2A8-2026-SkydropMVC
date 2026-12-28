<?php
/**
 * S5 Karim - Administrator: every ad (JOIN placements for the placement, JOIN users for the advertiser). Only the page content.
 * Variables: $ads (AdModel[]), $status and $payment (filters, '' = all), $statuses [key => label], $counts [key => number of ads].
 */
$pageTitle = 'Ads';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
require View::file('partials/ad-tags');
?>
<div class="<?= $ui['card'] ?>">
  <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= count($ads) ?> ad<?= count($ads) === 1 ? '' : 's' ?></h3>
    <div class="flex flex-wrap items-center gap-3">
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-ad-stats')) ?>"><i class="bi bi-bar-chart" aria-hidden="true"></i> Statistics</a>
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-placements')) ?>"><i class="bi bi-layout-text-window" aria-hidden="true"></i> Placements</a>
    </div>
  </div>
  <form method="get" action="<?= e(route('admin-ads')) ?>" class="flex flex-wrap items-end gap-3 border-t border-gray-100 px-5 py-4 sm:px-6 dark:border-white/5">
    <input type="hidden" name="page" value="admin-ads">
    <div>
      <label class="<?= $ui['label'] ?>" for="adStatus">Status</label>
      <select class="<?= $ui['input'] ?>" id="adStatus" name="status">
        <option value="">All statuses (<?= (int) array_sum($counts) ?>)</option>
        <?php foreach ($statuses as $key => $label) : ?>
          <option value="<?= e($key) ?>" <?= $key === $status ? 'selected' : '' ?>><?= e($label) ?> (<?= (int) $counts[$key] ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="<?= $ui['label'] ?>" for="adPayment">Payment</label>
      <select class="<?= $ui['input'] ?>" id="adPayment" name="payment">
        <option value="">Paid and unpaid</option>
        <option value="paid" <?= $payment === 'paid' ? 'selected' : '' ?>>Paid</option>
        <option value="unpaid" <?= $payment === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
      </select>
    </div>
    <label class="flex h-11 items-center gap-2 text-sm text-gray-700 dark:text-gray-400" for="adFraud">
      <input type="checkbox" id="adFraud" name="fraud" value="1" <?= $fraud ? 'checked' : '' ?>> Suspicious clicks only
    </label>
    <button type="submit" class="<?= $ui['outline'] ?>">Filter</button>
    <?php if ($status !== '' || $payment !== '' || $fraud) : ?>
      <a class="sky-link text-sm font-medium" href="<?= e(route('admin-ads')) ?>">Clear the filters</a>
    <?php endif; ?>
  </form>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr>
          <th class="<?= $ui['th'] ?>">Ad</th>
          <th class="<?= $ui['th'] ?>">Placement and area</th>
          <th class="<?= $ui['th'] ?>">Duration and dates</th>
          <th class="<?= $ui['th'] ?>">Price</th>
          <th class="<?= $ui['th'] ?>">Status</th>
          <th class="<?= $ui['th'] ?>">Views / clicks</th>
          <th class="<?= $ui['th'] ?>">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (!$ads) : ?>
          <tr><td colspan="7" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No ad matches these filters.</td></tr>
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
                  <a class="<?= $ui['strong'] ?> sky-link" href="<?= e(route('admin-ad', ['id' => $ad->getId()])) ?>"><?= e($ad->getTitle()) ?></a>
                  <span class="<?= $ui['small'] ?>">by <?= e($ad->getAdvertiserName()) ?></span>
                </span>
              </div>
            </td>
            <td class="<?= $ui['td'] ?>"><?= e($ad->getPlacementName()) ?><span class="<?= $ui['small'] ?>"><?= e($ad->getArea()) ?></span></td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap">
              <?= (int) $ad->getDurationDays() ?> days
              <span class="<?= $ui['small'] ?>"><?= e($ad->getStartsAt()) ?> to <?= e($ad->getEndsAt()) ?></span>
            </td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap">
              <?= e(number_format($ad->getTotalPrice(), 3)) ?> TND
              <span class="<?= $ui['small'] ?>"><?= $ad->isPaid() ? 'Paid' : 'Unpaid' ?></span>
            </td>
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="<?= $ui['badge'] ?> <?= $adTags[$ad->getStatus()] ?? '' ?>"><?= e($ad->getStatusLabel()) ?></span>
              <?php if (isset($suspicious[$ad->getId()])) : ?>
                <span class="<?= $ui['badge'] ?> bg-red-50 text-red-600 mt-1"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= (int) $suspicious[$ad->getId()] ?> suspicious clicks</span>
              <?php endif; ?>
            </td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= (int) $ad->getViews() ?> / <?= (int) $ad->getClicks() ?>
              <span class="<?= $ui['small'] ?>"><?= e(number_format($ad->getCtr(), 1)) ?> %</span></td>
            <td class="<?= $ui['td'] ?>">
              <a class="sky-link text-sm font-medium" href="<?= e(route('admin-ad', ['id' => $ad->getId()])) ?>"><?= $ad->getStatus() === 'pending' ? 'Review' : 'Manage' ?></a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
