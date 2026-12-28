<?php
/**
 * S3 Islem - Shop owner: the conversations of my shop with customers (MessageController::ownerInbox).
 * Variables: $conversations (ConversationModel[], newest first, with the last message and my unread count), $hasShop.
 */
$pageTitle = 'Messages';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
?>
<div class="<?= $ui['card'] ?> p-5 sm:p-6 pr-page">
  <?php if (!$hasShop) : ?>
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">You have no shop yet</h3>
    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Customers write to a shop from its page. Create your shop first.</p>
  <?php elseif (!$conversations) : ?>
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">No message yet</h3>
    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">When a customer writes to your shop (from your shop page or a product), the conversation appears here.</p>
  <?php else : ?>
    <?php $listRoute = 'owner-conversation'; $nameOf = static fn (ConversationModel $c): string => $c->getCustomerName(); require VIEW_PATH . '/partials/message-list.php'; ?>
  <?php endif; ?>
</div>
