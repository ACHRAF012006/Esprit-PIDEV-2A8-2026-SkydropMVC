<?php
/**
 * S5 Karim - Tile of the advertiser overview (slot "owner-dashboard"): my ads in numbers. A slot view has no controller
 * of its own: it asks OwnerAdController::dashboardSummary() (no SQL here). Nothing is shown to an account that cannot advertise.
 */
$adSummary = (new OwnerAdController())->dashboardSummary();
?>
<?php if ($adSummary !== null) : ?>
<div class="mb-6 overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-white/5 dark:bg-white/3">
  <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">My ads</h3>
    <div class="flex flex-wrap items-center gap-3">
      <a href="<?= e(route('owner-ad-stats')) ?>" class="sky-link text-sm font-medium">Statistics</a>
      <a href="<?= e(route('owner-ad-form')) ?>" class="sky-link text-sm font-medium">Create an ad</a>
    </div>
  </div>
  <dl class="grid grid-cols-2 gap-4 border-t border-gray-100 px-5 py-4 sm:grid-cols-3 sm:px-6 dark:border-white/5">
    <div><dt class="text-xs text-gray-500 dark:text-gray-400">Ads shown now</dt><dd class="text-title-sm font-bold text-gray-800 dark:text-white/90"><?= (int) $adSummary['active'] ?> / <?= (int) $adSummary['ads'] ?></dd></div>
    <div><dt class="text-xs text-gray-500 dark:text-gray-400">Views and clicks</dt><dd class="text-title-sm font-bold text-gray-800 dark:text-white/90"><?= (int) $adSummary['views'] ?> / <?= (int) $adSummary['clicks'] ?></dd></div>
    <div><dt class="text-xs text-gray-500 dark:text-gray-400">Click rate</dt><dd class="text-title-sm font-bold text-gray-800 dark:text-white/90"><?= e(number_format($adSummary['ctr'], 1)) ?> %</dd></div>
  </dl>
</div>
<?php endif; ?>
