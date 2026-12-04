<?php
/**
 * S6 Hedi - Tile of the admin overview (slot "admin-dashboard"): how many vehicles are idle, busy and in maintenance.
 * The overview page belongs to another part, so this tile reads the numbers with AdminVehicleController::countByStatus()
 * (the SQL stays in the controller).
 */
$counts = (new AdminVehicleController())->countByStatus();
$statusClass = [
    'idle' => 'bg-green-50 text-green-600 dark:bg-green-500/15 dark:text-green-400',
    'busy' => 'bg-orange-50 text-orange-600 dark:bg-orange-500/15 dark:text-orange-400',
    'maintenance' => 'bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-gray-300',
];
?>
<div class="mb-6 rounded-2xl border border-gray-200 bg-white p-5 md:p-6 dark:border-gray-800 dark:bg-white/3">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <span class="ds-metric-label text-sm text-gray-500 dark:text-gray-400"><i class="bi bi-truck" aria-hidden="true"></i>Delivery fleet</span>
      <h4 class="mt-2 text-title-sm font-bold text-gray-800 dark:text-white/90"><?= e((string) array_sum($counts)) ?> vehicles</h4>
    </div>
    <a href="<?= e(route('admin-vehicles')) ?>" class="sky-link text-sm font-medium">View</a>
  </div>
  <div class="mt-4 flex flex-wrap gap-2">
    <?php foreach (VehicleModel::STATUSES as $status => $label) : ?>
      <a href="<?= e(route('admin-vehicles', ['status' => $status])) ?>"
         class="inline-flex h-6 w-fit items-center rounded-lg px-2.5 py-0.5 text-sm font-medium whitespace-nowrap <?= e($statusClass[$status] ?? '') ?>">
        <?= e($label) ?>: <?= e((string) ($counts[$status] ?? 0)) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>
