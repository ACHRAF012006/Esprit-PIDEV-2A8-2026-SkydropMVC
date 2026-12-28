<?php
/**
 * S2 Mili - Front office: one approved shop (ShopController::show). Only the page content.
 * S3 Islem - Profile layout: cover photo, logo, name, rating of its products, "Message the shop", then all its
 * products as product cards (by category, with a jump list) and, on the side, About / opening hours / map.
 * The map is drawn by assets/js/shops.js from the data- attributes of #shopMap.
 * Phone and position are optional: their rows and the map appear only when the owner gave them.
 * Variables: $shop (ShopModel), $hours (ShopHourModel[] keyed by day 1-7; a missing day is closed),
 * $products (ProductModel[] shown products with rating and main photo, by category), $shopRating (avg, count),
 * $canMessage (show the message button), $lowStock (ProductController::LOW_STOCK).
 */
$hasPosition = $shop->getLat() !== null && $shop->getLng() !== null;
<<<<<<< HEAD
$logoUrl = $shop->getLogo() !== null ? url(ShopController::LOGO_DIR . '/' . $shop->getLogo()) : null;
$coverUrl = $shop->getCover() !== null ? url(ShopController::LOGO_DIR . '/' . $shop->getCover()) : null;
=======
['logo' => $logoUrl, 'cover' => $coverUrl] = $images;
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
$byCategory = [];
foreach ($products as $p) {
    $byCategory[$p->getCategoryName()][] = $p;
}
$slug = static fn (string $name): string => 'cat-' . trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
$messageUrl = $canMessage ? route('message-new', ['shop' => $shop->getId()]) : null;
?>
    <div class="container ds-main pr-page pr-shop">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb pr-breadcrumb">
                <li class="breadcrumb-item"><a href="<?= e(route('home')) ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(route('shops')) ?>">Shops</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($shop->getName()) ?></li>
            </ol>
        </nav>

        <!-- Profile header -->
        <header class="pr-shop-head">
            <div class="pr-shop-cover <?= $coverUrl ? 'has-photo' : '' ?>">
                <?php if ($coverUrl) : ?><img src="<?= e($coverUrl) ?>" alt=""><?php endif; ?>
            </div>
            <div class="pr-shop-id">
                <div class="pr-shop-logo">
                    <?php if ($logoUrl) : ?>
                        <img src="<?= e($logoUrl) ?>" alt="Logo of <?= e($shop->getName()) ?>">
                    <?php else : ?>
                        <span aria-hidden="true"><?= e(strtoupper(mb_substr($shop->getName(), 0, 1))) ?></span>
                    <?php endif; ?>
                </div>
                <div class="pr-shop-title">
                    <h1 class="pr-h1"><?= e($shop->getName()) ?></h1>
                    <p class="pr-shop-tags">
                        <span class="ds-tag"><?= e($shop->getPlanName()) ?> plan</span>
                        <?php if ($shop->isOpenNow()) : ?>
                            <span class="ds-tag ds-tag-ok">Open now</span>
                        <?php else : ?>
                            <span class="ds-tag ds-tag-muted">Closed now</span>
                        <?php endif; ?>
                        <span class="pr-muted"><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?></span>
                    </p>
                    <p class="pr-rating pr-rating-lg mb-0">
                        <?php if ($shopRating['count'] > 0) : ?>
                            <span class="pr-rating-num"><?= e(number_format($shopRating['avg'], 1)) ?></span>
                            <?php $rating = $shopRating['avg']; require VIEW_PATH . '/partials/stars.php'; ?>
                            <span class="pr-rating-count"><?= (int) $shopRating['count'] ?> product review<?= $shopRating['count'] === 1 ? '' : 's' ?></span>
                        <?php else : ?>
                            <span class="pr-rating-none">No product review yet</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="pr-shop-actions">
                    <?php if ($messageUrl) : ?>
                        <a class="btn btn-primary" href="<?= e($messageUrl) ?>"><i class="bi bi-chat-dots" aria-hidden="true"></i> Message the shop</a>
                    <?php endif; ?>
                    <?php if ($shop->getPhone() !== null) : ?>
                        <a class="btn btn-outline" href="tel:<?= e($shop->getPhone()) ?>"><i class="bi bi-telephone" aria-hidden="true"></i> Call</a>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <div class="row g-4 mt-1">
            <!-- All the products of the shop -->
            <section class="col-lg-8 order-2 order-lg-1" aria-labelledby="shopProductsTitle">
                <div class="pr-suggest-head">
                    <h2 class="pr-h2 mb-0" id="shopProductsTitle">All products</h2>
                </div>
                <?php if (!$products) : ?>
                    <div class="ds-empty">
                        <p class="ds-muted mb-0">This shop has no product on SKYDROP yet.</p>
                    </div>
                <?php else : ?>
                    <?php if (count($byCategory) > 1) : ?>
                        <nav class="pr-chips" aria-label="Categories of the shop">
                            <?php foreach ($byCategory as $category => $items) : ?>
                                <a class="pr-chip" href="#<?= e($slug($category)) ?>"><?= e($category) ?> <span><?= count($items) ?></span></a>
                            <?php endforeach; ?>
                        </nav>
                    <?php endif; ?>
                    <?php foreach ($byCategory as $category => $items) : ?>
                        <h3 class="pr-h3 pr-shop-cat" id="<?= e($slug($category)) ?>"><?= e($category) ?></h3>
                        <div class="row g-3 g-lg-4">
                            <?php foreach ($items as $product) : ?>
                                <?php $cardCol = 'col-6 col-md-4'; $hideShop = true; require View::file('front/product-card'); ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <!-- About, hours, map -->
            <aside class="col-lg-4 order-1 order-lg-2">
                <div class="pr-buybox pr-shop-side">
                    <h2 class="pr-h3">About the shop</h2>
                    <?php if ($shop->getDescription() !== null) : ?>
                        <p class="pr-shop-desc"><?= e($shop->getDescription()) ?></p>
                    <?php endif; ?>
                    <dl class="pr-buybox-rows">
                        <?php if ($shop->getAddress() !== null) : ?>
                            <div><dt>Address</dt><dd><?= e($shop->getAddress()) ?></dd></div>
                        <?php endif; ?>
                        <?php if ($shop->getPhone() !== null) : ?>
                            <div><dt>Phone</dt><dd><a href="tel:<?= e($shop->getPhone()) ?>"><?= e($shop->getPhone()) ?></a></dd></div>
                        <?php endif; ?>
                        <div><dt>On SKYDROP</dt><dd>since <?= e(date('F Y', strtotime($shop->getCreatedAt()) ?: time())) ?></dd></div>
                    </dl>

                    <h2 class="pr-h3 mt-4">Opening hours</h2>
                    <ul class="shop-week">
                        <?php foreach (ShopHourModel::DAYS as $day => $dayName) : ?>
                            <li class="<?= e($day === $shop->getToday() ? 'is-today' : '') ?>">
                                <span><?= e($dayName) ?><?php if ($day === $shop->getToday()) : ?> <span class="ds-tag">Today</span><?php endif; ?></span>
                                <span><?php if (isset($hours[$day])) : ?><?= e(substr($hours[$day]->getOpensAt(), 0, 5)) ?> to <?= e(substr($hours[$day]->getClosesAt(), 0, 5)) ?><?php else : ?>Closed<?php endif; ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if ($hasPosition) : ?>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4 mb-2">
                            <h2 class="pr-h3 mb-0">On the map</h2>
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
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
