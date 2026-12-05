<?php
/**
 * S3 Islem - Front office: my conversations with the shops (MessageController::inbox).
 * Variables: $conversations (ConversationModel[], newest first, with the last message and my unread count).
 */
$bannerTitle = 'My messages';
$bannerLead = 'Your conversations with the shops. Write to a shop from its page or from a product.';
require VIEW_PATH . '/partials/page-banner.php';
?>
    <div class="container ds-main pr-page">
        <?php if (!$conversations) : ?>
            <div class="ds-empty">
                <h2 class="h5">No message yet</h2>
                <p class="ds-muted">Open a shop and choose "Message the shop", or "Ask the shop a question" on a product.</p>
                <a class="btn btn-primary" href="<?= e(route('shops')) ?>">See the shops</a>
            </div>
        <?php else : ?>
            <?php $listRoute = 'conversation'; $nameOf = static fn (ConversationModel $c): string => $c->getShopName(); require VIEW_PATH . '/partials/message-list.php'; ?>
        <?php endif; ?>
    </div>
