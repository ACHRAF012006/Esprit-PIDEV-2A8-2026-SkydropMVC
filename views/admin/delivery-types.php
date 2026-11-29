<?php
/**
 * S6 Hedi - Administrator: delivery types. Only the page content.
 * Variables: $types (DeliveryTypeModel[]), $counts [type id => number of vehicles].
 */
$pageTitle = 'Delivery types';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
?>
<div class="<?= $ui['card'] ?>">
  <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
      <?= e((string) count($types)) ?> delivery type<?= count($types) === 1 ? '' : 's' ?>
      <span class="simulation-badge">Simulation</span>
    </h3>
    <a class="<?= $ui['primary'] ?>" href="<?= e(route('admin-delivery-type-form')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add a delivery type</a>
  </div>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr>
          <th class="<?= $ui['th'] ?>">Name</th>
          <th class="<?= $ui['th'] ?>">Kind</th>
          <th class="<?= $ui['th'] ?>">Max weight</th>
          <th class="<?= $ui['th'] ?>">Max distance</th>
          <th class="<?= $ui['th'] ?>">Fee</th>
          <th class="<?= $ui['th'] ?>">Vehicles</th>
          <th class="<?= $ui['th'] ?>">Status</th>
          <th class="<?= $ui['th'] ?>">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (!$types) : ?>
          <tr><td colspan="8" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No delivery type yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($types as $t) : ?>
          <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
            <td class="px-5 py-4 text-start sm:px-6"><span class="<?= $ui['strong'] ?>"><?= e($t->getName()) ?></span></td>
            <td class="<?= $ui['td'] ?>"><?= e($t->getKindLabel()) ?></td>
            <td class="<?= $ui['td'] ?>"><?= e(number_format($t->getMaxWeightGrams())) ?> g</td>
            <td class="<?= $ui['td'] ?>"><?= e(number_format($t->getMaxDistanceKm(), 2)) ?> km</td>
            <td class="<?= $ui['td'] ?>"><?= e(number_format($t->getBaseFee(), 3)) ?> TND + <?= e(number_format($t->getFeePerKm(), 3)) ?> TND/km</td>
            <td class="<?= $ui['td'] ?>"><?= e((string) ($counts[$t->getId()] ?? 0)) ?></td>
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="<?= $ui['badge'] ?> <?= $ui['status'][$t->isActive() ? 'active' : 'deactivated'] ?>"><?= $t->isActive() ? 'Active' : 'Inactive' ?></span>
            </td>
            <td class="<?= $ui['td'] ?>">
              <div class="flex flex-wrap items-center gap-3">
                <a class="sky-link text-sm font-medium" href="<?= e(route('admin-delivery-type-form', ['id' => $t->getId()])) ?>">Edit</a>
                <form method="post" action="<?= e(route('admin-delivery-type-delete', ['id' => $t->getId()])) ?>">
                  <?= csrf_field() ?>
                  <button type="submit" class="sky-link text-sm font-medium" data-confirm="Delete the delivery type <?= e($t->getName()) ?>?">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>