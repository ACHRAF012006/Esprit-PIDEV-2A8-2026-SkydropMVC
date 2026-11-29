<?php
/**
 * S6 Hedi - Administrator: vehicles. Only the page content.
 * Variables: $vehicles (VehicleModel[], with the type name from the JOIN), $types (DeliveryTypeModel[]),
 * $statuses [status => label], $filters (type, status).
 */
$pageTitle = 'Vehicles';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
// The colour of each status (TailAdmin classes).
$statusClass = [
    'idle' => 'bg-green-50 text-green-600',
    'busy' => 'bg-orange-50 text-orange-600',
    'maintenance' => $ui['status']['deactivated'],
];
?>
<div class="<?= $ui['card'] ?>">
  <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
      <?= e((string) count($vehicles)) ?> vehicle<?= count($vehicles) === 1 ? '' : 's' ?>
      <span class="simulation-badge">Simulation</span>
    </h3>
    <a class="<?= $ui['primary'] ?>" href="<?= e(route('admin-vehicle-form')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add a vehicle</a>
  </div>
  <form method="get" action="<?= e(route('admin-vehicles')) ?>" class="flex flex-wrap items-end gap-3 border-t border-gray-100 px-5 py-4 sm:px-6 dark:border-white/5">
    <input type="hidden" name="page" value="admin-vehicles">
    <div>
      <label class="<?= $ui['label'] ?>" for="filterType">Delivery type</label>
      <select class="<?= $ui['input'] ?>" id="filterType" name="type">
        <option value="">All types</option>
        <?php foreach ($types as $t) : ?>
          <option value="<?= e((string) $t->getId()) ?>" <?= $t->getId() === $filters['type'] ? 'selected' : '' ?>><?= e($t->getName()) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="<?= $ui['label'] ?>" for="filterStatus">Status</label>
      <select class="<?= $ui['input'] ?>" id="filterStatus" name="status">
        <option value="">Any status</option>
        <?php foreach ($statuses as $key => $label) : ?>
          <option value="<?= e($key) ?>" <?= $key === $filters['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="<?= $ui['outline'] ?>">Filter</button>
    <?php if ($filters['type'] > 0 || $filters['status'] !== '') : ?>
      <a class="sky-link text-sm font-medium" href="<?= e(route('admin-vehicles')) ?>">Clear the filters</a>
    <?php endif; ?>
  </form>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr>
          <th class="<?= $ui['th'] ?>">Code</th>
          <th class="<?= $ui['th'] ?>">Delivery type</th>
          <th class="<?= $ui['th'] ?>">Status</th>
          <th class="<?= $ui['th'] ?>">Battery</th>
          <th class="<?= $ui['th'] ?>">Base</th>
          <th class="<?= $ui['th'] ?>">Change the status</th>
          <th class="<?= $ui['th'] ?>">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (!$vehicles) : ?>
          <tr><td colspan="7" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No vehicle matches these filters.</td></tr>
        <?php endif; ?>
        <?php foreach ($vehicles as $veh) : ?>
          <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
            <td class="px-5 py-4 text-start sm:px-6"><span class="<?= $ui['strong'] ?>"><?= e($veh->getCode()) ?></span></td>
            <td class="<?= $ui['td'] ?>"><?= e($veh->getTypeName()) ?></td>
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="<?= $ui['badge'] ?> <?= $statusClass[$veh->getStatus()] ?? '' ?>"><?= e($veh->getStatusLabel()) ?></span>
            </td>
            <td class="<?= $ui['td'] ?>"><?= e((string) $veh->getBatteryPercent()) ?> %</td>
            <td class="<?= $ui['td'] ?>"><?= e($veh->getBaseName()) ?></td>
            <td class="<?= $ui['td'] ?>">
              <form method="post" action="<?= e(route('admin-vehicle-status', ['id' => $veh->getId()])) ?>" class="flex items-center gap-2">
                <?= csrf_field() ?>
                <label class="sr-only" for="status<?= e((string) $veh->getId()) ?>">Status of <?= e($veh->getCode()) ?></label>
                <select class="<?= $ui['input'] ?>" id="status<?= e((string) $veh->getId()) ?>" name="status">
                  <?php foreach ($statuses as $key => $label) : ?>
                    <option value="<?= e($key) ?>" <?= $key === $veh->getStatus() ? 'selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="sky-link text-sm font-medium">Save</button>
              </form>
            </td>
            <td class="<?= $ui['td'] ?>">
              <div class="flex flex-wrap items-center gap-3">
                <a class="sky-link text-sm font-medium" href="<?= e(route('admin-vehicle-form', ['id' => $veh->getId()])) ?>">Edit</a>
                <form method="post" action="<?= e(route('admin-vehicle-delete', ['id' => $veh->getId()])) ?>">
                  <?= csrf_field() ?>
                  <button type="submit" class="sky-link text-sm font-medium" data-confirm="Delete the vehicle <?= e($veh->getCode()) ?>?">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>