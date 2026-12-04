<?php
/**
 * S3 Islem - Slot "home": the 6 newest products offered in the front office. A block of the home page, not a page.
 * The data comes from ProductController::newest() (the SQL stays in the controller).
 */
$newest = (new ProductController())->newest(6);
if (!$newest) {
    return;
}
?>
<section class="ds-section" aria-labelledby="newProductsTitle">
    <div class="ds-section-head">
        <h2 class="h4" id="newProductsTitle">New products</h2>
        <a href="<?= e(route('search')) ?>">See all the products</a>
    </div>
    <div class="row g-3">
        <?php foreach ($newest as $product) : ?>
            <?php require View::file('front/product-card'); ?>
        <?php endforeach; ?>
    </div>
</section>
