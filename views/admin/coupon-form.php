<?php
// S1 Achref - View: the form to add or edit a coupon (admin). Given by AdminCouponController:
// $id (0 = new coupon), $form (the values of the fields), $errors (field => message), $types (rows), $usesCount, $pageTitle.
// The JavaScript checks are the data-... attributes (assets/js/forms.js); assets/js/coupons.js hides the value for free delivery.
require VIEW_PATH . '/coupon-parts/admin-header.php'; // top of the page (head, sidebar, top bar, title)
require VIEW_PATH . '/partials/user-ui.php';         // the CSS classes of the back office ($ui)
?>
<?php if (!$id) { ?>
  <form id="coupon-draft" method="post" action="<?= e(route('admin-coupon-draft')) ?>" class="<?= $ui['card'] ?> mb-5 p-5 sm:p-6">
    <?= csrf_field() ?>
    <label class="<?= $ui['label'] ?>" for="description">Describe a coupon for Gemini</label>
    <textarea id="description" name="description" required maxlength="1000" rows="3"
              class="<?= $ui['input'] ?>" style="height:auto"
              placeholder="Give 15% off orders of 50 TND or more with SAVE15 for the next 7 days, once per customer."></textarea>
    <p class="<?= $ui['help'] ?>">Gemini will receive this description and fill the fields below. Defaults are seven days from today, no minimum, no total limit and one use per customer.</p>
    <div class="mt-3 flex flex-wrap items-center gap-3">
      <button class="<?= $ui['outline'] ?>" type="submit">Generate draft</button>
      <span role="status" class="<?= $ui['strong'] ?>"></span>
      <a hidden class="text-sm underline" download="coupon.json">Download draft JSON</a>
    </div>
  </form>
<?php } ?>
<div class="<?= $ui['card'] ?> p-5 sm:p-6">
  <form method="post" action="<?= e(route('admin-coupon-form')) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div>
        <label class="<?= $ui['label'] ?>" for="code">Code</label>
        <input class="<?= $field('code') ?>" type="text" id="code" name="code" data-required data-min-length="3" data-max-length="20"
               data-pattern="^[A-Za-z0-9]{3,20}$" data-pattern-message="Use 3 to 20 letters or digits, no spaces."
               value="<?= e($form['code']) ?>" maxlength="20" autocomplete="off">
        <?= $error('code', 'Saved in capitals, for example WELCOME10.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="type_id">Type</label>
        <select class="<?= $field('type_id') ?>" id="type_id" name="type_id" data-required data-coupon-type>
          <option value="">Choose a type</option>
          <?php foreach ($types as $t) { ?>
            <option value="<?= $t['id'] ?>" data-kind="<?= e($t['key_name']) ?>" <?php if ($t['id'] == $form['type_id']) { echo 'selected'; } ?>>
              <?= e($t['name']) ?><?php if ($t['is_active'] == 0) { echo ' (inactive)'; } ?>
            </option>
          <?php } ?>
        </select>
        <?= $error('type_id') ?>
      </div>
      <div data-coupon-value>
        <label class="<?= $ui['label'] ?>" for="value">Value <span data-coupon-unit></span></label>
        <input class="<?= $field('value') ?>" type="text" inputmode="decimal" id="value" name="value" data-number
               value="<?= e($form['value']) ?>" autocomplete="off">
        <?= $error('value', 'A percentage from 1 to 100, or an amount in TND. Free delivery has no value.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="min_order">Minimum order in TND (optional)</label>
        <input class="<?= $field('min_order') ?>" type="text" inputmode="decimal" id="min_order" name="min_order" data-number data-min="0"
               value="<?= e($form['min_order']) ?>" autocomplete="off">
        <?= $error('min_order', 'Empty or 0: any order.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="starts_at">Starts on</label>
        <input class="<?= $field('starts_at') ?>" type="date" id="starts_at" name="starts_at" data-required value="<?= e($form['starts_at']) ?>">
        <?= $error('starts_at') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="ends_at">Ends on</label>
        <input class="<?= $field('ends_at') ?>" type="date" id="ends_at" name="ends_at" data-required data-after="starts_at" value="<?= e($form['ends_at']) ?>">
        <?= $error('ends_at', 'The coupon works until the end of this day.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="max_uses">Total uses allowed (optional)</label>
        <input class="<?= $field('max_uses') ?>" type="text" inputmode="numeric" id="max_uses" name="max_uses" data-integer data-min="1"
               value="<?= e($form['max_uses']) ?>" autocomplete="off">
        <?= $error('max_uses', 'Empty: no total limit. Used ' . $usesCount . ' time(s) so far.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="per_user_limit">Uses per customer (optional)</label>
        <input class="<?= $field('per_user_limit') ?>" type="text" inputmode="numeric" id="per_user_limit" name="per_user_limit" data-integer data-min="1"
               value="<?= e($form['per_user_limit']) ?>" autocomplete="off">
        <?= $error('per_user_limit', 'Empty: no limit per customer.') ?>
      </div>
    </div>
    <label class="mt-5 flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400" for="is_active">
      <input type="checkbox" class="size-4" id="is_active" name="is_active" value="1" <?php if ($form['is_active'] == 1) { echo 'checked'; } ?>>
      Active (customers can use it between its dates)
    </label>
    <div class="mt-6 flex flex-wrap items-center gap-3">
      <button type="submit" class="<?= $ui['primary'] ?>"><?php if ($id > 0) { echo 'Save the coupon'; } else { echo 'Add the coupon'; } ?></button>
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-coupons')) ?>">Cancel</a>
    </div>
  </form>
</div>

<?php require VIEW_PATH . '/coupon-parts/admin-footer.php'; // bottom of the page (footer, scripts) ?>
