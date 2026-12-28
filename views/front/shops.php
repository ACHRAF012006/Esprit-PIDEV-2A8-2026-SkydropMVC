<?php
/**
 * S2 Mili - Front office: the approved shops, higher plan first (ShopController::index). Only the page content.
 * "Shops near me" (assets/js/shops.js) sends the browser's position: the list then shows distances, nearest first.
 * Variables: $shops (ShopModel[]), $q (search text), $near (['lat', 'lng'] or null),
 * $errors (q => search too long, position => the position could not be read).
 */
$bannerTitle = 'Shops';
$bannerLead = 'Local shops approved on SKYDROP. Shops with a higher plan are shown first.';
require VIEW_PATH . '/partials/page-banner.php';
?>
    <div class="container ds-main">
        <form class="ds-search mb-4" method="get" action="<?= e(route('shops')) ?>" role="search" novalidate data-validate>
            <input type="hidden" name="page" value="shops">
            <label class="visually-hidden" for="shopSearch">Search a shop by name</label>
            <input class="form-control <?= e(isset($errors['q']) ? 'is-invalid' : '') ?>" type="search" id="shopSearch" name="q" value="<?= e($q) ?>" placeholder="Search a shop by name" data-max-length="80">
            <?php if (isset($errors['q'])) : ?><div class="invalid-feedback"><?= e($errors['q']) ?></div><?php endif; ?>
            <button class="btn btn-primary" type="submit">Search</button>
            <?php if ($q !== '' || $near !== null) : ?>
                <a class="btn btn-outline" href="<?= e(route('shops')) ?>">Clear</a>
            <?php endif; ?>
        </form>

        <form class="shop-near mb-4" id="shopNearForm" method="get" action="<?= e(route('shops')) ?>">
            <input type="hidden" name="page" value="shops">
            <input type="hidden" name="q" value="<?= e(isset($errors['q']) ? '' : $q) ?>">
            <input type="hidden" name="lat" value="">
            <input type="hidden" name="lng" value="">
            <button class="btn btn-outline" type="button" data-near-me data-form="shopNearForm" data-status="shopNearStatus" hidden
                    data-denied-message="Your browser did not share your position. Allow the location for this site (lock icon next to the address), use one of your addresses, or search by name.">
                <i class="bi bi-geo-alt" aria-hidden="true"></i> Shops near me
            </button>
            <?php if ($home !== null) : ?>
                <a class="btn btn-outline" href="<?= e(route('shops', ['q' => isset($errors['q']) ? '' : $q, 'lat' => number_format($home->getLat(), 6, '.', ''), 'lng' => number_format($home->getLng(), 6, '.', '')])) ?>">
                    <i class="bi bi-house" aria-hidden="true"></i> Near my address (<?= e($home->getLabel()) ?>)
                </a>
            <?php elseif (Auth::hasRole('customer')) : ?>
                <a class="btn btn-link btn-sm" href="<?= e(route('my-address-form')) ?>">Add an address to find shops near it</a>
            <?php endif; ?>
            <?php if ($near !== null) : ?>
                <span class="ds-muted small">Nearest first, from your position. <span class="simulation-badge">Simulation</span> Shop positions are typed by their owners.</span>
            <?php endif; ?>
            <p class="ds-field-error mb-0" id="shopNearStatus" role="status" aria-live="polite"><?= e($errors['position'] ?? '') ?></p>
        </form>

        <div class="ds-section-head">
            <h2 class="h5"><?= e((string) (count($shops))) ?> shop<?= e((string) (count($shops) === 1 ? '' : 's')) ?><?= e($q !== '' && !isset($errors['q']) ? ' for "' . $q . '"' : '') ?><?= e($near !== null ? ', nearest first' : '') ?></h2>
        </div>

        <?php if (!$shops) : ?>
            <div class="ds-empty">
                <h2 class="h5">No shop found</h2>
                <p class="ds-muted mb-0"><?= e((string) ($q !== '' ? 'No approved shop has this name. Try another word.' : 'No shop is approved yet.')) ?></p>
            </div>
        <?php else : ?>
            <div class="row g-3">
                <?php foreach ($shops as $shop) : ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="ds-card ds-card-row">
                            <div class="ds-card-body">
                                <div class="shop-head">
                                    <?php if ($shop->getLogo() !== null) : ?>
                                        <img class="shop-logo" src="<?= e(url(ShopController::LOGO_DIR . '/' . $shop->getLogo())) ?>" alt="" loading="lazy">
                                    <?php endif; ?>
                                    <h3 class="ds-card-title"><a href="<?= e(route('shop', ['id' => $shop->getId()])) ?>"><?= e($shop->getName()) ?></a></h3>
                                </div>
                                <p class="mb-2">
                                    <span class="ds-tag"><?= e($shop->getPlanName()) ?></span>
                                    <?php if ($shop->isOpenNow()) : ?>
                                        <span class="ds-tag ds-tag-ok">Open now</span>
                                    <?php endif; ?>
                                    <?php if ($shop->getDistanceKm() !== null) : ?>
                                        <span class="ds-tag"><?= e(number_format($shop->getDistanceKm(), 1)) ?> km away</span>
                                    <?php elseif ($near !== null) : ?>
                                        <span class="ds-tag">Position not given</span>
                                    <?php endif; ?>
                                </p>
                                <ul class="ds-meta">
                                    <?php if ($shop->getAddress() !== null) : ?>
                                        <li><i class="bi bi-geo-alt" aria-hidden="true"></i><?= e($shop->getAddress()) ?></li>
                                    <?php endif; ?>
                                    <li><i class="bi bi-clock" aria-hidden="true"></i><?php if ($shop->getTodayOpensAt() !== null) : ?>Today <?= e(substr($shop->getTodayOpensAt(), 0, 5)) ?> to <?= e(substr((string) $shop->getTodayClosesAt(), 0, 5)) ?><?php else : ?>Closed today<?php endif; ?></li>
                                </ul>
                            </div>
                            <div class="ds-card-footer">
                                <a href="<?= e(route('shop', ['id' => $shop->getId()])) ?>">See the shop</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
