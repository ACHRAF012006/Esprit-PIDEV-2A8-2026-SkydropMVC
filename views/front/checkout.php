<?php
/**
 * S4 Zamel - Checkout: summary of the cart, optional coupon code, note, simulated payment. Only the page content.
 * Variables: $items (OrderItemModel[]), $shopName, $subtotal (computed by the server), $couponsReady (bool: the coupon
 * part is installed, otherwise the field is hidden), $payments [key => label], $errors, $old.
 */
if (empty($inCart)) {
    $bannerTitle = 'Checkout';
    $bannerParents = [['My cart', 'cart']];
    require VIEW_PATH . '/partials/page-banner.php';
}
$invalid = static fn (string $name): string => isset($errors[$name]) ? 'is-invalid' : '';
$payment = (string) ($old['payment'] ?? '');
?>
    <div class="container ds-main">
        <form id="payment" data-subtotal="<?= (int) round($subtotal * 1000) ?>" method="post" action="<?= e(route('checkout')) ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="shown_subtotal" value="<?= (int) round($subtotal * 1000) ?>">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="ds-card mb-4">
                        <div class="ds-card-body">
                            <h2 class="h5 mb-3">Payment <span class="simulation-badge">Simulation</span></h2>
                            <fieldset class="ds-choice-list">
                                <legend class="visually-hidden">How do you pay?</legend>
                                <?php foreach ($payments as $key => $label) : ?>
                                    <label class="ds-choice">
                                        <input type="radio" class="form-check-input" name="payment" required value="<?= e($key) ?>" <?= $payment === $key ? 'checked' : '' ?>>
                                        <span class="ds-choice-title"><?= $key === 'now' ? 'Credit card' : 'Cash on pickup' ?></span>
                                        <span class="ds-choice-detail"><?= $key === 'now'
                                            ? 'No real payment: the order is only marked as paid.'
                                            : 'You pay the shop when you collect the order.' ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                            <fieldset id="cardBox" class="mt-3 border rounded p-3" hidden disabled>
                                <legend class="h6">Credit card</legend>
                                <p class="small ds-muted">Simulation only. Use a test number below and made-up details.</p>
                                <!-- Only the test card brand is submitted. -->
                                <input type="hidden" name="test_card" id="testCard">
                                <label for="cardName">Name on card</label>
                                <input class="form-control" id="cardName" autocomplete="off" maxlength="80" required>
                                <label class="mt-3" for="cardNumber">Card number</label>
                                <input class="form-control" id="cardNumber" inputmode="numeric" autocomplete="off"
                                       maxlength="19" placeholder="0000 0000 0000 0000" aria-describedby="testNumbers" required>
                                <div id="testNumbers" class="small ds-muted mt-1">
                                    Visa · 4242 4242 4242 4242<br>Mastercard · 5555 5555 5555 4444
                                </div>
                                <div class="row g-2 mt-2">
                                    <div class="col-6">
                                        <label for="cardExpiry">Expiry (MM/YY)</label>
                                        <input class="form-control" id="cardExpiry" autocomplete="off" maxlength="5"
                                               placeholder="MM/YY" pattern="(0[1-9]|1[0-2])/[0-9]{2}" required>
                                    </div>
                                    <div class="col-6">
                                        <label for="cardCvv">CVV</label>
                                        <input class="form-control" id="cardCvv" type="password" inputmode="numeric"
                                               autocomplete="off" placeholder="123" maxlength="3" pattern="[0-9]{3}" required>
                                    </div>
                                </div>
                            </fieldset>
                            <fieldset id="cashBox" hidden disabled class="mt-3 border rounded p-3">
                                <legend class="h6">Cash on pickup</legend>
                                <label for="cashAmount">Cash you’ll give the shop (TND)</label>
                                <input type="number" class="form-control mt-1" id="cashAmount" name="cash_amount"
                                       min="0" step="0.001" placeholder="0.000" value="<?= e($old['cash_amount'] ?? '') ?>">
                                <label class="mt-2">
                                    <input type="checkbox" class="form-check-input" id="exactCash" name="exact_cash" value="1"
                                           <?= isset($old['exact_cash']) ? 'checked' : '' ?>>
                                    I have the exact <?= array_sum(array_map(fn ($item) => $item->getQuantity(), $items)) === 1 ? 'amount for this product' : 'total for all products' ?>.
                                </label>
                                <p id="cashInfo" class="small mt-2 mb-0" aria-live="polite"></p>
                            </fieldset>
                            <?php if (isset($errors['payment'])) : ?><p class="ds-field-error"><?= e($errors['payment']) ?></p><?php endif; ?>
                        </div>
                    </div>

                    <div class="ds-card">
                        <div class="ds-card-body">
                            <h2 class="h5 mb-3">Details</h2>
                            <div class="row g-3">
                                <?php if ($couponsReady) : ?>
                                    <div class="col-12">
                                        <div class="form-floating">
                                            <input type="text" class="form-control <?= $invalid('coupon_code') ?>" id="coupon_code" name="coupon_code" maxlength="20"
                                                   placeholder="Coupon code" value="<?= e((string) ($old['coupon_code'] ?? '')) ?>" autocomplete="off"
                                                   data-pattern="^[A-Za-z0-9]{3,20}$" data-pattern-message="This coupon code does not exist.">
                                            <label for="coupon_code">Coupon code (optional)</label>
                                            <?php if (isset($errors['coupon_code'])) : ?><div class="invalid-feedback"><?= e($errors['coupon_code']) ?></div><?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="col-12">
                                    <div class="form-floating">
                                        <textarea class="form-control order-note <?= $invalid('note') ?>" id="note" name="note" placeholder="Note for the shop"
                                                  data-max-length="300"><?= e((string) ($old['note'] ?? '')) ?></textarea>
                                        <label for="note">Note for the shop (optional)</label>
                                        <?php if (isset($errors['note'])) : ?><div class="invalid-feedback"><?= e($errors['note']) ?></div><?php endif; ?>
                                    </div>
                                    <p class="ds-muted small mt-1 mb-0">300 characters at most.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="ds-card">
                        <div class="ds-card-body">
                            <h2 class="h5 mb-3">Your order at <?= e($shopName) ?></h2>
                            <dl class="ds-rows mb-3">
                                <?php foreach ($items as $item) : ?>
                                    <div><dt><?= (int) $item->getQuantity() ?> x <?= e($item->getProductName()) ?></dt><dd><?= e(OrderController::price($item->getLineTotal())) ?></dd></div>
                                <?php endforeach; ?>
                                <div class="ds-total"><dt>Subtotal</dt><dd><?= e(OrderController::price($subtotal)) ?></dd></div>
                            </dl>
                            <p class="ds-muted small"><?= $couponsReady ? 'A coupon discount is computed when you place the order.' : '' ?> The total is computed again by SKYDROP with the current prices.</p>
                            <p id="paymentHint" class="small">Choose credit card or cash to place your order.</p>
                            <button type="submit" id="placeOrder" disabled class="btn btn-primary w-100">Place my order</button>
                            <?php if (empty($inCart)) : ?>
                                <a class="btn btn-outline w-100 mt-2" href="<?= e(route('cart')) ?>">Back to my cart</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

<script src="<?= e(asset('js/cart-payment.js')) ?>" defer></script>
