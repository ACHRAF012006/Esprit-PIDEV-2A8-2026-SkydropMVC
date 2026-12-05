<?php
/**
 * S3 Islem - The "write a message" form, shared by the customer pages and the shop owner's back office.
 * Variables: $action (URL of the POST), $errors, $old, optional $product (?ProductModel the message is about),
 * $hidden (extra hidden fields [name => value]), $placeholder, $buttonLabel.
 */
$bodyError = $errors['body'] ?? null;
?>
<form class="pr-msg-form" id="reply" method="post" action="<?= e($action) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <?php foreach (($hidden ?? []) as $name => $value) : ?>
        <input type="hidden" name="<?= e((string) $name) ?>" value="<?= e((string) $value) ?>">
    <?php endforeach; ?>
    <?php if (!empty($product)) : ?>
        <input type="hidden" name="product" value="<?= (int) $product->getId() ?>">
        <p class="pr-msg-about">
            <i class="bi bi-box-seam" aria-hidden="true"></i> About: <strong><?= e($product->getName()) ?></strong>
        </p>
    <?php endif; ?>
    <label class="pr-msg-label" for="messageBody">Your message</label>
    <textarea class="pr-msg-input <?= $bodyError ? 'is-invalid' : '' ?>" id="messageBody" name="body" rows="3"
              placeholder="<?= e($placeholder ?? 'Write your message...') ?>"
              data-required data-min-length="<?= MessageController::BODY_MIN ?>" data-max-length="<?= MessageController::BODY_MAX ?>"
              maxlength="<?= MessageController::BODY_MAX ?>"><?= e((string) ($old['body'] ?? '')) ?></textarea>
    <?php if ($bodyError) : ?><div class="pr-msg-error"><?= e($bodyError) ?></div><?php endif; ?>
    <div class="pr-msg-actions">
        <span class="pr-muted">2 to <?= MessageController::BODY_MAX ?> characters. Never send a password or a card number.</span>
        <button class="pr-msg-send" type="submit"><i class="bi bi-send" aria-hidden="true"></i> <?= e($buttonLabel ?? 'Send') ?></button>
    </div>
</form>
