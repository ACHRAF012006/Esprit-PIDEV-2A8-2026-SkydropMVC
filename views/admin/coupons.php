<?php
// S1 Achref - View: the list of coupons (admin). Only HTML and the variables given by AdminCouponController::index():
// $coupons (rows of the JOIN), $statuses, $code, $status (the filters), $today.
$pageTitle = 'Coupons';
require VIEW_PATH . '/coupon-parts/admin-header.php'; // top of the page (head, sidebar, top bar, title)
require VIEW_PATH . '/partials/user-ui.php';         // the CSS classes of the back office ($ui)
?>
<div class="<?= $ui['card'] ?>">
  <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= count($coupons) ?> coupon(s)</h3>
    <div class="flex flex-wrap items-center gap-2">
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-coupon-types')) ?>">Coupon types</a>
      <a class="<?= $ui['primary'] ?>" href="<?= e(route('admin-coupon-form')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add a coupon</a>
    </div>
  </div>

  <!-- Filters -->
  <form method="get" action="<?= e(route('admin-coupons')) ?>" class="flex flex-wrap items-end gap-3 border-t border-gray-100 px-5 py-4 sm:px-6 dark:border-white/5">
    <input type="hidden" name="page" value="admin-coupons">
    <div>
      <label class="<?= $ui['label'] ?>" for="couponSearch">Code</label>
      <input class="<?= $ui['input'] ?>" type="search" id="couponSearch" name="q" value="<?= e($code) ?>" maxlength="20">
    </div>
    <div>
      <label class="<?= $ui['label'] ?>" for="couponStatus">Status</label>
      <select class="<?= $ui['input'] ?>" id="couponStatus" name="status">
        <option value="">Any status</option>
        <?php foreach ($statuses as $key => $label) { ?>
          <option value="<?= e($key) ?>" <?php if ($key == $status) { echo 'selected'; } ?>><?= e($label) ?></option>
        <?php } ?>
      </select>
    </div>
    <button type="submit" class="<?= $ui['outline'] ?>">Filter</button>
    <a class="sky-link text-sm font-medium" href="<?= e(route('admin-coupons')) ?>">Clear the filters</a>
  </form>

  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr>
          <th class="<?= $ui['th'] ?>">Code</th>
          <th class="<?= $ui['th'] ?>">Type</th>
          <th class="<?= $ui['th'] ?>">Value</th>
          <th class="<?= $ui['th'] ?>">Minimum order</th>
          <th class="<?= $ui['th'] ?>">Valid</th>
          <th class="<?= $ui['th'] ?>">Uses</th>
          <th class="<?= $ui['th'] ?>">Status</th>
          <th class="<?= $ui['th'] ?>">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (count($coupons) == 0) { ?>
          <tr><td colspan="8" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No coupon matches these filters.</td></tr>
        <?php } ?>

        <?php foreach ($coupons as $c) {
            // The status of the coupon today
            if ($c['is_active'] == 0) {
                $state = 'Deactivated';
            } elseif ($c['ends_at'] < $today) {
                $state = 'Expired';
            } elseif ($c['starts_at'] > $today) {
                $state = 'Not started';
            } else {
                $state = 'Running now';
            }
            // The value, written for its type
            if ($c['type_key'] == 'percent') {
                $value = (float) $c['value'] . ' %';
            } elseif ($c['type_key'] == 'fixed') {
                $value = money($c['value']);
            } else {
                $value = 'None';
            }
        ?>
          <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
            <td class="px-5 py-4 text-start sm:px-6"><span class="<?= $ui['strong'] ?>"><?= e($c['code']) ?></span></td>
            <td class="<?= $ui['td'] ?>"><?= e($c['type_name']) ?></td>
            <td class="<?= $ui['td'] ?>"><?= e($value) ?></td>
            <td class="<?= $ui['td'] ?>"><?php if ($c['min_order'] > 0) { echo e(money($c['min_order'])); } else { echo 'None'; } ?></td>
            <td class="<?= $ui['td'] ?>"><?= e($c['starts_at']) ?> to <?= e($c['ends_at']) ?></td>
            <td class="<?= $ui['td'] ?>"><?= $c['uses_count'] ?><?php if ($c['max_uses'] !== null) { echo ' / ' . $c['max_uses']; } ?></td>
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="<?= $ui['badge'] ?> <?php if ($state == 'Running now') { echo 'bg-green-50 text-green-600'; } else { echo $ui['status']['deactivated']; } ?>"><?= $state ?></span>
            </td>
            <td class="<?= $ui['td'] ?>">
              <div class="flex flex-wrap items-center gap-3">
                <a class="sky-link text-sm font-medium" href="<?= e(route('admin-coupon-form', ['id' => $c['id']])) ?>">Edit</a>
                <form method="post" action="<?= e(route('admin-coupon-toggle', ['id' => $c['id']])) ?>">
                  <?= csrf_field() ?>
                  <button type="submit" class="sky-link text-sm font-medium"><?php if ($c['is_active'] == 1) { echo 'Deactivate'; } else { echo 'Activate'; } ?></button>
                </form>
                <?php if ($c['uses_count'] == 0) { ?>
                  <form method="post" action="<?= e(route('admin-coupon-delete', ['id' => $c['id']])) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="sky-link text-sm font-medium" data-confirm="Delete the coupon <?= e($c['code']) ?>?">Delete</button>
                  </form>
                <?php } ?>
              </div>
            </td>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>

<?php require VIEW_PATH . '/coupon-parts/admin-footer.php'; // bottom of the page (footer, scripts) ?>
