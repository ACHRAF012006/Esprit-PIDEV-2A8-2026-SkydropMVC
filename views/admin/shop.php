<?php
/**
 * S2 Mili - Administrator: one shop with its logo, its owner and plan, then approve, reject (with a review note) and delete.
 * Only the page content. Variables: $shop (ShopModel), $hours (ShopHourModel[] keyed by day, a missing day is closed),
 * $errors (review_note), $old (review_note typed before).
 */
$pageTitle = $shop->getName();
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
$statusClass = [
    'pending' => 'bg-orange-50 text-orange-600 dark:bg-orange-500/15 dark:text-orange-400',
    'approved' => 'bg-green-50 text-green-600 dark:bg-green-500/15 dark:text-green-400',
    'rejected' => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400',
];
$textarea = str_replace('h-11', 'h-auto', $field('review_note'));
?>
<div class="grid grid-cols-12 gap-6">
  <div class="<?= e((string) ($ui['card'])) ?> col-span-12 p-5 sm:p-6 xl:col-span-7">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex items-center gap-4">
        <?php if ($shop->getLogo() !== null) : ?>
          <img class="size-20 shrink-0 rounded-xl border border-gray-200 bg-white object-contain p-2 dark:border-gray-800"
               src="<?= e(url(ShopController::LOGO_DIR . '/' . $shop->getLogo())) ?>" alt="Logo of <?= e($shop->getName()) ?>">
        <?php else : ?>
          <span class="flex size-20 shrink-0 items-center justify-center rounded-xl border border-gray-200 text-center text-xs text-gray-500 dark:border-gray-800 dark:text-gray-400">No logo yet</span>
        <?php endif; ?>
        <div>
          <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e($shop->getName()) ?></h3>
          <p class="<?= e((string) ($ui['small'])) ?>">Shop #<?= e((string) ((int) $shop->getId())) ?>, created on <?= e(substr($shop->getCreatedAt(), 0, 16)) ?></p>
        </div>
      </div>
      <span class="<?= e((string) ($ui['badge'])) ?> <?= e((string) ($statusClass[$shop->getStatus()] ?? '')) ?>"><?= e($shop->getStatusLabel()) ?></span>
    </div>
    <!-- S3 Islem: the cover photo of the shop page, checked here like the logo before approving. -->
    <div class="mt-5">
      <p class="<?= e((string) ($ui['small'])) ?> mb-1.5">Cover photo of the shop page</p>
      <?php if ($shop->getCover() !== null) : ?>
        <img class="pr-owner-cover" src="<?= e(url(ShopController::LOGO_DIR . '/' . $shop->getCover())) ?>" alt="Cover photo of <?= e($shop->getName()) ?>">
      <?php else : ?>
        <p class="<?= e((string) ($ui['small'])) ?>">No cover photo: the shop page shows a plain coloured band.</p>
      <?php endif; ?>
    </div>
    <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div><dt class="<?= e((string) ($ui['small'])) ?>">Owner</dt><dd class="<?= e((string) ($ui['strong'])) ?>"><a class="sky-link" href="<?= e(route('admin-user', ['id' => $shop->getOwnerId()])) ?>">@<?= e($shop->getOwnerUsername()) ?></a></dd></div>
      <div><dt class="<?= e((string) ($ui['small'])) ?>">Plan</dt><dd class="<?= e((string) ($ui['strong'])) ?>"><?= e($shop->getPlanName()) ?> (weight <?= e((string) ((int) $shop->getRankWeight())) ?>)</dd></div>
      <div><dt class="<?= e((string) ($ui['small'])) ?>">Phone</dt><dd class="<?= e((string) ($ui['strong'])) ?>"><?= e($shop->getPhone() ?? 'Not given') ?></dd></div>
      <div><dt class="<?= e((string) ($ui['small'])) ?>">Hours</dt><dd class="<?= e((string) ($ui['strong'])) ?>">
        <?php foreach (ShopHourModel::DAYS as $day => $dayName) : ?>
          <span class="block"><?= e(substr($dayName, 0, 3)) ?>: <?= e(isset($hours[$day]) ? substr($hours[$day]->getOpensAt(), 0, 5) . ' to ' . substr($hours[$day]->getClosesAt(), 0, 5) : 'Closed') ?></span>
        <?php endforeach; ?>
      </dd></div>
      <div><dt class="<?= e((string) ($ui['small'])) ?>">Address</dt><dd class="<?= e((string) ($ui['strong'])) ?>"><?= e($shop->getAddress() ?? 'Not given') ?></dd></div>
      <div><dt class="<?= e((string) ($ui['small'])) ?>">Position</dt><dd class="<?= e((string) ($ui['strong'])) ?>">
        <?php if ($shop->getLat() !== null && $shop->getLng() !== null) : ?>
          <?= e(number_format($shop->getLat(), 6)) ?>, <?= e(number_format($shop->getLng(), 6)) ?> <span class="simulation-badge">Simulation</span>
        <?php else : ?>
          Not given
        <?php endif; ?>
      </dd></div>
    </dl>
    <div class="mt-4">
      <p class="<?= e((string) ($ui['small'])) ?>">Description</p>
      <p class="mt-1 text-sm text-gray-800 dark:text-white/90"><?= e($shop->getDescription() ?? 'No description.') ?></p>
    </div>
    <?php if ($shop->getReviewNote() !== null) : ?>
      <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-600 dark:bg-red-500/15 dark:text-red-400">
        <strong>Review note:</strong> <?= e($shop->getReviewNote()) ?>
      </div>
    <?php endif; ?>
    <div class="mt-6 flex flex-wrap items-center gap-3">
      <?php if ($shop->getStatus() !== 'approved') : ?>
        <form method="post" action="<?= e(route('admin-shop-approve', ['id' => $shop->getId()])) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="<?= e((string) ($ui['primary'])) ?>">Approve</button>
        </form>
      <?php else : ?>
        <a class="<?= e((string) ($ui['outline'])) ?>" href="<?= e(route('shop', ['id' => $shop->getId()])) ?>">See the public page</a>
      <?php endif; ?>
      <form method="post" action="<?= e(route('admin-shop-delete', ['id' => $shop->getId()])) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="<?= e((string) ($ui['outline'])) ?>" data-confirm="Delete the shop <?= e($shop->getName()) ?>? This cannot be undone.">Delete</button>
      </form>
      <a class="sky-link text-sm font-medium" href="<?= e(route('admin-shops')) ?>">Back to the shops</a>
    </div>
  </div>

  <div class="<?= e((string) ($ui['card'])) ?> col-span-12 p-5 sm:p-6 xl:col-span-5">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e((string) ($shop->getStatus() === 'rejected' ? 'Change the review note' : 'Reject this shop')) ?></h3>
    <p class="<?= e((string) ($ui['help'])) ?>">The shop is hidden from customers. Its owner reads your note on his shop page.</p>
    <form class="mt-4" method="post" action="<?= e(route('admin-shop-reject', ['id' => $shop->getId()])) ?>" novalidate data-validate>
      <?= csrf_field() ?>
      <label class="<?= e((string) ($ui['label'])) ?>" for="review_note">Review note</label>
      <textarea class="<?= e((string) ($textarea)) ?>" id="review_note" name="review_note" rows="4" data-required data-max-length="255" maxlength="255"><?= e((string) ($old['review_note'] ?? $shop->getReviewNote() ?? '')) ?></textarea>
      <?= $error('review_note', 'Required, at most 255 characters.') ?>
      <button type="submit" class="<?= e((string) ($ui['outline'])) ?> mt-4">Reject with this note</button>
    </form>
  </div>
</div>
