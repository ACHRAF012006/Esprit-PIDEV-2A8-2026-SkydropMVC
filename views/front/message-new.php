<?php
/**
 * S3 Islem - Front office: write the first message to a shop (MessageController::newForm).
 * Variables: $shop (ShopModel, approved), $product (?ProductModel of that shop), $errors, $old.
 */
$logoUrl = $shop->getLogo() !== null ? url(ShopController::LOGO_DIR . '/' . $shop->getLogo()) : null;
?>
    <div class="container ds-main pr-page">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb pr-breadcrumb">
                <li class="breadcrumb-item"><a href="<?= e(route('messages')) ?>">My messages</a></li>
                <li class="breadcrumb-item active" aria-current="page">New message</li>
            </ol>
        </nav>
        <div class="pr-chat">
            <header class="pr-chat-head">
                <span class="pr-chat-avatar"><?php if ($logoUrl) : ?><img src="<?= e($logoUrl) ?>" alt=""><?php else : ?><?= e(strtoupper(mb_substr($shop->getName(), 0, 1))) ?><?php endif; ?></span>
                <div>
                    <h1 class="pr-h3 mb-0">Message <?= e($shop->getName()) ?></h1>
                    <a class="pr-muted" href="<?= e(route('shop', ['id' => $shop->getId()])) ?>">See the shop</a>
                </div>
            </header>
            <div class="pr-chat-empty">
                <i class="bi bi-chat-dots" aria-hidden="true"></i>
                <p>Ask about a product, the stock, a pickup time or a delivery. The shop owner answers here, in <a href="<?= e(route('messages')) ?>">My messages</a>.</p>
            </div>
            <?php
            $action = route('message-new');
            $hidden = ['shop' => $shop->getId()];
            $placeholder = $product ? 'For example: is it still fresh today? Can I pick it up at 18:00?' : 'Hello, I would like to know...';
            $buttonLabel = 'Send the message';
            require VIEW_PATH . '/partials/message-form.php';
            ?>
        </div>
    </div>
