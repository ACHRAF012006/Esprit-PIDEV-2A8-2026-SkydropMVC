<?php
/**
 * S3 Islem - Administrator: product categories (AdminCategoryController::index). Only the page content.
 * Variables: $categories (CategoryModel[] with their number of products, from the LEFT JOIN products).
 */
$pageTitle = 'Categories';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
?>
<div class="<?= $ui['card'] ?>">
  <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= count($categories) ?> categor<?= count($categories) === 1 ? 'y' : 'ies' ?></h3>
    <a class="<?= $ui['primary'] ?>" href="<?= e(route('admin-category-form')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add a category</a>
  </div>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr>
          <th class="<?= $ui['th'] ?>">Category</th>
          <th class="<?= $ui['th'] ?>">Products</th>
          <th class="<?= $ui['th'] ?>">Status</th>
          <th class="<?= $ui['th'] ?>">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (!$categories) : ?>
          <tr><td colspan="4" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No category yet. Add the first one.</td></tr>
        <?php endif; ?>
        <?php foreach ($categories as $c) : ?>
          <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="<?= $ui['strong'] ?>"><?= e($c->getName()) ?></span>
              <?php if ($c->getDescription() !== null) : ?><span class="<?= $ui['small'] ?>"><?= e($c->getDescription()) ?></span><?php endif; ?>
            </td>
            <td class="<?= $ui['td'] ?>"><?= (int) $c->getProductCount() ?></td>
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="<?= $ui['badge'] ?> <?= $ui['status'][$c->isActive() ? 'active' : 'deactivated'] ?>"><?= $c->isActive() ? 'Active' : 'Inactive' ?></span>
            </td>
            <td class="<?= $ui['td'] ?>">
              <div class="flex flex-wrap items-center gap-3">
                <a class="sky-link text-sm font-medium" href="<?= e(route('admin-category-form', ['id' => $c->getId()])) ?>">Edit</a>
                <form method="post" action="<?= e(route('admin-category-delete', ['id' => $c->getId()])) ?>">
                  <?= csrf_field() ?>
                  <button type="submit" class="sky-link text-sm font-medium" data-confirm="Delete the category <?= e($c->getName()) ?>?">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
