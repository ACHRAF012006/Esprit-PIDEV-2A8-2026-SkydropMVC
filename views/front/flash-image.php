<?php
$item = ProductModel::fromArray($deal);
$image = $item->getMainImageUrl();
if (!$image && isset($demoPhotos[$item->getName()])) {
    $image = asset('img/home/' . $demoPhotos[$item->getName()] . '.webp');
}
?>
<div class="flash-picture">
    <?php if ($image) : ?>
        <img src="<?= e($image) ?>" alt="<?= e($item->getName()) ?>">
    <?php else : ?>
        <i class="bi <?= e(ProductController::icon($item->getCategoryName())) ?>" aria-hidden="true"></i>
        <small><?= e($item->getCategoryName()) ?></small>
    <?php endif; ?>
</div>
