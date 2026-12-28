<?php
/**
 * S3 Islem - A price written like a shop shelf label: small currency, big whole part, small millimes (1.350 TND).
 * Variables: $amount (float), optional $priceClass (extra CSS class). Screen readers get the plain price.
 */
$millimes = (int) round((float) $amount * 1000);
$whole = intdiv($millimes, 1000);
$rest = str_pad((string) ($millimes % 1000), 3, '0', STR_PAD_LEFT);
?>
<span class="pr-price <?= e($priceClass ?? '') ?>" aria-label="<?= e(ProductController::price((float) $amount)) ?>"><span class="pr-price-cur" aria-hidden="true">TND</span><span class="pr-price-whole" aria-hidden="true"><?= e(number_format($whole, 0, '.', ' ')) ?></span><span class="pr-price-dec" aria-hidden="true">.<?= e($rest) ?></span></span>
