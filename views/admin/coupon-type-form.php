<?php
// S1 Achref - View: the form to add or edit a coupon type (admin). Given by AdminCouponTypeController:
// $id (0 = new type), $form (the values of the fields), $errors, $kinds (key => label), $freeKinds (kinds without a type), $pageTitle.
require VIEW_PATH . '/coupon-parts/admin-header.php'; // top of the page (head, sidebar, top bar, title)
require VIEW_PATH . '/partials/user-ui.php';         // the CSS classes of the back office ($ui)
?>
<div class="<?= $ui['card'] ?> p-5 sm:p-6">
  <?php if ($id == 0 && count($freeKinds) == 0) { ?>
    <p class="text-sm text-gray-500 dark:text-gray-400">Every kind of coupon already has a type. Edit an existing type instead.</p>
    <a class="<?= $ui['outline'] ?> mt-4" href="<?= e(route('admin-coupon-types')) ?>">Back to the coupon types</a>
  <?php } else { ?>
  <form method="post" action="<?= e(route('admin-coupon-type-form')) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div>
        <label class="<?= $ui['label'] ?>" for="key_name">Kind</label>
        <?php if ($id > 0) { ?>
          <input class="<?= $ui['input'] ?>" type="text" id="key_name" value="<?= e($kinds[$form['key_name']]) ?>" disabled>
          <p class="<?= $ui['help'] ?>">The kind cannot change: the coupons of this type rely on it.</p>
        <?php } else { ?>
          <select class="<?= $field('key_name') ?>" id="key_name" name="key_name" data-required>
            <option value="">Choose a kind</option>
            <?php foreach ($freeKinds as $key => $label) { ?>
              <option value="<?= e($key) ?>" <?php if ($key == $form['key_name']) { echo 'selected'; } ?>><?= e($label) ?></option>
            <?php } ?>
          </select>
          <?= $error('key_name', 'Free delivery coupons have no value; the other kinds need one.') ?>
        <?php } ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="name">Name</label>
        <input class="<?= $field('name') ?>" type="text" id="name" name="name" data-required data-min-length="3" data-max-length="60"
               value="<?= e($form['name']) ?>" maxlength="60" autocomplete="off">
        <?= $error('name') ?>
      </div>
      <div class="sm:col-span-2">
        <label class="<?= $ui['label'] ?>" for="description">Description (optional)</label>
        <input class="<?= $field('description') ?>" type="text" id="description" name="description" data-max-length="255"
               value="<?= e($form['description']) ?>" maxlength="255" autocomplete="off">
        <?= $error('description', 'What the customer gets, in a few words.') ?>
      </div>
    </div>
    <label class="mt-5 flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400" for="is_active">
      <input type="checkbox" class="size-4" id="is_active" name="is_active" value="1" <?php if ($form['is_active'] == 1) { echo 'checked'; } ?>>
      Active (coupons of this type can be used)
    </label>
    <div class="mt-6 flex flex-wrap items-center gap-3">
      <button type="submit" class="<?= $ui['primary'] ?>"><?php if ($id > 0) { echo 'Save the type'; } else { echo 'Add the type'; } ?></button>
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-coupon-types')) ?>">Cancel</a>
    </div>
  </form>
  <?php } ?>
</div>

<?php require VIEW_PATH . '/coupon-parts/admin-footer.php'; // bottom of the page (footer, scripts) ?>
