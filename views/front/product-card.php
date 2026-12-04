<?php
/**
 * S3 Islem - One product card of the front office, shared by the search page and the home block.
 * Variables: $product (ProductModel). Included inside a Bootstrap .row by front/search.php and front/home-products.php.
 */
?>
<div class="col-sm-6 col-lg-4">
    <div class="ds-card ds-card-row">
        <div class="ds-card-body">
            <p class="mb-1"><span class="ds-tag"><?= e($product->getCategoryName()) ?></span></p>
            <h3 class="ds-card-title"><a href="<?= e(route('product', ['id' => $product->getId()])) ?>"><?= e($product->getName()) ?></a></h3>
            <ul class="ds-meta mb-2">
                <li><i class="bi bi-shop" aria-hidden="true"></i><?= e($product->getShopName()) ?></li>
            </ul>
            <p class="ds-price product-price mb-0"><?= e(ProductController::price($product->getPrice())) ?></p>
        </div>
        <div class="ds-card-footer">
            <a href="<?= e(route('product', ['id' => $product->getId()])) ?>">See the product</a>
        </div>
    </div>
</div>
