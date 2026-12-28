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
<<<<<<< HEAD
$statusClass = [
    'pending' => 'bg-orange-50 text-orange-600 dark:bg-orange-500/15 dark:text-orange-400',
    'approved' => 'bg-green-50 text-green-600 dark:bg-green-500/15 dark:text-green-400',
    'rejected' => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400',
];
=======
$statusClass = ['approved' => 'open', 'pending' => 'ending', 'rejected' => 'closed'];
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
$textarea = str_replace('h-11', 'h-auto', isset($errors['description']) ? $ui['input_error'] : $ui['input']);
$logo = $shop ? $shop->getLogo() : null;
// Hours table: after an error, what the owner typed; otherwise my shop's hours (or the proposed ones for a new shop).
$oldHours = isset($old['hours']) && is_array($old['hours']) ? $old['hours'] : null;
$timeInput = static fn (bool $wrong): string => str_replace('w-full', 'w-36', $wrong ? $ui['input_error'] : $ui['input']);
?>
<<<<<<< HEAD
<div class="<?= e((string) ($ui['card'])) ?> mb-6 p-5 sm:p-6">
  <?php if ($shop === null) : ?>
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">You have no shop yet</h3>
    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Fill in the form below. Your shop starts as "Waiting for approval" and appears in the shop list once an administrator approves it.</p>
  <?php else : ?>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e($shop->getName()) ?></h3>
        <p class="<?= e((string) ($ui['small'])) ?>"><?= e($shop->getPlanName()) ?> plan, created on <?= e(substr($shop->getCreatedAt(), 0, 10)) ?></p>
      </div>
      <span class="<?= e((string) ($ui['badge'])) ?> <?= e((string) ($statusClass[$shop->getStatus()] ?? '')) ?>"><?= e($shop->getStatusLabel()) ?></span>
    </div>
    <?php if ($shop->getStatus() === 'pending') : ?>
      <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">An administrator checks your shop. It is hidden from the shop list until it is approved.</p>
    <?php elseif ($shop->getStatus() === 'approved') : ?>
      <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">
        Customers can see your shop. If you change its name, it must be approved again.
        <a class="sky-link font-medium" href="<?= e(route('shop', ['id' => $shop->getId()])) ?>">See my shop page</a>
      </p>
    <?php else : ?>
      <div class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-600 dark:bg-red-500/15 dark:text-red-400">
        <strong>Note of the administrator:</strong> <?= e((string) $shop->getReviewNote()) ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div class="<?= e((string) ($ui['card'])) ?> p-5 sm:p-6">
  <form method="post" action="<?= e(route('owner-shop')) ?>" enctype="multipart/form-data" novalidate data-validate data-shop-hours>
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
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
            <option value="<?= e((string) ((int) $plan->getId())) ?>" <?= e((string) ((string) $plan->getId() === $planId ? 'selected' : '')) ?>>
              <?= e($plan->getName()) ?>: <?= e(number_format($plan->getMonthlyPrice(), 3)) ?> TND per month, up to <?= e((string) ((int) $plan->getMaxProducts())) ?> products
            </option>
          <?php endforeach; ?>
        </select>
        <?= $error('plan_id', 'A higher plan shows your shop earlier in the list.') ?>
      </div>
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
    <fieldset class="mt-5" data-hours-table data-time-pattern="<?= e($timePattern) ?>" data-time-message="<?= e($timeMessage) ?>"
              data-hours-message="<?= e($hoursMessage) ?>" data-required-message="<?= e($hoursRequiredMessage) ?>" data-no-day-message="<?= e($noDayMessage) ?>">
      <legend class="<?= e((string) ($ui['label'])) ?>">Opening hours</legend>
      <p class="<?= e((string) ($ui['help'])) ?>">Tick the days your shop is open. A day that is not ticked is shown as closed.</p>
=======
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
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
      <div class="mt-3 divide-y divide-gray-100 rounded-lg border border-gray-100 px-3 dark:divide-white/5 dark:border-white/5">
        <?php foreach ($days as $day => $dayName) :
            $open = $oldHours !== null ? isset($oldHours[$day]['open']) : isset($hours[$day]);
            $opens = (string) ($oldHours !== null ? ($oldHours[$day]['opens'] ?? '') : ($hours[$day][0] ?? ''));
            $closes = (string) ($oldHours !== null ? ($oldHours[$day]['closes'] ?? '') : ($hours[$day][1] ?? ''));
            $wrong = isset($errors['hours_' . $day]);
            ?>
          <div class="py-3" data-hours-day="<?= e((string) $day) ?>">
