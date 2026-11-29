<?php
/**
 * S3 Islem - Administrator: every product (AdminProductController::index). Only the page content.
 * Variables: $products (ProductModel[] with category and shop names, from the JOINs), $categories (CategoryModel[]),
 * $statuses [key => label], $filters (q, category, status), $total, $page, $pages.
 */
$pageTitle = 'Products';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
$link = static fn (array $change = []): string => route('admin-products', array_filter($change + $filters + ['p' => $page], static fn ($v) => $v !== '' && $v !== null));
$filtered = $filters['q'] !== '' || $filters['category'] !== '' || $filters['status'] !== '';
// The current filters, sent back with each quick action so that the list stays as it was.
$keep = static function () use ($filters, $page): string {
    $html = '';
    foreach ($filters + ['p' => (string) $page] as $name => $value) {
        if ($value !== '') {
            $html .= '<input type="hidden" name="' . e($name) . '" value="' . e((string) $value) . '">';
        }
    }
    return $html;
};
?>
<div class="<?= $ui['card'] ?>">
  <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= (int) $total ?> product<?= $total === 1 ? '' : 's' ?></h3>
    <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-categories')) ?>"><i class="bi bi-tags" aria-hidden="true"></i> Categories</a>
  </div>
  <form method="get" action="<?= e(route('admin-products')) ?>" class="flex flex-wrap items-end gap-3 border-t border-gray-100 px-5 py-4 sm:px-6 dark:border-white/5" novalidate data-validate>
    <input type="hidden" name="page" value="admin-products">
    <div>
      <label class="<?= $ui['label'] ?>" for="productSearch">Product name</label>
      <input class="<?= $ui['input'] ?>" type="search" id="productSearch" name="q" value="<?= e($filters['q']) ?>" maxlength="80" data-max-length="80">
    </div>
    <div>
      <label class="<?= $ui['label'] ?>" for="productCategory">Category</label>
      <select class="<?= $ui['input'] ?>" id="productCategory" name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $c) : ?>
          <option value="<?= (int) $c->getId() ?>" <?= (string) $c->getId() === $filters['category'] ? 'selected' : '' ?>><?= e($c->getName()) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="<?= $ui['label'] ?>" for="productStatus">Status</label>
      <select class="<?= $ui['input'] ?>" id="productStatus" name="status">
        <option value="">Any status</option>
        <?php foreach ($statuses as $key => $label) : ?>
          <option value="<?= e($key) ?>" <?= $key === $filters['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="<?= $ui['outline'] ?>">Filter</button>
    <?php if ($filtered) : ?>
      <a class="sky-link text-sm font-medium" href="<?= e(route('admin-products')) ?>">Clear the filters</a>
    <?php endif; ?>
  </form>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr>
          <th class="<?= $ui['th'] ?>">Product</th>
          <th class="<?= $ui['th'] ?>">Category</th>
          <th class="<?= $ui['th'] ?>">Price</th>
          <th class="<?= $ui['th'] ?>">Stock</th>
          <th class="<?= $ui['th'] ?>">Status</th>
          <th class="<?= $ui['th'] ?>">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (!$products) : ?>
          <tr><td colspan="6" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No product matches these filters.</td></tr>
        <?php endif; ?>
        <?php foreach ($products as $p) : ?>
          <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="<?= $ui['strong'] ?>"><?= e($p->getName()) ?></span>
              <span class="<?= $ui['small'] ?>"><?= e($p->getShopName()) ?></span>
            </td>
            <td class="<?= $ui['td'] ?>"><?= e($p->getCategoryName()) ?></td>
            <td class="<?= $ui['td'] ?> product-price"><?= e(ProductController::price($p->getPrice())) ?></td>
            <td class="<?= $ui['td'] ?>"><?= (int) $p->getStock() ?></td>
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="<?= $ui['badge'] ?> <?= $ui['status'][$p->isActive() ? 'active' : 'deactivated'] ?>"><?= $p->isActive() ? 'Shown' : 'Hidden' ?></span>
            </td>
            <td class="<?= $ui['td'] ?>">
              <div class="flex flex-wrap items-center gap-3">
                <form method="post" action="<?= e(route('admin-product-toggle', ['id' => $p->getId()])) ?>">
                  <?= csrf_field() ?><?= $keep() ?>
                  <button type="submit" class="sky-link text-sm font-medium"><?= $p->isActive() ? 'Hide' : 'Show' ?></button>
                </form>
                <form method="post" action="<?= e(route('admin-product-delete', ['id' => $p->getId()])) ?>">
                  <?= csrf_field() ?><?= $keep() ?>
                  <button type="submit" class="sky-link text-sm font-medium" data-confirm="Delete <?= e($p->getName()) ?>? This cannot be undone.">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1) : ?>
    <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 text-sm sm:px-6 dark:border-white/5" aria-label="Pages of the list">
      <span class="text-gray-500 dark:text-gray-400">Page <?= (int) $page ?> of <?= (int) $pages ?></span>
      <span class="flex items-center gap-3">
        <?php if ($page > 1) : ?><a class="<?= $ui['outline'] ?>" href="<?= e($link(['p' => $page - 1])) ?>">Previous</a><?php endif; ?>
        <?php if ($page < $pages) : ?><a class="<?= $ui['outline'] ?>" href="<?= e($link(['p' => $page + 1])) ?>">Next</a><?php endif; ?>
      </span>
    </nav>
  <?php endif; ?>
</div>
