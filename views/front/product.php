<?php
/**
 * S3 Islem - Front office: one product (ProductController::product). Only the page content.
 * Variables: $product (ProductModel, with category and shop), $inStock (bool), $canOrder (signed-in customer and the
 * cart part is merged), $cartReady (the cart part is merged), $isGuest (nobody signed in), $shopLink (Mili's shop page exists).
 */
$bannerTitle = $product->getName();
$bannerParents = [['Products', 'search']];
require VIEW_PATH . '/partials/page-banner.php';
?>
    <div class="container ds-main">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="ds-card">
                    <div class="ds-card-body">
                        <p class="mb-2">
                            <a class="ds-tag" href="<?= e(route('search', ['category' => $product->getCategoryId()])) ?>"><?= e($product->getCategoryName()) ?></a>
                            <?php if ($inStock) : ?>
                                <span class="ds-tag ds-tag-ok">In stock</span>
                            <?php else : ?>
                                <span class="ds-tag ds-tag-danger">Out of stock</span>
                            <?php endif; ?>
                        </p>
                        <h2 class="h4 mb-2"><?= e($product->getName()) ?></h2>
                        <p class="ds-price product-price mb-3"><?= e(ProductController::price($product->getPrice())) ?></p>
                        <?php if ($product->getDescription() !== null && $product->getDescription() !== '') : ?>
                            <p class="mb-0 product-description"><?= e($product->getDescription()) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ds-card">
                    <div class="ds-card-body">
                        <dl class="ds-rows mb-3">
                            <div>
                                <dt>Shop</dt>
                                <dd>
                                    <?php if ($shopLink) : ?>
                                        <a href="<?= e(route('shop', ['id' => $product->getShopId()])) ?>"><?= e($product->getShopName()) ?></a>
                                    <?php else : ?>
                                        <?= e($product->getShopName()) ?>
                                    <?php endif; ?>
                                </dd>
                            </div>
                            <div><dt>Category</dt><dd><?= e($product->getCategoryName()) ?></dd></div>
                            <div><dt>Weight</dt><dd><?= e(number_format($product->getWeightGrams(), 0, '.', ' ')) ?> g</dd></div>
                            <div><dt>Availability</dt><dd><?= $inStock ? 'In stock' : 'Out of stock' ?></dd></div>
                        </dl>
                        <?php if (!$inStock) : ?>
                            <p class="ds-note mb-0">This product is out of stock. Come back later: the shop adds stock regularly.</p>
                        <?php elseif ($canOrder) : ?>
                            <form method="post" action="<?= e(route('cart-add')) ?>" novalidate data-validate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $product->getId() ?>">
                                <label class="ds-label" for="quantity">Quantity</label>
                                <div class="d-flex gap-2 align-items-start">
                                    <div>
                                        <input class="form-control product-qty" type="text" inputmode="numeric" id="quantity" name="quantity" value="1"
                                               data-required data-integer data-min="1" data-max="<?= (int) $product->getStock() ?>">
                                    </div>
                                    <button class="btn btn-primary" type="submit">Add to my cart</button>
                                </div>
                            </form>
                        <?php elseif ($cartReady && $isGuest) : ?>
                            <a class="btn btn-primary w-100" href="<?= e(route('login')) ?>">Log in to order</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
