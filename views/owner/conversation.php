<?php
/**
 * S3 Islem - Shop owner: one conversation with a customer of my shop (MessageController::ownerShow).
 * Variables: $conversation (ConversationModel), $messages (MessageModel[]), $errors, $old.
 */
$pageTitle = 'Messages';
require VIEW_PATH . '/partials/back-title.php';
require View::file('partials/user-ui');
?>
<div class="<?= $ui['card'] ?> p-5 sm:p-6 pr-page">
  <div class="pr-chat pr-chat-back">
    <header class="pr-chat-head">
      <span class="pr-chat-avatar"><?= e(strtoupper(mb_substr($conversation->getCustomerName(), 0, 1))) ?></span>
      <div>
        <h3 class="pr-h3 mb-0"><?= e($conversation->getCustomerName()) ?></h3>
        <span class="pr-muted">Customer of <?= e($conversation->getShopName()) ?></span>
      </div>
      <a class="<?= $ui['outline'] ?> ms-auto" href="<?= e(route('owner-messages')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> All messages</a>
    </header>
    <?php $otherName = $conversation->getCustomerName(); require VIEW_PATH . '/partials/message-thread.php'; ?>
    <?php
    $action = route('owner-conversation', ['id' => $conversation->getId()]);
    $placeholder = 'Answer ' . $conversation->getCustomerName() . '...';
    $buttonLabel = 'Send';
    $product = null;
    require VIEW_PATH . '/partials/message-form.php';
    ?>
  </div>
</div>
