<?php
/**
 * S3 Islem - The messages of one conversation as chat bubbles (mine on the right), shared by the customer page and
 * the shop owner's back office. Only CSS of products.css (no Bootstrap: the back office does not load it).
 * Variables: $messages (MessageModel[], oldest first), $otherName (name shown on the other side's messages).
 */
$me = (int) Auth::id();
$lastDay = null;
?>
<ol class="pr-thread" aria-label="Messages">
    <?php foreach ($messages as $message) : ?>
        <?php
        $mine = $message->getSenderId() === $me;
        $time = strtotime($message->getCreatedAt()) ?: time();
        $day = date('Y-m-d', $time);
        ?>
        <?php if ($day !== $lastDay) : ?>
            <li class="pr-thread-day"><span><?= e($day === date('Y-m-d') ? 'Today' : date('l, F j, Y', $time)) ?></span></li>
            <?php $lastDay = $day; ?>
        <?php endif; ?>
        <li class="pr-msg <?= $mine ? 'pr-msg-mine' : 'pr-msg-other' ?>">
            <div class="pr-msg-bubble">
                <?php if (!$mine) : ?><span class="pr-msg-author"><?= e($otherName) ?></span><?php endif; ?>
                <?php if ($message->getProductId() !== null && $message->getProductName() !== '') : ?>
                    <a class="pr-msg-product" href="<?= e(route('product', ['id' => $message->getProductId()])) ?>">
                        <i class="bi bi-box-seam" aria-hidden="true"></i> About: <?= e($message->getProductName()) ?>
                    </a>
                <?php endif; ?>
                <p><?= e($message->getBody()) ?></p>
                <span class="pr-msg-time">
                    <?= e(date('H:i', $time)) ?>
                    <?php if ($mine) : ?><i class="bi <?= $message->isRead() ? 'bi-check2-all' : 'bi-check2' ?>" aria-label="<?= $message->isRead() ? 'Read' : 'Sent' ?>"></i><?php endif; ?>
                </span>
            </div>
        </li>
    <?php endforeach; ?>
</ol>
