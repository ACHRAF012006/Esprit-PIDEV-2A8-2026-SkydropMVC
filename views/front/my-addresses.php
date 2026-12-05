<?php
/**
 * S6 Hedi - Customer: my delivery addresses. Only the page content.
 * Variables: $addresses (AddressModel[], the default one first), $max (at most this many addresses).
 */
$bannerTitle = 'My addresses';
$bannerParents = [['My profile', 'profile', ['open' => 'addresses']]];
$bannerLead = 'Where we deliver your orders. Your default address is used first.';
require VIEW_PATH . '/partials/page-banner.php';
$full = count($addresses) >= $max;
?>
    <div class="container ds-main">
        <div class="ds-section-head">
            <h2 class="h5"><?= e((string) count($addresses)) ?> of <?= e((string) $max) ?> addresses</h2>
            <?php if (!$full) : ?>
                <a class="btn btn-primary" href="<?= e(route('my-address-form')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add an address</a>
            <?php else : ?>
                <p>You have <?= e((string) $max) ?> addresses: delete one to add another.</p>
            <?php endif; ?>
        </div>

        <?php if (!$addresses) : ?>
            <div class="ds-empty">
                <h2 class="h5">No address yet</h2>
                <p class="ds-muted mb-0">Add the address where you want your orders. The first one becomes your default address.</p>
            </div>
        <?php else : ?>
            <div class="row g-3">
                <?php foreach ($addresses as $a) : ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="ds-card ds-card-row">
                            <div class="ds-card-body">
                                <h3 class="ds-card-title"><?= e($a->getLabel()) ?></h3>
                                <?php if ($a->isDefault()) : ?>
                                    <p class="mb-2"><span class="ds-tag ds-tag-ok">Default address</span></p>
                                <?php endif; ?>
                                <ul class="ds-meta">
                                    <li><i class="bi bi-geo-alt" aria-hidden="true"></i><?= e($a->getStreet()) ?>, <?= e($a->getCity()) ?></li>
                                    <li><i class="bi bi-pin-map" aria-hidden="true"></i><?= e(number_format($a->getLat(), 6, '.', '')) ?>, <?= e(number_format($a->getLng(), 6, '.', '')) ?>
                                        <span class="simulation-badge">Simulation</span></li>
                                </ul>
                            </div>
                            <div class="ds-card-footer d-flex flex-wrap align-items-center gap-3">
                                <a href="<?= e(route('delivery-options', ['address' => $a->getId()])) ?>">Delivery options</a>
                                <a href="<?= e(route('my-address-form', ['id' => $a->getId()])) ?>">Edit</a>
                                <?php if (!$a->isDefault()) : ?>
                                    <form method="post" action="<?= e(route('my-address-default', ['id' => $a->getId()])) ?>">
                                        <?= csrf_field() ?>
                                        <button class="delivery-link-button" type="submit">Make default</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= e(route('my-address-delete', ['id' => $a->getId()])) ?>"
                                      data-confirm="Delete the address <?= e($a->getLabel()) ?>?">
                                    <?= csrf_field() ?>
                                    <button class="delivery-link-button text-danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
