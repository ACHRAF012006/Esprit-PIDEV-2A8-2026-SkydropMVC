<?php
/**
 * S3 Islem - Slot "home": the 6 newest products offered in the front office. A block of the home page, not a page.
 * The data comes from ProductController::newest() (the SQL stays in the controller).
 */
$newest = (new ProductController())->newest(6);
$cardCol = 'col-6 col-md-4 col-xl-2';
$demoPhotos = [
    'Vitamin C 1000 mg, 20 tablets' => 'vitamin-c',
    'First aid kit' => 'first-aid',
    'Sunscreen SPF 50, 50 ml' => 'sunscreen',
    'Paracetamol 500 mg, 16 tablets' => 'paracetamol',
    'Succulent in a small pot' => 'succulent',
    'Potted jasmine' => 'jasmine',
];
if (!$newest) {
    return;
}
?>
<section class="ds-section" aria-labelledby="newProductsTitle">
    <div class="ds-section-head">
        <h2 class="h4" id="newProductsTitle">New products</h2>
        <a href="<?= e(route('search')) ?>">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="row g-3">
        <?php foreach ($newest as $product) : ?>
            <?php
            $demoPhoto = $demoPhotos[$product->getName()] ?? null;
            require View::file('front/product-card');
            ?>
        <?php endforeach; ?>
    </div>
</section>
