<template>
    <section>
        <?php if ($cover) : ?><img src="<?= e($cover) ?>" alt=""><?php endif; ?>
        <h3><?= e($shop->getName()) ?></h3>
        <dl>
            <dt>Distance</dt><dd><?= e($detail['distance']) ?></dd>
            <dt>Today · <?= e($shop->isClosingSoon() ? 'Closing soon' : ($shop->isOpenNow() ? 'Open now' : 'Closed now')) ?></dt>
            <dd><?= e($shop->getTodayOpensAt() ? substr($shop->getTodayOpensAt(), 0, 5) . ' – ' . substr($shop->getTodayClosesAt(), 0, 5) : 'Closed today') ?></dd>
            <dt>Customer rating</dt><dd><?= e($detail['rating']) ?></dd>
            <dt>In stock (<?= e((string) count($detail['products'])) ?>)</dt>
            <dd>
                <?php if (!$detail['products']) : ?>No products in stock<?php endif; ?>
                <?php foreach ($detail['products'] as $product) : ?>
                    <div class="compare-product"><span><?= e($product['name']) ?></span><b><?= e(money((float) $product['price'])) ?></b></div>
                <?php endforeach; ?>
            </dd>
        </dl>
        <a class="btn btn-outline btn-sm" href="<?= e($shopUrl) ?>">See the shop</a>
    </section>
</template>
