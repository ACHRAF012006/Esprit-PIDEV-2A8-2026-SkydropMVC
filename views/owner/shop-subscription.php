<?php
// S2 Mili. Plan controls are separate from the shop edit form.
$recommended = $subscription['suggestion'];
$renewing = $subscription['enabled'];
?>
<div class="shop-plans">
  <section>
    <h3>Recommended plan</h3>
    <?php if ($recommended) : ?>
      <strong><?= e($recommended->getName()) ?> · <?= e(money($recommended->getMonthlyPrice())) ?>/month</strong>
    <?php endif; ?>
    <p><?= e((string) $subscription['products']) ?> product<?= $subscription['products'] === 1 ? '' : 's' ?> · <?= e((string) $subscription['sales']) ?> delivered order<?= $subscription['sales'] === 1 ? '' : 's' ?> in 30 days.
      We estimate you need space for <?= e((string) $subscription['target']) ?> products, including room to grow.</p>
    <?php if (!$recommended) : ?>
      <p>No active plan has that capacity.</p>
    <?php elseif ($recommended->getId() === $shop->getPlanId()) : ?>
      <p>Your current plan is the lowest priced option that fits.</p>
    <?php else : ?>
      <p>The lowest priced fit allows <?= e((string) $recommended->getMaxProducts()) ?> products. Review the selection below and save your shop to switch.</p>
      <button class="<?= e($ui['outline']) ?>" type="button" data-suggested-plan="<?= e((string) $recommended->getId()) ?>">Select <?= e($recommended->getName()) ?> in form</button>
    <?php endif; ?>
  </section>
  <section>
    <h3>Automatic renewal · <?= e($shop->getPlanName()) ?></h3>
    <strong><?= e($subscription['pause'] && $renewing ? 'Paused' : ($renewing ? 'On' : 'Off')) ?> · <?= e(money($subscription['price'])) ?>/month</strong>
    <?php if ($subscription['pause']) : ?>
      <p><?= e($subscription['pause']) ?></p>
    <?php else : ?>
      <p><?= $renewing ? 'Next payment due' : 'First payment if enabled' ?> <?= e($subscription['due']) ?> from your simulated wallet.
        Balance <a class="sky-link" href="<?= e(route('my-wallet')) ?>"><?= e(money($subscription['balance'])) ?></a>.</p>
      <p>Changing plans turns renewal off. A price change pauses payment. Insufficient funds are retried daily.</p>
      <?php if ($subscription['balance'] < $subscription['price']) : ?>
        <p><a class="sky-link" href="<?= e(route('my-wallet')) ?>">Top up</a> to cover the monthly price.</p>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($renewing || !$subscription['pause']) : ?>
      <form method="post" action="<?= e(route('shop-renewal')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="plan" value="<?= e((string) $shop->getPlanId()) ?>">
        <input type="hidden" name="price" value="<?= e(number_format($subscription['price'], 3, '.', '')) ?>">
        <button type="submit" class="<?= e($renewing ? $ui['outline'] : $ui['primary']) ?>" name="renewal" value="<?= $renewing ? 'disable' : 'enable' ?>"
            data-confirm="<?= e($renewing ? 'Turn off monthly renewal?' : 'Pay ' . money($subscription['price']) . ' monthly from your wallet starting ' . $subscription['due'] . '?') ?>">
          <?= $renewing ? 'Turn off renewal' : 'Enable monthly renewal' ?>
        </button>
      </form>
    <?php endif; ?>
  </section>
</div>