<<<<<<< HEAD
            <div class="flex flex-wrap items-center gap-3">
              <label class="flex w-36 items-center gap-2 text-sm font-medium text-gray-800 dark:text-white/90" for="hours_<?= e((string) $day) ?>_open">
                <input type="checkbox" class="size-4" id="hours_<?= e((string) $day) ?>_open" name="hours[<?= e((string) $day) ?>][open]" value="1" data-hours-open<?= e($open ? ' checked' : '') ?>>
                <?= e($dayName) ?>
              </label>
=======
            <div class="shop-day">
              <label class="flex w-36 items-center gap-2 text-sm font-medium text-gray-800 dark:text-white/90" for="hours_<?= e((string) $day) ?>_open">
                <input type="checkbox" class="shop-switch" role="switch" id="hours_<?= e((string) $day) ?>_open" name="hours[<?= e((string) $day) ?>][open]" value="1" data-hours-open<?= e($open ? ' checked' : '') ?>>
                <?= e($dayName) ?>
              </label>
              <span class="shop-day-closed">Closed</span>
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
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
<<<<<<< HEAD
    <div class="mt-5">
      <label class="<?= e((string) ($ui['label'])) ?>" for="logo"><?= e($logo === null ? 'Logo' : 'New logo (optional)') ?></label>
      <div class="flex flex-wrap items-center gap-4">
        <?php if ($logo !== null) : ?>
          <img class="size-16 shrink-0 rounded-lg border border-gray-200 bg-white object-contain p-1 dark:border-gray-800"
               src="<?= e(url(ShopController::LOGO_DIR . '/' . $logo)) ?>" alt="Current logo of <?= e($shop->getName()) ?>">
        <?php endif; ?>
        <div class="min-w-0 flex-1">
          <input class="<?= e((string) ($field('logo'))) ?>" type="file" id="logo" name="logo" accept="<?= e(implode(',', $logoTypes)) ?>"
                 data-shop-logo data-max-bytes="<?= e((string) $maxLogoBytes) ?>" data-types="<?= e(implode(',', $logoTypes)) ?>"
                 data-size-message="<?= e($logoSizeMessage) ?>" data-type-message="<?= e($logoTypeMessage) ?>"<?= e($logo === null ? ' data-required' : '') ?>>
          <?= $error('logo', $logo === null
              ? 'JPG, PNG or WEBP, 2 MB or less. The administrator sees it before approving your shop.'
              : 'Leave it empty to keep the current logo. A new logo must be approved again.') ?>
        </div>
      </div>
    </div>
    <?php $cover = $shop ? $shop->getCover() : null; ?>
    <div class="mt-5">
      <label class="<?= e((string) ($ui['label'])) ?>" for="cover"><?= e($cover === null ? 'Cover photo (optional)' : 'New cover photo (optional)') ?></label>
      <?php if ($cover !== null) : ?>
        <img class="pr-owner-cover" src="<?= e(url(ShopController::LOGO_DIR . '/' . $cover)) ?>" alt="Current cover photo of <?= e($shop->getName()) ?>">
        <label class="pr-owner-photo-opt pr-owner-photo-remove"><input type="checkbox" name="remove_cover" value="1"> Remove the cover photo</label>
      <?php endif; ?>
      <input class="<?= e((string) ($field('cover'))) ?> pr-owner-file" type="file" id="cover" name="cover" accept="<?= e(implode(',', $logoTypes)) ?>">
      <?= $error('cover', 'The wide photo at the top of your shop page (your shop front, your products...). JPG, PNG or WEBP, 2 MB or less, best around 1600 x 400. A new cover must be approved again.') ?>
    </div>
    <div class="mt-5">
      <label class="<?= e((string) ($ui['label'])) ?>" for="description">Description (optional)</label>
      <textarea class="<?= e((string) ($textarea)) ?>" id="description" name="description" rows="3" data-max-length="500" maxlength="500"><?= e($value('description', $shop ? (string) $shop->getDescription() : '')) ?></textarea>
      <?= $error('description', 'At most 500 characters.') ?>
    </div>
    <div class="mt-6 flex flex-wrap items-center gap-3">
=======
    <div class="shop-save">
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
      <button type="submit" class="<?= e((string) ($ui['primary'])) ?>"><?= e((string) ($shop ? 'Save my shop' : 'Create my shop')) ?></button>
      <a class="<?= e((string) ($ui['outline'])) ?>" href="<?= e(route('owner-dashboard')) ?>">Cancel</a>
    </div>
  </form>
</div>
