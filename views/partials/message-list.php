<?php
/**
 * S3 Islem - A list of conversations (inbox), shared by the customer page and the shop owner's back office.
 * Variables: $conversations (ConversationModel[]), $listRoute (page key of one conversation),
 * $nameOf (fn(ConversationModel): string, the other side's name), optional $showLogo (customer side: the shop logo).
 */
?>
<ul class="pr-inbox">
    <?php foreach ($conversations as $c) : ?>
        <?php
        $name = $nameOf($c);
        $logo = !empty($showLogo ?? true) && $c->getShopLogo() !== null && $listRoute === 'conversation'
            ? url(ShopController::LOGO_DIR . '/' . $c->getShopLogo()) : null;
        $when = strtotime($c->getLastMessageAt()) ?: time();
        ?>
        <li>
            <a class="pr-inbox-item <?= $c->getUnread() > 0 ? 'is-unread' : '' ?>" href="<?= e(route($listRoute, ['id' => $c->getId()])) ?>#reply">
                <span class="pr-chat-avatar"><?php if ($logo) : ?><img src="<?= e($logo) ?>" alt=""><?php else : ?><?= e(strtoupper(mb_substr($name, 0, 1))) ?><?php endif; ?></span>
                <span class="pr-inbox-text">
                    <span class="pr-inbox-name"><?= e($name) ?></span>
                    <span class="pr-inbox-last"><?= e(mb_strimwidth($c->getLastBody(), 0, 90, '...')) ?></span>
                </span>
                <span class="pr-inbox-meta">
                    <span class="pr-inbox-when"><?= e(date('Y-m-d', $when) === date('Y-m-d') ? date('H:i', $when) : date('M j', $when)) ?></span>
                    <?php if ($c->getUnread() > 0) : ?>
                        <span class="pr-badge" aria-label="<?= (int) $c->getUnread() ?> unread"><?= (int) $c->getUnread() ?></span>
                    <?php endif; ?>
                </span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
