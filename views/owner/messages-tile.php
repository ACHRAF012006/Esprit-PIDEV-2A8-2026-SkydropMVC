<?php
/**
 * S3 Islem - Tile of the owner overview (slot "owner-dashboard"): messages from customers waiting for an answer.
 * Variables: $user (UserModel, the signed-in account). Shown to shop owners only.
 */
if ($user->getRole() !== 'shop_owner') {
    return;
}
$unread = (new MessageController())->unreadCount();
?>
<div class="mb-6 rounded-2xl border border-gray-200 bg-white p-5 md:p-6 dark:border-gray-800 dark:bg-white/3">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <span class="ds-metric-label text-sm text-gray-500 dark:text-gray-400"><i class="bi bi-chat-dots" aria-hidden="true"></i>Messages</span>
      <h4 class="mt-2 text-lg font-semibold text-gray-800 dark:text-white/90">
        <?= $unread > 0 ? (int) $unread . ' new message' . ($unread === 1 ? '' : 's') : 'No new message' ?>
      </h4>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Questions of customers about your shop and your products.</p>
    </div>
    <a href="<?= e(route('owner-messages')) ?>" class="sky-link text-sm font-medium">Open my messages</a>
  </div>
</div>
