<?php
// Plan selections update the shop form. Renewal has its own POST for the saved plan.
$recommended = $subscription['suggestion'] ?? null;
$renewing = $subscription['enabled'] ?? false;
?>
<section class="shop-plans" aria-labelledby="planTitle">
  <div class="shop-plan-heading">
    <div>
      <h3 id="planTitle" class="shop-heading"><i class="bi bi-layers" aria-hidden="true"></i> Subscription plans</h3>
      <p>Higher priority puts your shop closer to the top of the default listing.</p>
    </div>
    <?php if ($subscription) : ?>
      <div class="shop-capacity">
        <label for="productCapacity">
          <span><?= e($shop->getPlanName()) ?> capacity</span>
          <b><?= e((string) $subscription['products']) ?> / <?= e((string) $subscription['capacity']) ?> products</b>
        </label>
        <progress id="productCapacity" value="<?= e((string) min($subscription['products'], $subscription['capacity'])) ?>"
                  max="<?= e((string) $subscription['capacity']) ?>"></progress>
      </div>
    <?php endif; ?>
  </div>
  <div class="shop-plan-grid">
    <?php foreach ($plans as $plan) :
        $current = $shop && $plan->getId() === $shop->getPlanId();
        $suggested = $recommended && $plan->getId() === $recommended->getId();
        $tierName = $plan->getName();
        ?>
      <article class="shop-plan<?= $current ? ' is-current' : '' ?>">
        <?php if ($suggested) : ?><span class="shop-ribbon"><i class="bi bi-stars" aria-hidden="true"></i> Recommended</span><?php endif; ?>
        <h4>
          <?php require VIEW_PATH . '/partials/shop-tier.php'; ?>
          <?php if ($current) : ?><span class="shop-current">Current plan</span><?php endif; ?>
        </h4>
        <div class="shop-price"><strong><?= e(money($plan->getMonthlyPrice())) ?></strong> / month</div>
        <ul>
          <li><i class="bi bi-box-seam" aria-hidden="true"></i> Up to <?= e((string) $plan->getMaxProducts()) ?> products</li>
          <li><i class="bi bi-sort-up" aria-hidden="true"></i> Visibility priority <?= e((string) $plan->getRankWeight()) ?></li>
        </ul>
        <button type="button" class="shop-choose" hidden data-plan-choice="<?= e((string) $plan->getId()) ?>" data-name="<?= e($tierName) ?>"
                aria-controls="plan_id" aria-label="Select <?= e($tierName) ?>" aria-pressed="false">
          <i class="bi bi-check2" aria-hidden="true"></i><span>Select <?= e($tierName) ?></span>
        </button>
      </article>
    <?php endforeach; ?>
  </div>
  <?php if ($subscription) : ?>
    <p class="shop-reason">
      <?php if ($recommended) : ?>
        <strong><?= e($recommended->getName()) ?></strong> is the lowest-priced plan with room for <?= e((string) $subscription['target']) ?> products,
        based on your catalogue and <?= e((string) $subscription['sales']) ?> delivered order<?= $subscription['sales'] === 1 ? '' : 's' ?> in the last 30 days.
      <?php else : ?>
        No active plan has room for the estimated <?= e((string) $subscription['target']) ?> products.
      <?php endif; ?>
    </p>
  <?php endif; ?>
  <p class="shop-choice-note" role="status" aria-live="polite"></p>
</section>
<?php if ($subscription) : ?>
  <section class="shop-renewal">
    <div>
      <h3 class="shop-heading"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Automatic renewal · <?= e($shop->getPlanName()) ?></h3>
      <p><b><?= e($subscription['pause'] && $renewing ? 'Paused' : ($renewing ? 'On' : 'Off')) ?> · <?= e(money($subscription['price'])) ?>/month</b></p>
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
    </div>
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
<?php endif; ?>
