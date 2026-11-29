<?php
/**
 * S5 Karim - Simulated payment of an approved ad. No card number or bank detail is asked: the advertiser chooses a
 * method and confirms; the server marks the ad as paid with a reference "SIM-...". Only the page content.
 * Variables: $ad (AdModel), $methods [key => label], $errors, $old.
 */
$pageTitle = 'Pay an ad';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
$method = (string) ($old['payment_method'] ?? 'card');
?>
<div class="grid grid-cols-12 gap-6">
  <div class="<?= $ui['card'] ?> col-span-12 p-5 sm:p-6 xl:col-span-7">
    <p class="ds-note"><strong>Simulation.</strong> No money is taken and no card number is asked: this page only shows how the payment step works.</p>
    <form class="mt-5" method="post" action="<?= e(route('owner-ad-pay', ['id' => $ad->getId()])) ?>" novalidate data-validate>
      <?= csrf_field() ?>
      <fieldset>
        <legend class="<?= $ui['label'] ?>">Payment method</legend>
        <div class="flex flex-col gap-3">
          <?php foreach ($methods as $key => $label) : ?>
            <label class="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400">
              <input type="radio" name="payment_method" value="<?= e($key) ?>" <?= $key === $method ? 'checked' : '' ?>>
              <?= e($label) ?>
            </label>
          <?php endforeach; ?>
        </div>
        <?= $error('payment_method') ?>
      </fieldset>
      <div class="mt-5">
        <label class="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400" for="accept">
          <input type="checkbox" id="accept" name="accept" value="1" data-required>
          I confirm the payment of <?= e(number_format($ad->getTotalPrice(), 3)) ?> TND for this ad.
        </label>
        <?= $error('accept') ?>
      </div>
      <div class="mt-6 flex flex-wrap items-center gap-3">
        <button type="submit" class="<?= $ui['primary'] ?>">Pay <?= e(number_format($ad->getTotalPrice(), 3)) ?> TND</button>
        <a class="<?= $ui['outline'] ?>" href="<?= e(route('owner-ad', ['id' => $ad->getId()])) ?>">Cancel</a>
      </div>
    </form>
  </div>

  <div class="<?= $ui['card'] ?> col-span-12 p-5 sm:p-6 xl:col-span-5">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Order summary</h3>
    <dl class="mt-4 flex flex-col gap-3">
      <div class="flex items-center justify-between gap-3"><dt class="<?= $ui['small'] ?>">Ad</dt><dd class="<?= $ui['strong'] ?>"><?= e($ad->getTitle()) ?></dd></div>
      <div class="flex items-center justify-between gap-3"><dt class="<?= $ui['small'] ?>">Placement</dt><dd class="<?= $ui['strong'] ?>"><?= e($ad->getPlacementName()) ?></dd></div>
      <div class="flex items-center justify-between gap-3"><dt class="<?= $ui['small'] ?>">Area</dt><dd class="<?= $ui['strong'] ?>"><?= e($ad->getArea()) ?></dd></div>
      <div class="flex items-center justify-between gap-3"><dt class="<?= $ui['small'] ?>">Dates</dt><dd class="<?= $ui['strong'] ?>"><?= e($ad->getStartsAt()) ?> to <?= e($ad->getEndsAt()) ?></dd></div>
      <div class="flex items-center justify-between gap-3"><dt class="<?= $ui['small'] ?>">Duration</dt><dd class="<?= $ui['strong'] ?>"><?= (int) $ad->getDurationDays() ?> days</dd></div>
      <div class="flex items-center justify-between gap-3 border-t border-gray-100 pt-3 dark:border-white/5"><dt class="<?= $ui['strong'] ?>">Total</dt>
        <dd class="text-title-sm font-bold text-gray-800 dark:text-white/90"><?= e(number_format($ad->getTotalPrice(), 3)) ?> TND</dd></div>
    </dl>
  </div>
</div>
