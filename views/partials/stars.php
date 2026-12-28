<?php
/**
 * S3 Islem - 5 stars for a rating from 0 to 5, rounded to the half star (product cards, product page, reviews).
 * Variables: $rating (float). The number is given to screen readers; the icons are decoration.
 */
$rounded = round(((float) ($rating ?? 0)) * 2) / 2;
?>
<span class="pr-stars" role="img" aria-label="<?= e(number_format((float) ($rating ?? 0), 1)) ?> out of 5 stars"><?php for ($i = 1; $i <= 5; $i++) : ?><i class="bi <?= $rounded >= $i ? 'bi-star-fill' : ($rounded >= $i - 0.5 ? 'bi-star-half' : 'bi-star') ?>" aria-hidden="true"></i><?php endfor; ?></span>
