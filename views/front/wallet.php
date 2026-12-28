<?php
/**
 * S2 Mili - Customer: my wallet. Only the page content (the other roles see views/owner/wallet.php).
 * Variables: $balance, $movements (rows of wallet_movements), $kinds [kind => label], $methods [key => label],
 * $min / $max (top-up limits), $errors, $old, $orders (unpaid orders I can pay), $refunds (cancelled orders paid
 * with the wallet, money to get back).
 */
$bannerTitle = 'My wallet';
require VIEW_PATH . '/partials/page-banner.php';
$invalid = static fn (string $name): string => isset($errors[$name]) ? 'is-invalid' : '';
$refundTotal = array_sum(array_column($refunds, 'amount'));
?>
    <div class="container ds-main">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="ds-card h-100">
                    <div class="ds-card-body">
                        <p class="ds-muted mb-1"><i class="bi bi-wallet2" aria-hidden="true"></i> Balance <span class="simulation-badge">Simulation</span></p>
                        <p class="ds-price wallet-balance mb-2"><?= e(money($balance)) ?></p>
                        <p class="ds-muted small mb-0">Pay your orders with it. A cancelled order paid with the wallet gives its money back.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="ds-card h-100">
                    <div class="ds-card-body">
                        <h2 class="h5">Top up</h2>
                        <form method="post" action="<?= e(route('wallet-top-up')) ?>" novalidate data-validate>
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <div class="form-floating">
                                        <input type="text" inputmode="decimal" class="form-control <?= $invalid('amount') ?>" id="amount" name="amount"
                                               data-required data-number data-min="<?= e((string) $min) ?>" data-max="<?= e((string) $max) ?>"
                                               placeholder="Amount" value="<?= e((string) ($old['amount'] ?? '')) ?>">
                                        <label for="amount">Amount in TND (<?= e((string) $min) ?> to <?= e((string) $max) ?>)</label>
                                        <?php if (isset($errors['amount'])) : ?><div class="invalid-feedback"><?= e($errors['amount']) ?></div><?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-floating">
                                        <select class="form-select <?= $invalid('method') ?>" id="method" name="method" data-required>
                                            <option value="">Choose</option>
                                            <?php foreach ($methods as $key => $label) : ?>
                                                <option value="<?= e($key) ?>" <?= ($old['method'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label for="method">Pay with</label>
                                        <?php if (isset($errors['method'])) : ?><div class="invalid-feedback"><?= e($errors['method']) ?></div><?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-3 d-grid">
                                    <button type="submit" class="btn btn-primary">Top up</button>
                                </div>
                            </div>
                        </form>
                        <p class="ds-muted small mt-2 mb-0">The payment is simulated: no real card is charged.</p>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($refunds) : ?>
            <div class="ds-card mt-4">
                <div class="ds-card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <p class="mb-0"><strong><?= e(money($refundTotal)) ?></strong> to get back from <?= e((string) count($refunds)) ?> cancelled order<?= count($refunds) === 1 ? '' : 's' ?> paid with your wallet.</p>
                    <form method="post" action="<?= e(route('wallet-refund')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary">Get my money back</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($orders) : ?>
            <section class="ds-section" aria-labelledby="walletOrdersTitle">
                <h2 class="h5" id="walletOrdersTitle">Orders to pay</h2>
                <div class="ds-card">
                    <div class="ds-card-body">
                        <div class="table-responsive">
                            <table class="ds-table">
                                <thead><tr><th>Order</th><th>Shop</th><th>Date</th><th class="ds-right">Total</th><th class="ds-right">Pay</th></tr></thead>
                                <tbody>
                                    <?php foreach ($orders as $o) : ?>
                                        <tr>
                                            <td><a href="<?= e(route('order', ['id' => $o['id']])) ?>">#<?= e((string) $o['id']) ?></a></td>
                                            <td><?= e($o['shop_name']) ?></td>
                                            <td><?= e(substr((string) $o['placed_at'], 0, 16)) ?></td>
                                            <td class="ds-right"><?= e(money((float) $o['amount'])) ?></td>
                                            <td class="ds-right">
                                                <form method="post" action="<?= e(route('wallet-pay-order', ['id' => $o['id']])) ?>">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-outline btn-sm" data-confirm="Pay order #<?= e((string) $o['id']) ?> (<?= e(money((float) $o['amount'])) ?>) with your wallet?">Pay with my wallet</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <section class="ds-section" aria-labelledby="walletHistoryTitle">
            <h2 class="h5" id="walletHistoryTitle">History</h2>
            <?php if (!$movements) : ?>
                <div class="ds-empty"><p class="mb-0">No movement yet: top up to start.</p></div>
            <?php else : ?>
                <div class="ds-card">
                    <div class="ds-card-body">
                        <div class="table-responsive">
                            <table class="ds-table">
                                <thead><tr><th>Date</th><th>What</th><th class="ds-right">Amount</th><th class="ds-right">Balance after</th></tr></thead>
                                <tbody>
                                    <?php foreach ($movements as $m) : ?>
                                        <tr>
                                            <td><?= e(substr((string) $m['created_at'], 0, 16)) ?></td>
                                            <td>
                                                <?= e($kinds[$m['kind']] ?? $m['kind']) ?>
                                                <?php if ($m['order_id'] !== null) : ?><a href="<?= e(route('order', ['id' => $m['order_id']])) ?>">#<?= e((string) $m['order_id']) ?></a><?php endif; ?>
                                                <?php if ($m['reference'] !== null) : ?><span class="ds-muted small"><?= e($m['reference']) ?></span><?php endif; ?>
                                            </td>
                                            <td class="ds-right <?= (float) $m['amount'] > 0 ? 'wallet-in' : 'wallet-out' ?>"><?= e(((float) $m['amount'] > 0 ? '+' : '-') . money(abs((float) $m['amount']))) ?></td>
                                            <td class="ds-right"><?= e(money((float) $m['balance_after'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </div>
