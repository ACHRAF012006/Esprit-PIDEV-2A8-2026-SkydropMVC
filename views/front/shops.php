<?php
/**
 * S2 Mili - Front office: the approved shops, higher plan first (ShopController::index). Only the page content.
 * "Shops near me" (assets/js/shops.js) sends the browser's position: the list then shows distances, nearest first.
 * $home is the saved Home address or the default. $near is the optional sorting origin.
 * $errors (q => search too long, position => the position could not be read).
 */
$bannerTitle = 'Shops';
$bannerLead = $near ? 'Nearest shops are shown first.' : 'Local shops approved on SKYDROP. Shops with a higher plan are shown first.';
$showSortDistance = $near !== null && (!$nearDefault || $default !== $home);
require VIEW_PATH . '/partials/page-banner.php';
?>
    <div class="container ds-main">
        <div class="shop-toolbar">
            <form class="ds-search" method="get" action="<?= e(route('shops')) ?>" role="search" novalidate data-validate>
                <input type="hidden" name="page" value="shops">
                <?php if ($nearDefault) : ?><input type="hidden" name="near" value="address">
                <?php elseif ($near) : ?>
                    <input type="hidden" name="lat" value="<?= e((string) $near['lat']) ?>">
                    <input type="hidden" name="lng" value="<?= e((string) $near['lng']) ?>">
                <?php endif; ?>
                <label class="visually-hidden" for="shopSearch">Search a shop by name</label>
                <input class="form-control <?= e(isset($errors['q']) ? 'is-invalid' : '') ?>" type="search" id="shopSearch" name="q" value="<?= e($q) ?>" placeholder="Search shops" data-max-length="80">
                <?php if (isset($errors['q'])) : ?><div class="invalid-feedback"><?= e($errors['q']) ?></div><?php endif; ?>
                <button class="btn btn-primary" type="submit">Search</button>
                <?php if ($q !== '' || $near !== null) : ?>
                    <a class="btn btn-outline" href="<?= e(route('shops')) ?>">Clear</a>
                <?php endif; ?>
            </form>

            <form class="shop-near" id="shopNearForm" method="get" action="<?= e(route('shops')) ?>">
                <input type="hidden" name="page" value="shops">
                <input type="hidden" name="q" value="<?= e(isset($errors['q']) ? '' : $q) ?>">
                <input type="hidden" name="lat" value="">
                <input type="hidden" name="lng" value="">
                <button class="btn btn-outline" type="button" data-near-me data-form="shopNearForm" data-status="shopNearStatus" hidden
                        data-denied-message="Your browser did not share your position. Allow the location for this site (lock icon next to the address), use one of your addresses, or search by name.">
                    <i class="bi bi-geo-alt" aria-hidden="true"></i> Shops near me
                </button>
                <?php if ($default !== null) : ?>
                    <a class="btn btn-outline" href="<?= e(route('shops', ['q' => isset($errors['q']) ? '' : $q, 'near' => 'address'])) ?>">
                        <i class="bi bi-house" aria-hidden="true"></i> Near my address<span class="shop-near-label">(<?= e($default->getLabel()) ?>)</span>
                    </a>
                <?php elseif (Auth::hasRole('customer')) : ?>
                    <a class="btn btn-link btn-sm" href="<?= e(route('my-address-form')) ?>">Add an address to find shops near it</a>
                <?php endif; ?>
            </form>
            <?php if ($near !== null) : ?>
                <span class="ds-muted small">Distances from <?= e($nearDefault ? $default->getLabel() : 'your position') ?>. <span class="simulation-badge">Simulation</span> Shop positions are typed by their owners.</span>
            <?php endif; ?>
            <p class="ds-field-error mb-0" id="shopNearStatus" role="status" aria-live="polite"><?= e($errors['position'] ?? '') ?></p>
        </div>

        <div class="ds-section-head shop-results">
            <h2 class="h5"><?= e((string) count($shops)) ?> shop<?= count($shops) === 1 ? '' : 's' ?><?= e($q !== '' && !isset($errors['q']) ? ' for "' . $q . '"' : '') ?><?= $near ? ' · Nearest first' : '' ?></h2>
        </div>

        <?php if (!$shops) : ?>
            <div class="ds-empty">
                <h2 class="h5">No shop found</h2>
                <p class="ds-muted mb-0"><?= e((string) ($q !== '' ? 'No approved shop has this name. Try another word.' : 'No shop is approved yet.')) ?></p>
            </div>
        <?php else : ?>
            <div class="row g-3">
                <?php foreach ($shops as $shop) :
                    ['cover' => $cover, 'logo' => $logo] = $images[$shop->getId()];
                    $shopUrl = route('shop', ['id' => $shop->getId()]);
                    $km = $shop->getHomeDistanceKm();
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="ds-card ds-card-row shop-card">
                            <div class="shop-card-cover">
                                <?php if ($cover) : ?><img src="<?= e($cover) ?>" alt="" loading="lazy"><?php endif; ?>
                            </div>
                            <div class="ds-card-body">
                                <div class="shop-head">
                                    <div class="shop-logo" aria-hidden="true">
                                        <?php if ($logo) : ?>
                                            <img src="<?= e($logo) ?>" alt="" loading="lazy">
                                        <?php else : ?>
                                            <?= e(mb_strtoupper(mb_substr($shop->getName(), 0, 1))) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="shop-identity">
                                        <h3 class="ds-card-title"><a href="<?= e(route('shop', ['id' => $shop->getId()])) ?>"><?= e($shop->getName()) ?></a></h3>
                                        <div class="shop-badges">
                                            <?php
                                            $tierName = $shop->getPlanName();
                                            require VIEW_PATH . '/partials/shop-tier.php';
                                            ?>
                                            <?php if ($shop->isOpenNow()) : ?>
                                                <span class="shop-state open">Open now</span>
                                            <?php else : ?>
                                                <span class="shop-state closed">Closed</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <ul class="ds-meta">
                                    <?php if ($shop->getAddress() !== null) : ?>
                                        <li><i class="bi bi-geo-alt" aria-hidden="true"></i><?= e($shop->getAddress()) ?></li>
                                    <?php endif; ?>
                                    <li><i class="bi bi-clock" aria-hidden="true"></i><?php if ($shop->getTodayOpensAt() !== null) : ?>Today <?= e(substr($shop->getTodayOpensAt(), 0, 5)) ?> to <?= e(substr((string) $shop->getTodayClosesAt(), 0, 5)) ?><?php else : ?>Closed today<?php endif; ?></li>
                                    <?php if ($home !== null) : ?>
                                        <li class="<?= $km !== null ? 'shop-distance' : '' ?>"><i class="bi bi-house" aria-hidden="true"></i>
                                            <?php if ($km !== null) : ?>
                                                <span title="Straight-line distance"><?= e($km < 0.1 ? '< 0.1' : number_format($km, 1)) ?> km from <?= e($home->getLabel()) ?></span>
                                            <?php else : ?>
                                                Distance unavailable
                                            <?php endif; ?>
                                        </li>
                                    <?php elseif (Auth::hasRole('customer') || !Auth::check()) : ?>
                                        <li><i class="bi bi-house" aria-hidden="true"></i>
                                            <a href="<?= e(route(Auth::check() ? 'my-address-form' : 'login')) ?>"><?= e(Auth::check() ? 'Add an address' : 'Sign in') ?> to see distance from home</a>
                                        </li>
                                    <?php endif; ?>
                                    <?php if ($showSortDistance && (!$home || $km !== null)) : ?>
                                        <li class="<?= $shop->getDistanceKm() !== null ? 'shop-distance' : '' ?>"><i class="bi bi-geo-alt" aria-hidden="true"></i>
                                            <?php if ($shop->getDistanceKm() !== null) : ?>
                                                <?= e(number_format($shop->getDistanceKm(), 1)) ?> km from <?= e($nearDefault ? $default->getLabel() : 'your position') ?>
                                            <?php else : ?>
                                                Position not given
                                            <?php endif; ?>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            <div class="ds-card-footer">
                                <a href="<?= e($shopUrl) ?>">See the shop <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
