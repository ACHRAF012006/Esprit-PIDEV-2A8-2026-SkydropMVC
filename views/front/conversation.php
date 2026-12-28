<?php
/**
 * S3 Islem - Front office: one of my conversations with a shop (MessageController::show).
 * Variables: $conversation (ConversationModel), $messages (MessageModel[]), $product (?ProductModel to attach), $errors, $old.
 */
$logoUrl = $conversation->getShopLogo() !== null ? url(ShopController::LOGO_DIR . '/' . $conversation->getShopLogo()) : null;
?>
    <div class="container ds-main pr-page">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb pr-breadcrumb">
                <li class="breadcrumb-item"><a href="<?= e(route('messages')) ?>">My messages</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($conversation->getShopName()) ?></li>
            </ol>
        </nav>
        <div class="pr-chat">
            <header class="pr-chat-head">
                <span class="pr-chat-avatar"><?php if ($logoUrl) : ?><img src="<?= e($logoUrl) ?>" alt=""><?php else : ?><?= e(strtoupper(mb_substr($conversation->getShopName(), 0, 1))) ?><?php endif; ?></span>
                <div>
                    <h1 class="pr-h3 mb-0"><?= e($conversation->getShopName()) ?></h1>
                    <a class="pr-muted" href="<?= e(route('shop', ['id' => $conversation->getShopId()])) ?>">See the shop</a>
                </div>
            </header>
            <?php $otherName = $conversation->getShopName(); require VIEW_PATH . '/partials/message-thread.php'; ?>
            <?php
            $action = route('conversation', ['id' => $conversation->getId()]);
            $placeholder = 'Write to ' . $conversation->getShopName() . '...';
            $buttonLabel = 'Send';
            require VIEW_PATH . '/partials/message-form.php';
            ?>
        </div>
    </div>
