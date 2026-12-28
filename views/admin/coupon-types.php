<?php
// S1 Achref - View: the list of coupon types (admin). Given by AdminCouponTypeController::index():
// $types (rows with coupon_count), $kinds (key => label), $canAdd (true if a kind has no type yet).
$pageTitle = 'Coupon types';
require VIEW_PATH . '/coupon-parts/admin-header.php'; // top of the page (head, sidebar, top bar, title)
require VIEW_PATH . '/partials/user-ui.php';         // the CSS classes of the back office ($ui)
?>
<div class="<?= $ui['card'] ?>">
  <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= count($types) ?> coupon type(s)</h3>
    <div class="flex flex-wrap items-center gap-2">
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-coupons')) ?>">Coupons</a>
      <?php if ($canAdd) { ?>
        <a class="<?= $ui['primary'] ?>" href="<?= e(route('admin-coupon-type-form')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add a coupon type</a>
      <?php } ?>
    </div>
  </div>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr>
          <th class="<?= $ui['th'] ?>">Type</th>
          <th class="<?= $ui['th'] ?>">Kind</th>
          <th class="<?= $ui['th'] ?>">Needs a value</th>
          <th class="<?= $ui['th'] ?>">Coupons</th>
          <th class="<?= $ui['th'] ?>">Status</th>
          <th class="<?= $ui['th'] ?>">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (count($types) == 0) { ?>
          <tr><td colspan="6" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No coupon type yet. Add one to create coupons.</td></tr>
        <?php } ?>
        <?php foreach ($types as $t) { ?>
          <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="<?= $ui['strong'] ?>"><?= e($t['name']) ?></span>
              <span class="<?= $ui['small'] ?>"><?= e($t['description']) ?></span>
            </td>
            <td class="<?= $ui['td'] ?>"><?= e($kinds[$t['key_name']]) ?></td>
            <td class="<?= $ui['td'] ?>"><?php if ($t['needs_value'] == 1) { echo 'Yes'; } else { echo 'No'; } ?></td>
            <td class="<?= $ui['td'] ?>"><?= $t['coupon_count'] ?></td>
            <td class="px-5 py-4 text-start sm:px-6">
              <?php if ($t['is_active'] == 1) { ?>
                <span class="<?= $ui['badge'] ?> <?= $ui['status']['active'] ?>">Active</span>
              <?php } else { ?>
                <span class="<?= $ui['badge'] ?> <?= $ui['status']['deactivated'] ?>">Inactive</span>
              <?php } ?>
            </td>
            <td class="<?= $ui['td'] ?>">
              <div class="flex flex-wrap items-center gap-3">
                <a class="sky-link text-sm font-medium" href="<?= e(route('admin-coupon-type-form', ['id' => $t['id']])) ?>">Edit</a>
                <?php if ($t['coupon_count'] == 0) { ?>
                  <form method="post" action="<?= e(route('admin-coupon-type-delete', ['id' => $t['id']])) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="sky-link text-sm font-medium" data-confirm="Delete the coupon type <?= e($t['name']) ?>?">Delete</button>
                  </form>
                <?php } else { ?>
                  <span class="<?= $ui['small'] ?>">In use, cannot be deleted</span>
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
