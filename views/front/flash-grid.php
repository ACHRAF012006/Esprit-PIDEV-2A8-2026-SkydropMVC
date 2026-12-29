<div class="flash-grid">
    <?php foreach ($deals as $rank => $deal) : ?>
        <?php $link = route('product', ['id' => $deal['id']]); ?>
        <article class="flash-card">
            <a class="flash-media" href="<?= e($link) ?>">
                <?php require VIEW_PATH . '/front/flash-image.php'; ?>
                <?php if (isset($deal['units'])) : ?>
                    <span class="flash-tag rank-<?= $rank ?>">N° <?= $rank + 1 ?></span>
                <?php else : ?>
                    <span class="flash-tag">−<?= (int) $deal['discount_percent'] ?> %</span>
                <?php endif; ?>
            </a>
            <div class="flash-body">
                <?php if (isset($deal['units'])) : ?>
                    <span class="flash-units"><?= (int) $deal['units'] ?> <?= $deal['units'] == 1 ? 'vente' : 'ventes' ?> en 30 jours</span>
                <?php else : ?>
                    <span class="flash-time">
                        <?= $deal['seconds_left'] < 86400 ? 'Dernière chance' : 'Fin dans' ?>
                        <strong data-countdown="<?= (int) $deal['seconds_left'] ?>"></strong>
                    </span>
                <?php endif; ?>
                <h3><a href="<?= e($link) ?>"><?= e($deal['name']) ?></a></h3>
                <p>
                    <?php if ($deal['sale_price'] < $deal['price']) : ?>
                        <del><?= e(money($deal['price'])) ?></del>
                    <?php endif; ?>
                    <b><?= e(money($deal['sale_price'])) ?></b>
                </p>
                <?php if (!$deal['stock']) : ?>
                    <span>Rupture de stock</span>
                <?php elseif (Auth::hasRole('customer')) : ?>
                    <form method="post" action="<?= e(route('cart-add')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= (int) $deal['id'] ?>">
                        <input type="hidden" name="quantity" value="1">
                        <button class="btn btn-primary w-100">Ajouter au panier</button>
                    </form>
                <?php else : ?>
                    <a class="btn btn-outline" href="<?= e($link) ?>">Voir le produit</a>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
