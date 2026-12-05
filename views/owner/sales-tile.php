<?php
/**
 * S2 Mili - Tile of the owner overview (slot "owner-dashboard"): total revenue and earned money of my shop.
 * Shown to shop owners with a shop, once the orders part is installed. The overview page belongs to another part
 * and passes only $user, so the numbers come from OwnerSalesController::totals() (the SQL stays in the controller).
 * Variables: $user (UserModel, the signed-in account).
 */
if ($user->getRole() !== 'shop_owner' || (new ShopController())->ofOwner($user->getId()) === null) {
    return;
}
$sales = new OwnerSalesController();
if (!$sales->ordersReady()) {
    return;
}
$totals = $sales->totals($user->getId());
?>
<div class="mb-6 rounded-2xl border border-gray-200 bg-white p-5 md:p-6 dark:border-gray-800 dark:bg-white/3">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <span class="ds-metric-label text-sm text-gray-500 dark:text-gray-400"><i class="bi bi-graph-up" aria-hidden="true"></i>My sales</span>
      <h4 class="mt-2 text-lg font-semibold text-gray-800 dark:text-white/90">Total revenue: <?= e(money($totals['revenue'])) ?></h4>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Earned: <?= e(money($totals['earned'])) ?> (<?= e((string) $totals['delivered']) ?> delivered) · Coming: <?= e(money($totals['coming'])) ?></p>
    </div>
    <a href="<?= e(route('owner-sales')) ?>" class="sky-link text-sm font-medium">See my sales</a>
  </div>
</div>
