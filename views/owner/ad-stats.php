<?php
/**
 * S5 Karim - Statistics of my ads: totals, then views, clicks and click-through rate of each ad (most viewed first).
 * Only the page content. Variables: $totals [ads, active, views, clicks, ctr, spent], $ads (AdModel[]).
 */
$pageTitle = 'Ad statistics';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
require View::file('partials/ad-tags');
$metrics = [
    ['Views', number_format($totals['views']), 'bi-eye'],
    ['Clicks', number_format($totals['clicks']), 'bi-cursor'],
    ['Click rate', number_format($totals['ctr'], 1) . ' %', 'bi-percent'],
    ['Paid for ads', number_format($totals['spent'], 3) . ' TND', 'bi-credit-card'],
];
?>
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 lg:grid-cols-4">
  <?php foreach ($metrics as [$label, $number, $icon]) : ?>
    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 dark:border-gray-800 dark:bg-white/3">
      <span class="ds-metric-label text-sm text-gray-500 dark:text-gray-400"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i><?= e($label) ?></span>
      <h4 class="mt-2 text-title-sm font-bold text-gray-800 dark:text-white/90"><?= e($number) ?></h4>
    </div>
  <?php endforeach; ?>
</div>
<p class="<?= $ui['help'] ?> mt-3"><?= (int) $totals['ads'] ?> ads, <?= (int) $totals['active'] ?> shown now. <span class="simulation-badge">Simulation</span>
  Payments are simulated; views and clicks are counted on the site (the demo ads start with test numbers).</p>

<div class="<?= $ui['card'] ?> mt-6">
  <div class="px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Each ad</h3>
  </div>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr>
          <th class="<?= $ui['th'] ?>">Ad</th>
          <th class="<?= $ui['th'] ?>">Status</th>
          <th class="<?= $ui['th'] ?>">Views</th>
          <th class="<?= $ui['th'] ?>">Clicks</th>
          <th class="<?= $ui['th'] ?>">Click rate</th>
          <th class="<?= $ui['th'] ?>">Price</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (!$ads) : ?>
          <tr><td colspan="6" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">You have no ad yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($ads as $ad) : ?>
          <tr>
            <td class="px-5 py-4 text-start sm:px-6">
              <a class="<?= $ui['strong'] ?> sky-link" href="<?= e(route('owner-ad', ['id' => $ad->getId()])) ?>"><?= e($ad->getTitle()) ?></a>
              <span class="<?= $ui['small'] ?>"><?= e($ad->getPlacementName()) ?>, <?= e($ad->getArea()) ?></span>
            </td>
            <td class="px-5 py-4 text-start sm:px-6"><span class="<?= $ui['badge'] ?> <?= $adTags[$ad->getStatus()] ?? '' ?>"><?= e($ad->getStatusLabel()) ?></span></td>
            <td class="<?= $ui['td'] ?>"><?= (int) $ad->getViews() ?></td>
            <td class="<?= $ui['td'] ?>"><?= (int) $ad->getClicks() ?></td>
            <td class="<?= $ui['td'] ?>"><?= e(number_format($ad->getCtr(), 1)) ?> %</td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e(number_format($ad->getTotalPrice(), 3)) ?> TND, <?= $ad->isPaid() ? 'paid' : 'unpaid' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
