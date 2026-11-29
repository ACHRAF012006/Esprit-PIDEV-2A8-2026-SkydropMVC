<?php
/**
 * S6 Hedi - Administrator: add or edit a vehicle. Only the page content.
 * Variables: $vehicle (?VehicleModel, null = new vehicle), $types (DeliveryTypeModel[]), $errors, $old.
 * The base position is picked on the map (assets/js/delivery-maps.js) or typed in the two fields.
 */
$pageTitle = $vehicle ? 'Edit ' . $vehicle->getCode() : 'Add a vehicle';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
// The value of a field: what the admin typed (after an error), otherwise the saved value.
$value = static fn (string $name, string $current): string => (string) ($old[$name] ?? $current);
$typeId = (int) $value('type_id', $vehicle ? (string) $vehicle->getTypeId() : '0');
?>
<div class="<?= $ui['card'] ?> p-5 sm:p-6">
  <form method="post" action="<?= e(route('admin-vehicle-form')) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $vehicle ? e((string) $vehicle->getId()) : '0' ?>">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div>
        <label class="<?= $ui['label'] ?>" for="type_id">Delivery type</label>
        <select class="<?= $field('type_id') ?>" id="type_id" name="type_id" data-required>
          <option value="">Choose a type</option>
          <?php foreach ($types as $t) : ?>
            <option value="<?= e((string) $t->getId()) ?>" <?= $t->getId() === $typeId ? 'selected' : '' ?>>
              <?= e($t->getName()) ?><?= $t->isActive() ? '' : ' (inactive)' ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?= $error('type_id') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="code">Code</label>
        <input class="<?= $field('code') ?>" type="text" id="code" name="code" maxlength="4"
               data-required data-pattern="<?= e(AdminVehicleController::CODE_PATTERN) ?>" data-pattern-message="<?= e(AdminVehicleController::CODE_MESSAGE) ?>"
               value="<?= e($value('code', $vehicle ? $vehicle->getCode() : '')) ?>">
        <?= $error('code', 'A capital letter, a dash and 2 digits, for example D-03.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="battery_percent">Battery (%)</label>
        <input class="<?= $field('battery_percent') ?>" type="text" inputmode="numeric" id="battery_percent" name="battery_percent"
               data-required data-integer data-min="0" data-max="100"
               value="<?= e($value('battery_percent', $vehicle ? (string) $vehicle->getBatteryPercent() : '100')) ?>">
        <?= $error('battery_percent', '0 to 100.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="base_name">Base name</label>
        <input class="<?= $field('base_name') ?>" type="text" id="base_name" name="base_name" maxlength="60"
               data-required data-min-length="3" data-max-length="60"
               value="<?= e($value('base_name', $vehicle ? $vehicle->getBaseName() : '')) ?>">
        <?= $error('base_name', 'For example Base Tunis Centre.') ?>
      </div>
    </div>

    <h4 class="mt-6 text-base font-semibold text-gray-800 dark:text-white/90">
      Base position <span class="simulation-badge">Simulation</span>
    </h4>
    <p class="<?= $ui['help'] ?>">Click on the map to place the base, or type the latitude and longitude.</p>
    <div class="delivery-map mt-3" data-map-picker data-lat-input="base_lat" data-lng-input="base_lng" hidden></div>
    <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div>
        <label class="<?= $ui['label'] ?>" for="base_lat">Latitude</label>
        <input class="<?= $field('base_lat') ?>" type="text" inputmode="decimal" id="base_lat" name="base_lat"
               data-required data-number data-min="-90" data-max="90"
               value="<?= e($value('base_lat', $vehicle ? number_format($vehicle->getBaseLat(), 6, '.', '') : '36.806500')) ?>">
        <?= $error('base_lat') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="base_lng">Longitude</label>
        <input class="<?= $field('base_lng') ?>" type="text" inputmode="decimal" id="base_lng" name="base_lng"
               data-required data-number data-min="-180" data-max="180"
               value="<?= e($value('base_lng', $vehicle ? number_format($vehicle->getBaseLng(), 6, '.', '') : '10.181500')) ?>">
        <?= $error('base_lng') ?>
      </div>
    </div>
    <?php if (!$vehicle) : ?>
      <p class="mt-4 <?= $ui['help'] ?>">A new vehicle starts idle. Change its status later from the list.</p>
    <?php endif; ?>
    <div class="mt-6 flex flex-wrap items-center gap-3">
      <button type="submit" class="<?= $ui['primary'] ?>"><?= $vehicle ? 'Save the vehicle' : 'Add the vehicle' ?></button>
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-vehicles')) ?>">Cancel</a>
    </div>
  </form>
</div>