<?php
// S1 Achref - View: the Offers page (customers). Given by CouponController::offers():
// $offers (rows, each with 'description' and 'left' = uses left for me, null = no limit), $signedIn.
// Each coupon is drawn as a black and white ticket (the outline is an SVG, the style is in assets/css/coupons.css).
require VIEW_PATH . '/coupon-parts/front-header.php'; // top of the page (head, navigation bar)
$bannerTitle = 'Offers';
require VIEW_PATH . '/partials/page-banner.php';      // the title band of the page
?>
    <div class="container ds-main">
        <div class="ds-section-head">
            <h2 class="h4">Coupons you can use today</h2>
            <p>Type the code at checkout. The discount is checked again when you order.</p>
        </div>

        <?php if (count($offers) == 0) { ?>
            <div class="ds-empty">
                <h2 class="h5">No offer right now</h2>
                <p class="ds-muted mb-0">New coupons appear here as soon as they start.</p>
            </div>
        <?php } else { ?>
            <div class="row g-4">
                <?php foreach ($offers as $c) { ?>
                    <div class="col-sm-6 col-lg-4">
                        <div class="coupon-ticket <?php if ($c['left'] === 0) { echo 'coupon-ticket-used'; } ?>">
                            <svg class="coupon-ticket-shape" viewBox="0 0 400 240" aria-hidden="true" focusable="false">
                                <path class="shadow" transform="translate(10 10)" d="M36 6H352A30 30 0 0 0 382 36V192A30 30 0 0 0 352 222H36A30 30 0 0 0 6 192V36A30 30 0 0 0 36 6Z"/>
                                <path class="paper" d="M36 6H352A30 30 0 0 0 382 36V192A30 30 0 0 0 352 222H36A30 30 0 0 0 6 192V36A30 30 0 0 0 36 6Z"/>
                                <line class="line" x1="60" y1="28" x2="320" y2="28"/>
                                <line class="line dashed" x1="330" y1="22" x2="330" y2="208"/>
                                <line class="line dashed" x1="44" y1="208" x2="330" y2="208"/>
                            </svg>
                            <div class="coupon-ticket-text">
                                <span class="coupon-ticket-title">Discount code</span>
                                <span class="coupon-ticket-code"><?= e($c['code']) ?></span>
                            </div>
                        </div>

                        <div class="coupon-offer-details">
                            <p class="mb-2"><strong><?= e($c['description']) ?></strong></p>
                            <dl class="ds-rows mb-2">
                                <div><dt>Valid until</dt><dd><?= e($c['ends_at']) ?></dd></div>
                                <div><dt>Per customer</dt><dd><?php if ($c['per_user_limit'] === null) { echo 'No limit'; } else { echo $c['per_user_limit'] . ' time(s)'; } ?></dd></div>
                            </dl>
                            <?php if (!$signedIn) { ?>
                                <a href="<?= e(route('login')) ?>">Log in</a> to use it.
                            <?php } elseif ($c['left'] === 0) { ?>
                                <span class="ds-tag ds-tag-muted">Already used</span>
                            <?php } elseif ($c['left'] === null) { ?>
                                <span class="ds-tag ds-tag-ok">You can use it</span>
                            <?php } else { ?>
                                <span class="ds-tag ds-tag-ok">You can use it <?= $c['left'] ?> more time(s)</span>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

<?php require VIEW_PATH . '/coupon-parts/front-footer.php'; // bottom of the page (footer, scripts) ?>
