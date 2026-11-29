<?php
/**
 * S6 Hedi - Administrator: add or edit a delivery type. Only the page content.
 * Variables: $type (?DeliveryTypeModel, null = new type), $kinds [kind => label], $errors, $old.
 */
$pageTitle = $type ? 'Edit ' . $type->getName() : 'Add a delivery type';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
// The value of a field: what the admin typed (after an error), otherwise the saved value.
$value = static fn (string $name, string $current): string => (string) ($old[$name] ?? $current);
$active = $old ? isset($old['is_active']) : ($type ? $type->isActive() : true);
$kind = $value('kind', $type ? $type->getKind() : 'drone');
?>
<div class="<?= $ui['card'] ?> p-5 sm:p-6">
  <form method="post" action="<?= e(route('admin-delivery-type-form')) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $type ? e((string) $type->getId()) : '0' ?>">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div>
        <label class="<?= $ui['label'] ?>" for="name">Name</label>
        <input class="<?= $field('name') ?>" type="text" id="name" name="name" maxlength="60"
               data-required data-min-length="3" data-max-length="60"
               value="<?= e($value('name', $type ? $type->getName() : '')) ?>">
        <?= $error('name', '3 to 60 characters, for example Drone.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="kind">Kind</label>
        <select class="<?= $field('kind') ?>" id="kind" name="kind" data-required>
          <?php foreach ($kinds as $key => $label) : ?>
            <option value="<?= e($key) ?>" <?= $key === $kind ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $error('kind') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="max_weight_grams">Max weight (grams)</label>
        <input class="<?= $field('max_weight_grams') ?>" type="text" inputmode="numeric" id="max_weight_grams" name="max_weight_grams"
               data-required data-integer data-min="1" data-max="100000"
               value="<?= e($value('max_weight_grams', $type ? (string) $type->getMaxWeightGrams() : '')) ?>">
        <?= $error('max_weight_grams', '1 to 100000 grams.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="max_distance_km">Max distance (km)</label>
        <input class="<?= $field('max_distance_km') ?>" type="text" inputmode="decimal" id="max_distance_km" name="max_distance_km"
               data-required data-number data-min="0.01" data-max="999"
               value="<?= e($value('max_distance_km', $type ? number_format($type->getMaxDistanceKm(), 2, '.', '') : '')) ?>">
        <?= $error('max_distance_km', '0.01 to 999 km.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="base_fee">Base fee (TND)</label>
        <input class="<?= $field('base_fee') ?>" type="text" inputmode="decimal" id="base_fee" name="base_fee"
               data-required data-number data-min="0.001" data-max="999"
               value="<?= e($value('base_fee', $type ? number_format($type->getBaseFee(), 3, '.', '') : '')) ?>">
        <?= $error('base_fee', 'For example 3.000') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="fee_per_km">Fee per km (TND)</label>
        <input class="<?= $field('fee_per_km') ?>" type="text" inputmode="decimal" id="fee_per_km" name="fee_per_km"
               data-required data-number data-min="0.001" data-max="999"
               value="<?= e($value('fee_per_km', $type ? number_format($type->getFeePerKm(), 3, '.', '') : '')) ?>">
        <?= $error('fee_per_km', 'For example 0.500') ?>
      </div>
    </div>
    <label class="mt-5 flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400" for="is_active">
      <input type="checkbox" class="size-4" id="is_active" name="is_active" value="1" <?= $active ? 'checked' : '' ?>>
      Active (offered to the customers)
    </label>
    <div class="mt-6 flex flex-wrap items-center gap-3">
      <button type="submit" class="<?= $ui['primary'] ?>"><?= $type ? 'Save the delivery type' : 'Add the delivery type' ?></button>
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-delivery-types')) ?>">Cancel</a>
    </div>
  </form>
</div>