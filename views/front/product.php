<?php
/**
 * S3 Islem - Front office: one product (ProductController::product). Only the page content.
 * Layout of a shop product page: picture | name, rating, price, details, "About this item" | buy box; then the
 * customer reviews (average, 5-to-1 star bars, the review form, the list).
 *
 * Variables: $product (ProductModel, with category, shop, avgRating, reviewCount), $inStock (bool),
 * $canOrder (signed-in customer and the cart part is merged), $cartReady (the cart part is merged), $isGuest,
 * $shopLink (Mili's shop page exists), $reviewsReady (the product_reviews table exists), $reviews (ReviewModel[]),
 * $starCounts [5 => n ... 1 => n], $myReview (?ReviewModel, the signed-in user's own), $canReview (signed-in customer),
 * $isAdmin, $editing (show the form for the own review), $reviewErrors, $reviewOld (refused form),
 * $images (ProductImageModel[], main photo first), $canMessage (show "Ask the shop a question"), $fromShop and $similar
 * (ProductModel[], the two rows of suggestions at the bottom).
 */
$productUrl = route('product', ['id' => $product->getId()]);
$stock = $product->getStock();
$visibleCount = array_sum($starCounts);
// "About this item": one bullet per line of the owner's description.
$about = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $product->getDescription()) ?: [])));
$showForm = $canReview && ($myReview === null || $editing);
$formRating = (string) ($reviewOld['rating'] ?? ($myReview ? $myReview->getRating() : ''));
$formComment = (string) ($reviewOld['comment'] ?? ($myReview ? $myReview->getComment() : ''));
$shopUrl = $shopLink ? route('shop', ['id' => $product->getShopId()]) : null;
$messageUrl = $canMessage ? route('message-new', ['shop' => $product->getShopId(), 'product' => $product->getId()]) : null;
?>
    <div class="container ds-main pr-page">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb pr-breadcrumb">
                <li class="breadcrumb-item"><a href="<?= e(route('home')) ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(route('search')) ?>">Products</a></li>
                <li class="breadcrumb-item"><a href="<?= e(route('search', ['category' => $product->getCategoryId()])) ?>"><?= e($product->getCategoryName()) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($product->getName()) ?></li>
            </ol>
        </nav>

        <div class="row g-4">
            <!-- Picture -->
            <div class="col-md-5 col-lg-4">
                <?php if ($images) : ?>
                    <div class="pr-gallery-wrap" data-gallery>
                        <?php if (count($images) > 1) : ?>
                            <ul class="pr-thumbs" aria-label="Photos of the product">
                                <?php foreach ($images as $i => $image) : ?>
                                    <li>
                                        <button type="button" class="pr-thumb <?= $i === 0 ? 'is-active' : '' ?>" data-gallery-src="<?= e($image->getUrl()) ?>"
                                                aria-label="Show photo <?= $i + 1 ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>">
                                            <img src="<?= e($image->getUrl()) ?>" alt="">
                                        </button>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <div class="pr-gallery has-photo">
                            <img src="<?= e($images[0]->getUrl()) ?>" alt="<?= e($product->getName()) ?>" data-gallery-main>
                        </div>
                    </div>
                <?php else : ?>
                    <div class="pr-gallery">
                        <i class="bi <?= e(ProductController::icon($product->getCategoryName())) ?>" aria-hidden="true"></i>
                        <span class="pr-card-cat"><?= e($product->getCategoryName()) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Name, rating, price, details -->
            <div class="col-md-7 col-lg-5">
                <h1 class="pr-title"><?= e($product->getName()) ?></h1>
                <p class="pr-byline">
                    <?php if ($shopUrl) : ?>
                        <a href="<?= e($shopUrl) ?>">Visit the <?= e($product->getShopName()) ?> shop</a>
                    <?php else : ?>
                        Sold by <?= e($product->getShopName()) ?>
                    <?php endif; ?>
                </p>
                <a class="pr-rating pr-rating-lg" href="#reviews">
                    <?php if ($product->getReviewCount() > 0) : ?>
                        <span class="pr-rating-num"><?= e(number_format($product->getAvgRating(), 1)) ?></span>
                        <?php $rating = $product->getAvgRating(); require VIEW_PATH . '/partials/stars.php'; ?>
                        <span class="pr-rating-count"><?= (int) $product->getReviewCount() ?> rating<?= $product->getReviewCount() === 1 ? '' : 's' ?></span>
                    <?php else : ?>
                        <?php $rating = 0; require VIEW_PATH . '/partials/stars.php'; ?>
                        <span class="pr-rating-count">No reviews yet: be the first</span>
                    <?php endif; ?>
                </a>
                <hr class="pr-rule">
                <?php $amount = $product->getPrice(); $priceClass = 'pr-price-lg'; require VIEW_PATH . '/partials/price.php'; ?>
                <p class="pr-muted mt-1 mb-3">Price set by the shop. Delivery cost is shown at checkout.</p>

                <table class="pr-specs">
                    <tr><th scope="row">Category</th><td><?= e($product->getCategoryName()) ?></td></tr>
                    <tr><th scope="row">Shop</th><td><?php if ($shopUrl) : ?><a href="<?= e($shopUrl) ?>"><?= e($product->getShopName()) ?></a><?php else : ?><?= e($product->getShopName()) ?><?php endif; ?></td></tr>
                    <tr><th scope="row">Weight</th><td><?= e(number_format($product->getWeightGrams(), 0, '.', ' ')) ?> g</td></tr>
                    <tr><th scope="row">Availability</th><td><?= $inStock ? (int) $stock . ' in stock' : 'Out of stock' ?></td></tr>
                </table>

                <?php if ($about) : ?>
                    <hr class="pr-rule">
                    <h2 class="pr-h2">About this item</h2>
                    <ul class="pr-about">
                        <?php foreach ($about as $line) : ?>
                            <li><?= e($line) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Buy box -->
            <div class="col-lg-3">
                <aside class="pr-buybox" aria-label="Buy this product">
                    <?php $amount = $product->getPrice(); $priceClass = 'pr-price-md'; require VIEW_PATH . '/partials/price.php'; ?>
                    <?php if (!$inStock) : ?>
                        <p class="pr-out pr-buybox-stock">Out of stock</p>
                        <p class="pr-muted mb-0">Come back later: the shop adds stock regularly.</p>
                    <?php else : ?>
                        <p class="<?= $stock <= ProductController::LOW_STOCK ? 'pr-low' : 'pr-in' ?> pr-buybox-stock">
                            <?= $stock <= ProductController::LOW_STOCK ? 'Only ' . (int) $stock . ' left in stock, order soon' : 'In stock' ?>
                        </p>
                        <?php if ($canOrder) : ?>
                            <form method="post" action="<?= e(route('cart-add')) ?>" novalidate data-validate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $product->getId() ?>">
                                <label class="ds-label" for="quantity">Quantity</label>
                                <input class="form-control product-qty mb-3" type="text" inputmode="numeric" id="quantity" name="quantity" value="1"
                                       data-required data-integer data-min="1" data-max="<?= (int) $stock ?>">
                                <button class="btn pr-btn-cart w-100" type="submit"><i class="bi bi-cart-plus" aria-hidden="true"></i> Add to cart</button>
                            </form>
                        <?php elseif ($cartReady && $isGuest) : ?>
                            <a class="btn pr-btn-cart w-100" href="<?= e(route('login')) ?>">Log in to order</a>
                        <?php elseif (!$cartReady) : ?>
                            <p class="pr-muted mb-0">Online ordering is not open yet.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($messageUrl) : ?>
                        <a class="btn btn-outline w-100 mt-3" href="<?= e($messageUrl) ?>"><i class="bi bi-chat-dots" aria-hidden="true"></i> Ask the shop a question</a>
                    <?php endif; ?>
                    <dl class="pr-buybox-rows">
                        <div><dt>Sold by</dt><dd><?php if ($shopUrl) : ?><a href="<?= e($shopUrl) ?>"><?= e($product->getShopName()) ?></a><?php else : ?><?= e($product->getShopName()) ?><?php endif; ?></dd></div>
                        <div><dt>Ships from</dt><dd>SKYDROP</dd></div>
                        <div><dt>Payment</dt><dd><i class="bi bi-shield-lock" aria-hidden="true"></i> Secure transaction</dd></div>
                    </dl>
                </aside>
            </div>
        </div>

        <!-- Customer reviews -->
        <?php if ($reviewsReady) : ?>
        <hr class="pr-rule pr-rule-wide">
        <section class="row g-4" id="reviews" aria-labelledby="reviewsTitle">
            <div class="col-lg-4">
                <h2 class="pr-h2" id="reviewsTitle">Customer reviews</h2>
                <div class="pr-rating pr-rating-lg">
                    <?php $rating = $product->getAvgRating(); require VIEW_PATH . '/partials/stars.php'; ?>
                    <span class="pr-rating-big"><?= e(number_format($product->getAvgRating(), 1)) ?> out of 5</span>
                </div>
                <p class="pr-muted"><?= (int) $visibleCount ?> customer rating<?= $visibleCount === 1 ? '' : 's' ?></p>

                <ul class="pr-histogram">
                    <?php foreach ($starCounts as $stars => $n) : ?>
                        <?php $pct = $visibleCount > 0 ? (int) round($n * 100 / $visibleCount) : 0; ?>
                        <li>
                            <span class="pr-histogram-label"><?= (int) $stars ?> star</span>
                            <span class="pr-histogram-bar" role="img" aria-label="<?= $pct ?>% of the ratings have <?= (int) $stars ?> star<?= $stars === 1 ? '' : 's' ?>"><span style="width: <?= $pct ?>%"></span></span>
                            <span class="pr-histogram-pct"><?= $pct ?>%</span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <hr class="pr-rule">
                <h3 class="pr-h3">Review this product</h3>
                <?php if ($canReview && $myReview !== null && !$editing) : ?>
                    <p class="pr-muted">You reviewed this product. You can change your review or delete it.</p>
                    <div class="d-flex gap-2">
                        <a class="btn btn-outline flex-fill" href="<?= e(route('product', ['id' => $product->getId(), 'edit' => 1])) ?>#review-form"><i class="bi bi-pencil" aria-hidden="true"></i> Edit my review</a>
                        <form method="post" action="<?= e(route('product-review-delete', ['id' => $myReview->getId()])) ?>" data-confirm="Delete your review of this product?">
                            <?= csrf_field() ?>
                            <button class="btn btn-outline pr-btn-danger" type="submit"><i class="bi bi-trash" aria-hidden="true"></i> Delete</button>
                        </form>
                    </div>
                <?php elseif ($showForm) : ?>
                    <form class="pr-review-form" id="review-form" method="post" action="<?= e(route('product-review', ['id' => $product->getId()])) ?>" novalidate data-validate>
                        <?= csrf_field() ?>
                        <fieldset class="mb-3">
                            <legend class="ds-label">Your rating</legend>
                            <div class="pr-star-input <?= isset($reviewErrors['rating']) ? 'is-invalid' : '' ?>">
                                <?php for ($s = 5; $s >= 1; $s--) : ?>
                                    <input class="visually-hidden" type="radio" id="rating<?= $s ?>" name="rating" value="<?= $s ?>" <?= $formRating === (string) $s ? 'checked' : '' ?>>
                                    <label for="rating<?= $s ?>" title="<?= $s ?> star<?= $s === 1 ? '' : 's' ?>"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden"><?= $s ?> star<?= $s === 1 ? '' : 's' ?></span></label>
                                <?php endfor; ?>
                            </div>
                            <?php if (isset($reviewErrors['rating'])) : ?><div class="invalid-feedback d-block"><?= e($reviewErrors['rating']) ?></div><?php endif; ?>
                        </fieldset>
                        <label class="ds-label" for="reviewComment">Your review</label>
                        <textarea class="form-control <?= isset($reviewErrors['comment']) ? 'is-invalid' : '' ?>" id="reviewComment" name="comment" rows="4"
                                  placeholder="What did you like or dislike? How was the freshness, the size, the packaging?"
                                  data-required data-min-length="<?= ProductReviewController::COMMENT_MIN ?>" data-max-length="<?= ProductReviewController::COMMENT_MAX ?>"><?= e($formComment) ?></textarea>
                        <?php if (isset($reviewErrors['comment'])) : ?><div class="invalid-feedback"><?= e($reviewErrors['comment']) ?></div><?php endif; ?>
                        <div class="d-flex gap-2 mt-3">
                            <button class="btn btn-primary flex-fill" type="submit"><?= $myReview ? 'Save my changes' : 'Publish my review' ?></button>
                            <?php if ($myReview) : ?><a class="btn btn-outline" href="<?= e($productUrl) ?>#reviews">Cancel</a><?php endif; ?>
                        </div>
                    </form>
                <?php elseif ($isGuest) : ?>
                    <p class="pr-muted">Share what you think with other customers.</p>
                    <a class="btn btn-outline w-100" href="<?= e(route('login')) ?>">Log in to write a review</a>
                <?php else : ?>
                    <p class="pr-muted mb-0">Only customer accounts can write a review.</p>
                <?php endif; ?>
            </div>

            <div class="col-lg-8">
                <h2 class="pr-h3"><?= $reviews ? 'Most recent reviews' : 'No review yet' ?></h2>
                <?php if (!$reviews) : ?>
                    <p class="pr-muted">Nobody has reviewed this product yet.</p>
                <?php endif; ?>
                <?php foreach ($reviews as $review) : ?>
                    <?php $mine = $myReview !== null && $review->getId() === $myReview->getId(); ?>
                    <article class="pr-review <?= $mine ? 'pr-review-mine' : '' ?>">
                        <header class="pr-review-head">
                            <span class="pr-avatar" aria-hidden="true"><?= e(strtoupper(mb_substr($review->getUsername(), 0, 1))) ?></span>
                            <strong><?= e($review->getUsername()) ?></strong>
                            <?php if ($mine) : ?><span class="ds-tag ds-tag-ok">Your review</span><?php endif; ?>
                            <?php if ($review->isHidden()) : ?><span class="ds-tag ds-tag-warn">Hidden by an administrator</span><?php endif; ?>
                        </header>
                        <div class="pr-rating">
                            <?php $rating = $review->getRating(); require VIEW_PATH . '/partials/stars.php'; ?>
                        </div>
                        <p class="pr-muted pr-review-date">Reviewed on <?= e(date('F j, Y', strtotime($review->getCreatedAt()) ?: time())) ?></p>
                        <p class="pr-review-text"><?= e($review->getComment()) ?></p>
                        <?php if ($mine || $isAdmin) : ?>
                            <div class="pr-review-actions">
                                <?php if ($mine && $canReview) : ?>
                                    <a href="<?= e(route('product', ['id' => $product->getId(), 'edit' => 1])) ?>#review-form"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                <?php endif; ?>
                                <form method="post" action="<?= e(route('product-review-delete', ['id' => $review->getId()])) ?>"
                                      data-confirm="<?= e($mine ? 'Delete your review of this product?' : 'Delete the review of ' . $review->getUsername() . '?') ?>">
                                    <?= csrf_field() ?>
                                    <button class="pr-link-danger" type="submit"><i class="bi bi-trash" aria-hidden="true"></i> Delete</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Suggestions: a scrolling row of cards each -->
        <?php
        $rows = [
            ['id' => 'fromShop', 'title' => 'More from ' . $product->getShopName(), 'items' => $fromShop, 'link' => $shopUrl, 'linkText' => 'See all the products of the shop'],
            ['id' => 'similar', 'title' => 'Products related to this item', 'items' => $similar,
             'link' => route('search', ['category' => $product->getCategoryId()]), 'linkText' => 'See more in ' . $product->getCategoryName()],
        ];
        $mainProduct = $product;
        ?>
        <?php foreach ($rows as $row) : ?>
            <?php if (!$row['items']) { continue; } ?>
            <hr class="pr-rule pr-rule-wide">
            <section class="pr-suggest" aria-labelledby="<?= e($row['id']) ?>Title">
                <div class="pr-suggest-head">
                    <h2 class="pr-h2 mb-0" id="<?= e($row['id']) ?>Title"><?= e($row['title']) ?></h2>
                    <?php if ($row['link']) : ?><a href="<?= e($row['link']) ?>"><?= e($row['linkText']) ?></a><?php endif; ?>
                </div>
                <div class="pr-row" data-scroll-row>
                    <button type="button" class="pr-row-btn pr-row-prev" data-scroll-by="-1" aria-label="Previous products" hidden><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                    <div class="pr-row-track" tabindex="0" role="region" aria-label="<?= e($row['title']) ?>">
                        <?php foreach ($row['items'] as $product) : ?>
                            <?php $cardCol = 'pr-row-item'; $hideShop = $row['id'] === 'fromShop'; require View::file('front/product-card'); ?>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="pr-row-btn pr-row-next" data-scroll-by="1" aria-label="Next products" hidden><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                </div>
            </section>
        <?php endforeach; ?>
        <?php $product = $mainProduct; // product-card.php reads $product: give the page its own product back ?>
    </div>
