<?php
/**
 * S6 Hedi - Slot "profile": my default delivery address. A block of the profile page, not a page.
 * Shown to customers only. Variables: $user (UserModel, the signed-in user), passed by the profile page.
 * The data comes from AddressController::defaultOf() (the SQL stays in the controller).
 */
if ($user->getRole() !== 'customer') {
    return;
}
$default = (new AddressController())->defaultOf($user->getId());
?>
<div class="ds-card mb-4" id="my-default-address">
    <div class="ds-card-body">
        <div class="ds-section-head">
            <h2 class="h4">My default address</h2>
            <a href="<?= e(route('my-addresses')) ?>">My addresses</a>
        </div>
        <?php if ($default === null) : ?>
            <p class="ds-muted mb-0">You have no address yet. Add one on the My addresses page.</p>
        <?php else : ?>
            <p class="mb-1"><strong><?= e($default->getLabel()) ?></strong></p>
            <p class="ds-muted mb-2"><?= e($default->getStreet()) ?>, <?= e($default->getCity()) ?></p>
            <a href="<?= e(route('delivery-options', ['address' => $default->getId()])) ?>">See the delivery options</a>
        <?php endif; ?>
    </div>
</div>
