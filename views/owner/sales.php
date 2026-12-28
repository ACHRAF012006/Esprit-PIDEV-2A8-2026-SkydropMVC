<?php
/**
 * S2 Mili - Shop owner: the sales of my shop. Only the page content.
 * Variables: $shop (?ShopModel), $ready (false while the orders part is not installed), $totals (?array of
 * OwnerSalesController::totals()), $products (rows of OwnerSalesController::byProduct()).
 */
$pageTitle = 'My sales';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
?>
<?php if ($shop === null || !$ready) : ?>
  <div class="<?= $ui['card'] ?> p-5 sm:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e($shop === null ? 'You have no shop yet' : 'No sales yet') ?></h3>
    <p class="<?= $ui['help'] ?> mt-1"><?= e($shop === null
        ? 'Create your shop first: once it is approved and customers order, your sales appear here.'
        : 'Your sales appear here once the orders part of SKYDROP is installed.') ?></p>
    <?php if ($shop === null) : ?>
      <a class="<?= $ui['primary'] ?> mt-4" href="<?= e(route('owner-shop')) ?>">Create my shop</a>
    <?php endif; ?>
  </div>
<?php else : ?>
<<<<<<< HEAD
=======
  <?php require VIEW_PATH . '/owner/sales-insights.php'; ?>
  <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-4">All-time sales · All products</h3>
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
  <?php
  $metrics = [
      ['Total revenue', money($totals['revenue']), 'bi-graph-up', $totals['orders'] - $totals['cancelled'] . ' order' . ($totals['orders'] - $totals['cancelled'] === 1 ? '' : 's') . ' not cancelled'],
      ['Earned', money($totals['earned']), 'bi-cash-coin', $totals['delivered'] . ' delivered order' . ($totals['delivered'] === 1 ? '' : 's')],
      ['Coming', money($totals['coming']), 'bi-hourglass-split', $totals['in_progress'] . ' order' . ($totals['in_progress'] === 1 ? '' : 's') . ' in progress'],
      ['Units sold', (string) array_sum(array_column($products, 'units')), 'bi-box-seam', $totals['cancelled'] . ' cancelled order' . ($totals['cancelled'] === 1 ? '' : 's') . ' not counted'],
  ];
  ?>
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 lg:grid-cols-4">
    <?php foreach ($metrics as [$label, $number, $icon, $note]) : ?>
      <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 dark:border-gray-800 dark:bg-white/3">
        <span class="ds-metric-label text-sm text-gray-500 dark:text-gray-400"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i><?= e($label) ?></span>
        <h4 class="mt-2 text-title-sm font-bold text-gray-800 dark:text-white/90"><?= e($number) ?></h4>
        <p class="<?= $ui['help'] ?> mt-1"><?= e($note) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="<?= $ui['help'] ?> mt-3">Total revenue = every order that is not cancelled. Earned = the delivered orders (the money is in). Coming = placed, preparing or ready.</p>

  <div class="<?= $ui['card'] ?> mt-6">
    <div class="px-5 py-4 sm:px-6">
      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Units sold of each product</h3>
      <p class="<?= $ui['help'] ?> mt-1">Best sellers first. Cancelled orders are not counted.</p>
    </div>
    <div class="max-w-full overflow-x-auto">
      <table class="min-w-full ds-table">
        <thead class="border-y border-gray-100 dark:border-white/5">
          <tr>
            <th class="<?= $ui['th'] ?>">Product</th>
            <th class="<?= $ui['th'] ?>">Price now</th>
            <th class="<?= $ui['th'] ?>">Units sold</th>
            <th class="<?= $ui['th'] ?>">Delivered</th>
            <th class="<?= $ui['th'] ?>">Amount</th>
            <th class="<?= $ui['th'] ?>">Stock left</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
          <?php if (!$products) : ?>
            <tr><td colspan="6" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">Your shop has no product yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($products as $p) : ?>
            <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
              <td class="px-5 py-4 text-start sm:px-6">
                <span class="<?= $ui['strong'] ?>"><?= e($p['name']) ?></span>
                <?php if (!$p['is_active']) : ?><span class="<?= $ui['badge'] ?> <?= $ui['status']['deactivated'] ?>">Hidden</span><?php endif; ?>
              </td>
              <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e(money($p['price'])) ?></td>
              <td class="<?= $ui['td'] ?>"><?= e((string) $p['units']) ?></td>
              <td class="<?= $ui['td'] ?>"><?= e((string) $p['delivered_units']) ?></td>
              <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e(money($p['amount'])) ?></td>
              <td class="<?= $ui['td'] ?>"><?= e((string) $p['stock']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($totals['discount'] > 0) : ?>
      <p class="<?= $ui['help'] ?> px-5 py-4 sm:px-6">The amounts are before the coupon discounts: <?= e(money($totals['discount'])) ?> of coupons in total, already taken out of the total revenue.</p>
    <?php endif; ?>
  </div>
<?php endif; ?>
