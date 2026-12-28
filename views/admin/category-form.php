<?php
/**
 * S3 Islem - Administrator: add or edit a category (AdminCategoryController::form). Only the page content.
 * Variables: $category (?CategoryModel, null = new category), $errors (field => message), $old (typed values).
 */
$pageTitle = $category ? 'Edit ' . $category->getName() : 'Add a category';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
$value = static fn (string $name, string $current): string => (string) ($old[$name] ?? $current);
$active = $old ? isset($old['is_active']) : ($category ? $category->isActive() : true);
?>
<div class="<?= $ui['card'] ?> p-5 sm:p-6">
  <form method="post" action="<?= e(route('admin-category-form')) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $category ? (int) $category->getId() : 0 ?>">
    <div class="grid grid-cols-1 gap-5">
      <div>
        <label class="<?= $ui['label'] ?>" for="name">Name</label>
        <input class="<?= $field('name') ?>" type="text" id="name" name="name" data-required data-min-length="3" data-max-length="60"
               value="<?= e($value('name', $category ? $category->getName() : '')) ?>" maxlength="60" autocomplete="off">
        <?= $error('name', '3 to 60 characters, different from the other categories.') ?>
      </div>
      <div>
        <label class="<?= $ui['label'] ?>" for="description">Description (optional)</label>
        <input class="<?= $field('description') ?>" type="text" id="description" name="description" data-max-length="255"
               value="<?= e($value('description', $category ? (string) $category->getDescription() : '')) ?>" maxlength="255" autocomplete="off">
        <?= $error('description', 'At most 255 characters.') ?>
      </div>
    </div>
    <label class="mt-5 flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400" for="is_active">
      <input type="checkbox" class="size-4" id="is_active" name="is_active" value="1" <?= $active ? 'checked' : '' ?>>
      Active (shop owners can choose it for their products)
    </label>
    <div class="mt-6 flex flex-wrap items-center gap-3">
      <button type="submit" class="<?= $ui['primary'] ?>"><?= $category ? 'Save the category' : 'Add the category' ?></button>
      <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-categories')) ?>">Cancel</a>
    </div>
  </form>
</div>
