<?php
/**
 * S3 Islem - Shop owner: add or edit a product of my shop (OwnerProductController::form). Only the page content.
 * Variables: $product (?ProductModel, null = new product), $categories (CategoryModel[], active ones),
 * $limits (price, stock, weight_min, weight_max), $errors (field => message), $old (typed values).
 * The shop is never in the form: the server takes it from the signed-in owner.
 */
$pageTitle = $product ? 'Edit ' . $product->getName() : 'Add a product';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
$value = static fn (string $name, string $current): string => (string) ($old[$name] ?? $current);
$active = $old ? isset($old['is_active']) : ($product ? $product->isActive() : true);
$category = $value('category_id', $product ? (string) $product->getCategoryId() : '');
?>
<div class="<?= $ui['card'] ?> p-5 sm:p-6">
  <form method="post" action="<?= e(route('owner-product-form')) ?>" enctype="multipart/form-data" novalidate data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $product ? (int) $product->getId() : 0 ?>">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div>
        <label class="<?= $ui['label'] ?>" for="name">Name</label>
        <input class="<?= $field('name') ?>" type="text" id="name" name="name" data-required data-min-length="3" data-max-length="120"
               value="<?= e($value('name', $product ? $product->getName() : '')) ?>" maxlength="120" autocomplete="off">
        <?= $error('name', '3 to 120 characters, for example Fresh milk 1 L.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="category_id">Category</label>
        <select class="<?= $field('category_id') ?>" id="category_id" name="category_id" data-required>
          <option value="">Choose a category</option>
          <?php foreach ($categories as $c) : ?>
            <option value="<?= (int) $c->getId() ?>" <?= (string) $c->getId() === $category ? 'selected' : '' ?>><?= e($c->getName()) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $error('category_id') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="price">Price (TND)</label>
        <input class="<?= $field('price') ?>" type="text" inputmode="decimal" id="price" name="price"
               data-required data-number data-min="0.001" data-max="<?= (int) $limits['price'] ?>"
               data-pattern="^\d+(\.\d{1,3})?$" data-pattern-message="Write a price like 1.350 (at most 3 decimals)."
               value="<?= e($value('price', $product ? number_format($product->getPrice(), 3, '.', '') : '')) ?>" autocomplete="off">
        <?= $error('price', 'More than 0, at most 3 decimals, for example 1.350.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="stock">Stock (units)</label>
        <input class="<?= $field('stock') ?>" type="text" inputmode="numeric" id="stock" name="stock"
               data-required data-integer data-min="0" data-max="<?= (int) $limits['stock'] ?>"
               value="<?= e($value('stock', $product ? (string) $product->getStock() : '')) ?>" autocomplete="off">
        <?= $error('stock', 'A whole number, 0 or more. At 0 the product shows "Out of stock".') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="weight_grams">Weight (grams)</label>
        <input class="<?= $field('weight_grams') ?>" type="text" inputmode="numeric" id="weight_grams" name="weight_grams"
               data-required data-integer data-min="<?= (int) $limits['weight_min'] ?>" data-max="<?= (int) $limits['weight_max'] ?>"
               value="<?= e($value('weight_grams', $product ? (string) $product->getWeightGrams() : '')) ?>" autocomplete="off">
        <?= $error('weight_grams', 'A whole number from 1 to 30000 g (30 kg).') ?>
      </div>
      <div class="sm:col-span-2">
        <label class="<?= $ui['label'] ?>" for="description">Description (optional)</label>
        <textarea class="<?= $field('description') ?> h-auto" id="description" name="description" rows="4" data-max-length="1000" maxlength="1000"><?= e($value('description', $product ? (string) $product->getDescription() : '')) ?></textarea>
        <?= $error('description', 'At most 1000 characters. Each line becomes one bullet of "About this item" on the product page.') ?>
      </div>
      <div class="sm:col-span-2">
        <span class="<?= $ui['label'] ?>">Photos (<?= count($images) ?> of <?= (int) $maxImages ?>)</span>
        <?php if ($images) : ?>
          <ul class="pr-owner-photos">
            <?php foreach ($images as $i => $image) : ?>
              <li>
                <img src="<?= e($image->getUrl()) ?>" alt="Photo <?= $i + 1 ?> of <?= e($product->getName()) ?>">
                <label class="pr-owner-photo-opt">
                  <input type="radio" name="main_photo" value="<?= (int) $image->getId() ?>" <?= $i === 0 ? 'checked' : '' ?>> Main photo
                </label>
                <label class="pr-owner-photo-opt pr-owner-photo-remove">
                  <input type="checkbox" name="remove_photos[]" value="<?= (int) $image->getId() ?>"> Remove
                </label>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <label class="<?= $ui['label'] ?> mt-3" for="photos"><?= $images ? 'Add photos (optional)' : 'Photos (optional)' ?></label>
        <input class="<?= $field('photos') ?> pr-owner-file" type="file" id="photos" name="photos[]" multiple accept="<?= e(implode(',', $imageTypes)) ?>">
        <?= $error('photos', 'JPG, PNG or WEBP, 2 MB or less each, ' . (int) $maxImages . ' photos at most. The main photo is shown on the product cards.') ?>
      </div>
    </div>
    <label class="mt-5 flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400" for="is_active">
      <input type="checkbox" class="size-4" id="is_active" name="is_active" value="1" <?= $active ? 'checked' : '' ?>>
      Shown in the shop (untick to hide the product without deleting it)
    </label>
    <div class="mt-6 flex flex-wrap items-center gap-3">
      <button type="submit" class="<?= $ui['primary'] ?>"><?= $product ? 'Save the product' : 'Add the product' ?></button>
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('owner-products')) ?>">Cancel</a>
    </div>
  </form>
</div>
