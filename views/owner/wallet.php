<?php
/**
 * S2 Mili - Back office (shop owner, advertiser, administrator): my wallet. Only the page content.
 * Customers see views/front/wallet.php. Rendered in the owner layout, or the admin layout for an administrator.
<<<<<<< HEAD
 * Variables: $balance, $movements (rows of wallet_movements), $kinds [kind => label], $methods [key => label],
 * $min / $max (top-up limits), $errors, $old, $income (delivered orders of my shop paid online, to receive),
=======
 * Variables: $balance, $movements, $kinds (history labels), $methods, $min, $max, $errors, $old,
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
 * $ads (my approved ads to pay).
 */
$pageTitle = 'My wallet';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
<<<<<<< HEAD
$incomeTotal = array_sum(array_column($income, 'amount'));
=======
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
?>
<div class="grid grid-cols-12 gap-6">
  <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 dark:border-gray-800 dark:bg-white/3 col-span-12 xl:col-span-4">
    <span class="ds-metric-label text-sm text-gray-500 dark:text-gray-400"><i class="bi bi-wallet2" aria-hidden="true"></i>Balance <span class="simulation-badge">Simulation</span></span>
    <h4 class="mt-2 text-title-sm font-bold text-gray-800 dark:text-white/90"><?= e(money($balance)) ?></h4>
<<<<<<< HEAD
    <p class="<?= $ui['help'] ?> mt-1">Pay your ads with it; a shop owner receives here the delivered orders paid online.</p>
=======
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
  </div>
  <div class="<?= $ui['card'] ?> col-span-12 p-5 sm:p-6 xl:col-span-8">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Top up</h3>
    <form method="post" action="<?= e(route('wallet-top-up')) ?>" class="mt-4 flex flex-wrap items-start gap-4" novalidate data-validate>
      <?= csrf_field() ?>
      <div>
        <label class="<?= $ui['label'] ?>" for="amount">Amount in TND (<?= e((string) $min) ?> to <?= e((string) $max) ?>)</label>
        <input class="<?= e($field('amount')) ?>" type="text" inputmode="decimal" id="amount" name="amount"
               data-required data-number data-min="<?= e((string) $min) ?>" data-max="<?= e((string) $max) ?>" value="<?= e((string) ($old['amount'] ?? '')) ?>">
        <?= $error('amount') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="method">Pay with</label>
        <select class="<?= e($field('method')) ?>" id="method" name="method" data-required>
          <option value="">Choose</option>
          <?php foreach ($methods as $key => $label) : ?>
            <option value="<?= e($key) ?>" <?= ($old['method'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $error('method') ?>
      </div>
      <div class="pt-6"><button type="submit" class="<?= $ui['primary'] ?>">Top up</button></div>
    </form>
    <p class="<?= $ui['help'] ?> mt-2">The payment is simulated: no real card is charged.</p>
  </div>
</div>

<<<<<<< HEAD
<?php if ($income) : ?>
  <div class="<?= $ui['card'] ?> mt-6 flex flex-wrap items-center justify-between gap-3 p-5 sm:p-6">
    <p class="text-sm text-gray-800 dark:text-white/90"><strong><?= e(money($incomeTotal)) ?></strong> to receive from <?= e((string) count($income)) ?> delivered order<?= count($income) === 1 ? '' : 's' ?> paid online.</p>
    <form method="post" action="<?= e(route('wallet-collect')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="<?= $ui['primary'] ?>">Receive the money</button>
    </form>
  </div>
<?php endif; ?>

=======
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
<?php if ($ads) : ?>
  <div class="<?= $ui['card'] ?> mt-6">
    <div class="px-5 py-4 sm:px-6"><h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Ads to pay</h3></div>
    <div class="max-w-full overflow-x-auto">
      <table class="min-w-full ds-table">
        <thead class="border-y border-gray-100 dark:border-white/5">
          <tr><th class="<?= $ui['th'] ?>">Ad</th><th class="<?= $ui['th'] ?>">Dates</th><th class="<?= $ui['th'] ?>">Price</th><th class="<?= $ui['th'] ?>">Pay</th></tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
          <?php foreach ($ads as $ad) : ?>
            <tr>
              <td class="<?= $ui['td'] ?>"><a class="sky-link" href="<?= e(route('owner-ad', ['id' => $ad['id']])) ?>"><?= e($ad['title']) ?></a></td>
              <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e($ad['starts_at']) ?> to <?= e($ad['ends_at']) ?></td>
              <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e(money((float) $ad['amount'])) ?></td>
              <td class="<?= $ui['td'] ?>">
                <form method="post" action="<?= e(route('wallet-pay-ad', ['id' => $ad['id']])) ?>">
                  <?= csrf_field() ?>
                  <button type="submit" class="sky-link text-sm font-medium" data-confirm="Pay the ad <?= e($ad['title']) ?> (<?= e(money((float) $ad['amount'])) ?>) with your wallet?">Pay with my wallet</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="<?= $ui['card'] ?> mt-6">
  <div class="px-5 py-4 sm:px-6"><h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">History</h3></div>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full ds-table">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr><th class="<?= $ui['th'] ?>">Date</th><th class="<?= $ui['th'] ?>">What</th><th class="<?= $ui['th'] ?>">Amount</th><th class="<?= $ui['th'] ?>">Balance after</th></tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (!$movements) : ?>
          <tr><td colspan="4" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No movement yet: top up to start.</td></tr>
        <?php endif; ?>
        <?php foreach ($movements as $m) : ?>
          <tr>
            <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e(substr((string) $m['created_at'], 0, 16)) ?></td>
            <td class="<?= $ui['td'] ?>">
              <?= e($kinds[$m['kind']] ?? $m['kind']) ?>
              <?php if ($m['order_id'] !== null) : ?>#<?= e((string) $m['order_id']) ?><?php endif; ?>
              <?php if ($m['reference'] !== null) : ?><span class="<?= $ui['small'] ?>"><?= e($m['reference']) ?></span><?php endif; ?>
            </td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap <?= (float) $m['amount'] > 0 ? 'text-green-600' : 'text-red-600' ?>"><?= e(((float) $m['amount'] > 0 ? '+' : '-') . money(abs((float) $m['amount']))) ?></td>
            <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e(money((float) $m['balance_after'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
