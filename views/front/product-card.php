<?php
/**
 * S3 Islem - One product card of the front office (search page, home block, shop page, suggestion rows).
 * Layout of a shop grid: main photo (or the category icon), name on 2 lines, stars and number of reviews, big price,
 * shop and stock.
 * Variables: $product (ProductModel); optional $cardCol (wrapper class, default a Bootstrap column of a .row),
 * $hideShop (true on the shop's own page).
 */
$productUrl = route('product', ['id' => $product->getId()]);
$stock = $product->getStock();
$photo = $product->getMainImageUrl();
if (!$photo && !empty($demoPhoto)) {
    $photo = asset("img/home/$demoPhoto.webp");
}
?>
<div class="<?= e($cardCol ?? 'col-6 col-md-4') ?>">
    <article class="pr-card">
        <a class="pr-card-media <?= $photo ? 'has-photo' : '' ?>" href="<?= e($productUrl) ?>" tabindex="-1" aria-hidden="true">
            <?php if ($photo) : ?>
                <img src="<?= e($photo) ?>" alt="" loading="lazy">
            <?php else : ?>
                <i class="bi <?= e(ProductController::icon($product->getCategoryName())) ?>"></i>
                <span class="pr-card-cat"><?= e($product->getCategoryName()) ?></span>
            <?php endif; ?>
        </a>
        <div class="pr-card-body">
            <h3 class="pr-card-title"><a href="<?= e($productUrl) ?>" title="<?= e($product->getName()) ?>"><?= e($product->getName()) ?></a></h3>
            <?php if ($product->getReviewCount() > 0) : ?>
                <a class="pr-rating" href="<?= e($productUrl) ?>#reviews">
                    <span class="pr-rating-num"><?= e(number_format($product->getAvgRating(), 1)) ?></span>
                    <?php $rating = $product->getAvgRating(); require VIEW_PATH . '/partials/stars.php'; ?>
                    <span class="pr-rating-count">(<?= (int) $product->getReviewCount() ?>)</span>
                </a>
            <?php else : ?>
                <p class="pr-rating pr-rating-none"><?= !empty($catalogueFr) ? 'Aucun avis' : 'No reviews yet' ?></p>
            <?php endif; ?>
            <?php if (empty($hideShop)) : ?>
                <p class="pr-card-shop"><i class="bi bi-shop" aria-hidden="true"></i>
                    <?php if (has_route('shop')) : ?>
                        <a href="<?= e(route('shop', ['id' => $product->getShopId()])) ?>"><?= e($product->getShopName()) ?></a>
                    <?php else : ?>
                        <?= e($product->getShopName()) ?>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
            <?php $amount = $product->getPrice(); $priceClass = ''; require VIEW_PATH . '/partials/price.php'; ?>
            <p class="pr-card-stock">
                <?php if ($stock <= 0) : ?>
                    <span class="pr-out">Out of stock</span>
                <?php elseif ($stock <= ProductController::LOW_STOCK) : ?>
                    <span class="pr-low"><?= !empty($catalogueFr) ? 'Stock restant : ' . (int) $stock : 'Only ' . (int) $stock . ' left in stock' ?></span>
                <?php else : ?>
                    <span class="pr-in"><?= !empty($catalogueFr) ? 'En stock' : 'In stock' ?></span>
                <?php endif; ?>
            </p>
        </div>
    </article>
</div>
