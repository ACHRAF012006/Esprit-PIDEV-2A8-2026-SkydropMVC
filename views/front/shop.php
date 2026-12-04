<?php
/**
 * S2 Mili - Front office: one approved shop with its logo, plan, hours, phone and a small map (ShopController::show).
 * Only the page content. The map is drawn by assets/js/shops.js from the data- attributes of #shopMap.
 * Phone and position are optional: their rows and the map appear only when the owner gave them.
 * Variables: $shop (ShopModel), $hours (ShopHourModel[] keyed by day 1-7; a missing day is closed),
 * $products (ProductModel[] active products, by category), $lowStock (ProductController::LOW_STOCK).
 */
$bannerTitle = $shop->getName();
$bannerParents = [['Shops', 'shops']];
require VIEW_PATH . '/partials/page-banner.php';
$hasPosition = $shop->getLat() !== null && $shop->getLng() !== null;
?>
    <div class="container ds-main">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="ds-card">
                    <div class="ds-card-body">
                        <?php if ($shop->getLogo() !== null) : ?>
                            <img class="shop-logo shop-logo-lg mb-3" src="<?= e(url(ShopController::LOGO_DIR . '/' . $shop->getLogo())) ?>" alt="Logo of <?= e($shop->getName()) ?>">
                        <?php endif; ?>
                        <p class="mb-2">
                            <span class="ds-tag"><?= e($shop->getPlanName()) ?> plan</span>
                            <?php if ($shop->isOpenNow()) : ?>
                                <span class="ds-tag ds-tag-ok">Open now</span>
                            <?php endif; ?>
                        </p>
                        <?php if ($shop->getDescription() !== null) : ?>
                            <p><?= e($shop->getDescription()) ?></p>
                        <?php endif; ?>
                        <dl class="ds-rows mb-0">
                            <?php if ($shop->getPhone() !== null) : ?>
                                <div><dt>Phone</dt><dd><a href="tel:<?= e($shop->getPhone()) ?>"><?= e($shop->getPhone()) ?></a></dd></div>
                            <?php endif; ?>
                            <?php if ($shop->getAddress() !== null) : ?>
                                <div><dt>Address</dt><dd><?= e($shop->getAddress()) ?></dd></div>
                            <?php endif; ?>
                        </dl>
                        <h2 class="h6 mt-4 mb-2">Opening hours</h2>
                        <ul class="shop-week">
                            <?php foreach (ShopHourModel::DAYS as $day => $dayName) : ?>
                                <li class="<?= e($day === $shop->getToday() ? 'is-today' : '') ?>">
                                    <span><?= e($dayName) ?><?php if ($day === $shop->getToday()) : ?> <span class="ds-tag">Today</span><?php endif; ?></span>
                                    <span><?php if (isset($hours[$day])) : ?><?= e(substr($hours[$day]->getOpensAt(), 0, 5)) ?> to <?= e(substr($hours[$day]->getClosesAt(), 0, 5)) ?><?php else : ?>Closed<?php endif; ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <a class="btn btn-outline mt-3" href="<?= e(route('shops')) ?>">Back to the shops</a>
            </div>

            <?php if ($hasPosition) : ?>
                <div class="col-lg-5">
                    <div class="ds-card">
                        <div class="ds-card-body">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <h2 class="h5 mb-0">On the map</h2>
                                <span class="simulation-badge">Simulation</span>
                            </div>
                            <div class="ds-map shop-map" id="shopMap" data-lat="<?= e((string) $shop->getLat()) ?>" data-lng="<?= e((string) $shop->getLng()) ?>"
                                 data-name="<?= e($shop->getName()) ?>" role="img" aria-label="Map around <?= e($shop->getName()) ?>">
                                <p class="shop-map-fallback">
                                    Position <?= e(number_format($shop->getLat(), 4)) ?>, <?= e(number_format($shop->getLng(), 4)) ?>.
                                    <a href="<?= e('https://www.openstreetmap.org/?mlat=' . $shop->getLat() . '&mlon=' . $shop->getLng() . '#map=17/' . $shop->getLat() . '/' . $shop->getLng()) ?>" rel="noopener noreferrer" target="_blank">Open it on OpenStreetMap</a>
                                </p>
                            </div>
                            <p class="ds-muted small mt-2 mb-0">The position is the one typed by the shop owner.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <section class="ds-section shop-products" aria-labelledby="shopProductsTitle">
            <div class="ds-section-head">
                <h2 class="h5" id="shopProductsTitle">Products of <?= e($shop->getName()) ?> (<?= e((string) count($products)) ?>)</h2>
            </div>
            <?php if (!$products) : ?>
                <div class="ds-empty">
                    <p class="ds-muted mb-0">This shop has no product on SKYDROP yet.</p>
                </div>
            <?php else : ?>
                <?php $category = null; ?>
                <?php foreach ($products as $product) : ?>
                    <?php if ($product->getCategoryName() !== $category) : ?>
                        <?php if ($category !== null) : ?></div><?php endif; ?>
                        <?php $category = $product->getCategoryName(); ?>
                        <h3 class="h6 shop-products-category"><?= e($category) ?></h3>
                        <div class="row g-3">
                    <?php endif; ?>
                    <div class="col-sm-6 col-lg-4">
                        <div class="ds-card ds-card-row">
                            <div class="ds-card-body">
                                <h4 class="ds-card-title h6"><a href="<?= e(route('product', ['id' => $product->getId()])) ?>"><?= e($product->getName()) ?></a></h4>
                                <p class="ds-price product-price mb-2"><?= e(ProductController::price($product->getPrice())) ?></p>
                                <?php if ($product->getStock() === 0) : ?>
                                    <span class="ds-tag ds-tag-danger">Out of stock</span>
                                <?php elseif ($product->getStock() <= $lowStock) : ?>
                                    <span class="ds-tag ds-tag-warn">Only <?= e((string) $product->getStock()) ?> left</span>
                                <?php else : ?>
                                    <span class="ds-tag ds-tag-ok">In stock</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
