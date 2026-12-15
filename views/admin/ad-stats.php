<?php
/**
 * S5 Karim - Administrator: overall advertising statistics. Only the page content.
 * Variables: $totals [ads, paid, revenue, views, clicks, ctr], $counts [status => n], $statuses [status => label],
 * $byPlacement and $byArea (rows of the GROUP BY queries), $top (AdModel[], best click-through rate).
 */
$pageTitle = 'Ad statistics';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
require View::file('partials/ad-tags');
$rate = static fn (int $clicks, int $views): string => $views > 0 ? number_format($clicks * 100 / $views, 1) . ' %' : '-';
$metrics = [
    ['Ads', number_format($totals['ads']), 'bi-megaphone'],
    ['Revenue (paid ads)', number_format($totals['revenue'], 3) . ' TND', 'bi-cash-coin'],
    ['Views / clicks', number_format($totals['views']) . ' / ' . number_format($totals['clicks']), 'bi-eye'],
    ['Click rate', number_format($totals['ctr'], 1) . ' %', 'bi-percent'],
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
<p class="<?= $ui['help'] ?> mt-3"><?= (int) $totals['paid'] ?> paid ads. <span class="simulation-badge">Simulation</span> Payments are simulated; views and clicks are counted on the site (the demo ads start with test numbers).</p>
<?php if ($fraud['clicks'] > 0) : ?>
  <p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-600"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
    <?= (int) $fraud['clicks'] ?> suspicious clicks on <?= (int) $fraud['ads'] ?> ad<?= $fraud['ads'] === 1 ? '' : 's' ?>, not counted.
    <a class="sky-link font-medium" href="<?= e(route('admin-ads', ['fraud' => 1])) ?>">See these ads</a></p>
<?php endif; ?>

<div class="mt-6 grid grid-cols-12 gap-6">
  <div class="<?= $ui['card'] ?> col-span-12 p-5 sm:p-6 xl:col-span-5">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Ads by status</h3>
    <dl class="mt-4 flex flex-col gap-3">
      <?php foreach ($statuses as $key => $label) : ?>
        <div class="flex items-center justify-between gap-3">
          <dt><span class="<?= $ui['badge'] ?> <?= $adTags[$key] ?? '' ?>"><?= e($label) ?></span></dt>
          <dd><a class="sky-link text-sm font-medium" href="<?= e(route('admin-ads', ['status' => $key])) ?>"><?= (int) $counts[$key] ?></a></dd>
        </div>
      <?php endforeach; ?>
    </dl>
  </div>

  <div class="<?= $ui['card'] ?> col-span-12 xl:col-span-7">
    <div class="px-5 py-4 sm:px-6"><h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Best click rates</h3></div>
    <div class="max-w-full overflow-x-auto">
      <table class="min-w-full">
        <thead class="border-y border-gray-100 dark:border-white/5">
          <tr><th class="<?= $ui['th'] ?>">Ad</th><th class="<?= $ui['th'] ?>">Views</th><th class="<?= $ui['th'] ?>">Clicks</th><th class="<?= $ui['th'] ?>">Click rate</th></tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
          <?php if (!$top) : ?>
            <tr><td colspan="4" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No ad has been shown yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($top as $ad) : ?>
            <tr>
              <td class="px-5 py-4 text-start sm:px-6">
                <a class="<?= $ui['strong'] ?> sky-link" href="<?= e(route('admin-ad', ['id' => $ad->getId()])) ?>"><?= e($ad->getTitle()) ?></a>
                <span class="<?= $ui['small'] ?>">by <?= e($ad->getAdvertiserName()) ?></span>
              </td>
              <td class="<?= $ui['td'] ?>"><?= (int) $ad->getViews() ?></td>
              <td class="<?= $ui['td'] ?>"><?= (int) $ad->getClicks() ?></td>
              <td class="<?= $ui['td'] ?>"><?= e(number_format($ad->getCtr(), 1)) ?> %</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="<?= $ui['card'] ?> mt-6">
  <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">By placement</h3>
    <a class="sky-link text-sm font-medium" href="<?= e(route('admin-placements')) ?>">Manage the placements and prices</a>
  </div>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr><th class="<?= $ui['th'] ?>">Placement</th><th class="<?= $ui['th'] ?>">Price per day</th><th class="<?= $ui['th'] ?>">Ads (active)</th>
          <th class="<?= $ui['th'] ?>">Views / clicks</th><th class="<?= $ui['th'] ?>">Click rate</th><th class="<?= $ui['th'] ?>">Revenue</th></tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php foreach ($byPlacement as $row) : ?>
          <tr>
            <td class="px-5 py-4 text-start sm:px-6"><span class="<?= $ui['strong'] ?>"><?= e($row['name']) ?></span>
              <span class="<?= $ui['small'] ?>"><?= (int) $row['is_active'] === 1 ? 'Available' : 'Not available' ?></span></td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e(number_format((float) $row['price_per_day'], 3)) ?> TND</td>
            <td class="<?= $ui['td'] ?>"><?= (int) $row['ads'] ?> (<?= (int) $row['active'] ?>)</td>
            <td class="<?= $ui['td'] ?>"><?= (int) $row['views'] ?> / <?= (int) $row['clicks'] ?></td>
            <td class="<?= $ui['td'] ?>"><?= e($rate((int) $row['clicks'], (int) $row['views'])) ?></td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e(number_format((float) $row['revenue'], 3)) ?> TND</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="<?= $ui['card'] ?> mt-6">
  <div class="px-5 py-4 sm:px-6"><h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">By geographical area</h3></div>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr><th class="<?= $ui['th'] ?>">Area</th><th class="<?= $ui['th'] ?>">Ads</th><th class="<?= $ui['th'] ?>">Views / clicks</th>
          <th class="<?= $ui['th'] ?>">Click rate</th><th class="<?= $ui['th'] ?>">Revenue</th></tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (!$byArea) : ?>
          <tr><td colspan="5" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No ad yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($byArea as $row) : ?>
          <tr>
            <td class="px-5 py-4 text-start sm:px-6"><span class="<?= $ui['strong'] ?>"><?= e($row['area']) ?></span></td>
            <td class="<?= $ui['td'] ?>"><?= (int) $row['ads'] ?></td>
            <td class="<?= $ui['td'] ?>"><?= (int) $row['views'] ?> / <?= (int) $row['clicks'] ?></td>
            <td class="<?= $ui['td'] ?>"><?= e($rate((int) $row['clicks'], (int) $row['views'])) ?></td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e(number_format((float) $row['revenue'], 3)) ?> TND</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
