<?php
/**
 * S2 Mili - Shop owner: my shop (status, review note) and its form, to create it or to edit it. Only the page content.
 * Variables: $shop (?ShopModel, null = no shop yet), $plans (ShopPlanModel[] active plans), $errors, $old,
 * $hours [day => [opens, closes]] (open days), $days [day => name], $hoursMessage, $hoursRequiredMessage, $noDayMessage,
 * $phonePattern, $phoneMessage, $timePattern, $timeMessage, $maxLogoBytes, $logoTypes, $logoSizeMessage,
 * $logoTypeMessage (same rules as OwnerShopController).
 */
$pageTitle = $shop ? 'My shop' : 'Create my shop';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
$value = static fn (string $name, string $current): string => (string) ($old[$name] ?? $current);
$planId = $value('plan_id', $shop ? (string) $shop->getPlanId() : '');
$statusClass = ['approved' => 'open', 'pending' => 'ending', 'rejected' => 'closed'];
$textarea = str_replace('h-11', 'h-auto', isset($errors['description']) ? $ui['input_error'] : $ui['input']);
$logo = $shop ? $shop->getLogo() : null;
// Hours table: after an error, what the owner typed; otherwise my shop's hours (or the proposed ones for a new shop).
$oldHours = isset($old['hours']) && is_array($old['hours']) ? $old['hours'] : null;
$timeInput = static fn (bool $wrong): string => str_replace('w-full', 'w-36', $wrong ? $ui['input_error'] : $ui['input']);
?>
<div class="shop-editor">
  <?php require VIEW_PATH . '/owner/shop-header.php'; ?>
  <?php require VIEW_PATH . '/owner/shop-subscription.php'; ?>
  <form class="shop-settings" method="post" action="<?= e(route('owner-shop')) ?>" enctype="multipart/form-data" novalidate data-validate data-shop-hours>
    <?= csrf_field() ?>
    <section class="shop-section" aria-labelledby="detailsTitle">
      <h3 class="shop-heading" id="detailsTitle"><i class="bi bi-shop" aria-hidden="true"></i> Shop details</h3>
      <?php if ($shop?->getStatus() === 'approved') : ?>
        <p class="shop-tip">A new name, logo or cover photo will send your shop back for approval.</p>
      <?php endif; ?>
      <div class="shop-fields">
        <div>
          <label class="<?= e((string) ($ui['label'])) ?>" for="name">Shop name</label>
          <input class="<?= e((string) ($field('name'))) ?>" type="text" id="name" name="name" data-required data-min-length="3" data-max-length="80"
                 value="<?= e($value('name', $shop ? $shop->getName() : '')) ?>" maxlength="80" autocomplete="organization">
          <?= $error('name', '3 to 80 characters, not used by another shop.') ?>
        </div>
        <div>
          <label class="<?= e((string) ($ui['label'])) ?>" for="plan_id">Plan</label>
          <select class="<?= e((string) ($field('plan_id'))) ?>" id="plan_id" name="plan_id" data-required>
            <option value="">Choose a plan</option>
            <?php foreach ($plans as $plan) : ?>
              <option data-name="<?= e($plan->getName()) ?>" value="<?= e((string) $plan->getId()) ?>" <?= e((string) ((string) $plan->getId() === $planId ? 'selected' : '')) ?>>
                <?= e($plan->getName()) ?>: <?= e(number_format($plan->getMonthlyPrice(), 3)) ?> TND per month, up to <?= e((string) ((int) $plan->getMaxProducts())) ?> products
              </option>
            <?php endforeach; ?>
          </select>
          <?= $error('plan_id', 'Save your shop to apply the selected plan.') ?>
        </div>
        <div class="shop-description">
          <label class="<?= e((string) ($ui['label'])) ?>" for="description">Description (optional)</label>
          <textarea class="<?= e((string) ($textarea)) ?>" id="description" name="description" rows="3" data-max-length="500" maxlength="500"><?= e($value('description', $shop ? (string) $shop->getDescription() : '')) ?></textarea>
          <?= $error('description', 'At most 500 characters.') ?>
        </div>
      </div>
    </section>
    <section class="shop-section" aria-labelledby="locationTitle">
      <h3 class="shop-heading" id="locationTitle"><i class="bi bi-geo-alt" aria-hidden="true"></i> Location and contact</h3>
      <div class="shop-fields">
        <div>
          <label class="<?= e((string) ($ui['label'])) ?>" for="phone">Phone (optional)</label>
          <input class="<?= e((string) ($field('phone'))) ?>" type="tel" id="phone" name="phone"
                 data-pattern="<?= e($phonePattern) ?>" data-pattern-message="<?= e($phoneMessage) ?>"
                 value="<?= e($value('phone', $shop ? (string) $shop->getPhone() : '')) ?>" maxlength="20" autocomplete="tel">
          <?= $error('phone', '8 digits, optionally after +216, without spaces.') ?>
        </div>
        <div>
          <label class="<?= e((string) ($ui['label'])) ?>" for="address">Address (optional)</label>
          <input class="<?= e((string) ($field('address'))) ?>" type="text" id="address" name="address" data-max-length="160"
                 value="<?= e($value('address', $shop ? (string) $shop->getAddress() : '')) ?>" maxlength="160" autocomplete="street-address">
          <?= $error('address') ?>
        </div>
        <div>
          <label class="<?= e((string) ($ui['label'])) ?>" for="lat">Latitude (optional)</label>
          <input class="<?= e((string) ($field('lat'))) ?>" type="text" inputmode="decimal" id="lat" name="lat" data-number data-min="-90" data-max="90"
                 value="<?= e($value('lat', $shop && $shop->getLat() !== null ? (string) $shop->getLat() : '')) ?>" maxlength="12">
          <?= $error('lat', 'For example 36.8381 (Tunis). Right-click the place on openstreetmap.org to read it.') ?>
        </div>
        <div>
          <label class="<?= e((string) ($ui['label'])) ?>" for="lng">Longitude (optional)</label>
          <input class="<?= e((string) ($field('lng'))) ?>" type="text" inputmode="decimal" id="lng" name="lng" data-number data-min="-180" data-max="180"
                 value="<?= e($value('lng', $shop && $shop->getLng() !== null ? (string) $shop->getLng() : '')) ?>" maxlength="12">
          <?= $error('lng', 'For example 10.2420 (Tunis).') ?>
        </div>
      </div>
    </section>
    <?php require VIEW_PATH . '/owner/shop-branding.php'; ?>
    <fieldset class="shop-section" data-hours-table data-time-pattern="<?= e($timePattern) ?>" data-time-message="<?= e($timeMessage) ?>"
              data-hours-message="<?= e($hoursMessage) ?>" data-required-message="<?= e($hoursRequiredMessage) ?>" data-no-day-message="<?= e($noDayMessage) ?>">
      <legend class="shop-heading"><i class="bi bi-clock" aria-hidden="true"></i> Opening hours</legend>
      <p class="shop-tip">Switch on the days your shop is open. Times use the local time in Tunisia.</p>
      <div class="mt-3 divide-y divide-gray-100 rounded-lg border border-gray-100 px-3 dark:divide-white/5 dark:border-white/5">
        <?php foreach ($days as $day => $dayName) :
            $open = $oldHours !== null ? isset($oldHours[$day]['open']) : isset($hours[$day]);
            $opens = (string) ($oldHours !== null ? ($oldHours[$day]['opens'] ?? '') : ($hours[$day][0] ?? ''));
            $closes = (string) ($oldHours !== null ? ($oldHours[$day]['closes'] ?? '') : ($hours[$day][1] ?? ''));
            $wrong = isset($errors['hours_' . $day]);
            ?>
          <div class="py-3" data-hours-day="<?= e((string) $day) ?>">
            <div class="shop-day">
              <label class="flex w-36 items-center gap-2 text-sm font-medium text-gray-800 dark:text-white/90" for="hours_<?= e((string) $day) ?>_open">
                <input type="checkbox" class="shop-switch" role="switch" id="hours_<?= e((string) $day) ?>_open" name="hours[<?= e((string) $day) ?>][open]" value="1" data-hours-open<?= e($open ? ' checked' : '') ?>>
                <?= e($dayName) ?>
              </label>
              <span class="shop-day-closed">Closed</span>
              <label class="sr-only" for="hours_<?= e((string) $day) ?>_opens"><?= e($dayName) ?>: opens at</label>
              <input class="<?= e($timeInput($wrong)) ?>" type="time" id="hours_<?= e((string) $day) ?>_opens" name="hours[<?= e((string) $day) ?>][opens]"
                     value="<?= e(substr($opens, 0, 5)) ?>" data-hours-opens<?= e($open ? '' : ' disabled') ?>>
              <span class="text-sm text-gray-500 dark:text-gray-400">to</span>
              <label class="sr-only" for="hours_<?= e((string) $day) ?>_closes"><?= e($dayName) ?>: closes at</label>
              <input class="<?= e($timeInput($wrong)) ?>" type="time" id="hours_<?= e((string) $day) ?>_closes" name="hours[<?= e((string) $day) ?>][closes]"
                     value="<?= e(substr($closes, 0, 5)) ?>" data-hours-closes<?= e($open ? '' : ' disabled') ?>>
            </div>
            <?= $error('hours_' . $day) ?>
          </div>
        <?php endforeach; ?>
      </div>
      <?= $error('hours') ?>
      <button type="button" class="<?= e((string) ($ui['outline'])) ?> mt-3" data-copy-hours>Use Monday's hours for every open day</button>
    </fieldset>
    <div class="shop-save">
      <button type="submit" class="<?= e((string) ($ui['primary'])) ?>"><?= e((string) ($shop ? 'Save my shop' : 'Create my shop')) ?></button>
      <a class="<?= e((string) ($ui['outline'])) ?>" href="<?= e(route('owner-dashboard')) ?>">Cancel</a>
    </div>
  </form>
</div>
