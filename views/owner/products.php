<?php
/**
 * S3 Islem - Shop owner: the products of my shop (OwnerProductController::index). Only the page content.
 * Variables: $state (missing-part | no-shop | pending | rejected | approved), $shop (?ShopModel), $products
 * (ProductModel[] with their category, from the JOIN categories), $maxProducts (?int, the plan limit), $lowStock (int),
 * $shopPageReady (bool: Mili's "My shop" page exists).
 */
$pageTitle = 'My products';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
$messages = [
    'missing-part' => ['Shops are not installed yet', 'Your products appear here once the shops part of SKYDROP is added.'],
    'no-shop' => ['You have no shop yet', 'Create your shop first. Once an administrator approves it, you can add your products here.'],
    'pending' => ['Your shop is waiting for approval', 'An administrator checks every new shop. You can add products as soon as it is approved.'],
    'rejected' => ['Your shop was not approved', 'Read the administrator\'s note on your shop page, change your shop and send it again.'],
];
$full = $maxProducts !== null && count($products) >= $maxProducts;
?>
<?php if ($state !== 'approved') : ?>
  <div class="<?= $ui['card'] ?> p-5 sm:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e($messages[$state][0]) ?></h3>
    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400"><?= e($messages[$state][1]) ?></p>
    <?php if ($state !== 'missing-part' && $shopPageReady) : ?>
      <a class="<?= $ui['outline'] ?> mt-4" href="<?= e(route('owner-shop')) ?>"><i class="bi bi-shop" aria-hidden="true"></i> My shop</a>
    <?php endif; ?>
  </div>
<?php else : ?>
  <?php if ((new PromotionModel())->installed()) : ?>
    <a class="<?= $ui['outline'] ?> mb-4" href="<?= e(route('owner-promotions')) ?>">Offres flash</a>
  <?php endif; ?>
  <div class="<?= $ui['card'] ?>">
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
      <div>
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e($shop->getName()) ?></h3>
        <p class="text-sm text-gray-500 dark:text-gray-400">
          <?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?><?= $maxProducts !== null ? ' of ' . (int) $maxProducts . ' allowed by your plan' : '' ?>
        </p>
      </div>
      <?php if ($full) : ?>
        <p class="text-sm text-gray-500 dark:text-gray-400">Your plan is full: delete a product or choose a higher plan to add another one.</p>
      <?php else : ?>
        <a class="<?= $ui['primary'] ?>" href="<?= e(route('owner-product-form')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add a product</a>
      <?php endif; ?>
    </div>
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
            <tr><td colspan="6" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No product yet. Add your first product.</td></tr>
          <?php endif; ?>
          <?php foreach ($products as $p) : ?>
            <?php $low = $p->getStock() <= $lowStock; ?>
            <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2 <?= $low ? 'product-low-stock' : '' ?>">
              <td class="px-5 py-4 text-start sm:px-6">
                <span class="<?= $ui['strong'] ?>"><?= e($p->getName()) ?></span>
                <span class="<?= $ui['small'] ?>"><?= e(number_format($p->getWeightGrams(), 0, '.', ' ')) ?> g</span>
              </td>
              <td class="<?= $ui['td'] ?>"><?= e($p->getCategoryName()) ?></td>
              <td class="<?= $ui['td'] ?> product-price"><?= e(ProductController::price($p->getPrice())) ?></td>
              <td class="px-5 py-4 text-start sm:px-6">
                <span class="<?= $ui['strong'] ?>"><?= (int) $p->getStock() ?></span>
                <?php if ($p->getStock() === 0) : ?>
                  <span class="<?= $ui['badge'] ?> bg-red-50 text-red-600">Out of stock</span>
                <?php elseif ($low) : ?>
                  <span class="<?= $ui['badge'] ?> bg-orange-50 text-orange-600">Low stock</span>
                <?php endif; ?>
              </td>
              <td class="px-5 py-4 text-start sm:px-6">
                <span class="<?= $ui['badge'] ?> <?= $ui['status'][$p->isActive() ? 'active' : 'deactivated'] ?>"><?= $p->isActive() ? 'Shown' : 'Hidden' ?></span>
              </td>
              <td class="<?= $ui['td'] ?>">
                <div class="flex flex-wrap items-center gap-3">
                  <a class="sky-link text-sm font-medium" href="<?= e(route('owner-product-form', ['id' => $p->getId()])) ?>">Edit</a>
                  <form method="post" action="<?= e(route('owner-product-delete', ['id' => $p->getId()])) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="sky-link text-sm font-medium" data-confirm="Delete <?= e($p->getName()) ?>? This cannot be undone.">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
