<section class="catalogue-selection" aria-label="Sélection du catalogue">
    <?php if ($leader) : ?>
        <?php $deal = $leader; ?>
        <a class="catalogue-star" href="<?= e(route('product', ['id' => $leader['id']])) ?>">
            <div>
                <span class="catalogue-badge"><i class="bi bi-trophy-fill" aria-hidden="true"></i> N° 1 DES VENTES</span>
                <strong><?= e($leader['name']) ?></strong>
                <small><?= (int) $leader['units'] ?> <?= $leader['units'] == 1 ? 'vente' : 'ventes' ?> en 30 jours</small>
                <b><?= e(money($leader['sale_price'])) ?></b>
                <span class="catalogue-link">Voir le produit →</span>
            </div>
            <?php require VIEW_PATH . '/front/flash-image.php'; ?>
        </a>
    <?php endif; ?>
    <?php if ($picks) : ?>
        <div class="catalogue-picks">
            <h2>Nos recommandations</h2>
            <?php foreach ($picks as $pick) : ?>
                <?php $photo = $pick->getMainImageUrl();
                if (!$photo && isset($demoPhotos[$pick->getName()])) {
                    $photo = asset('img/home/' . $demoPhotos[$pick->getName()] . '.webp');
                } ?>
                <a href="<?= e(route('product', ['id' => $pick->getId()])) ?>">
                    <?php if ($photo) : ?>
                        <img src="<?= e($photo) ?>" alt="">
                    <?php else : ?>
                        <i class="bi <?= e(ProductController::icon($pick->getCategoryName())) ?>" aria-hidden="true"></i>
                    <?php endif; ?>
                    <span><?= e($pick->getName()) ?><b><?= e(money($pick->getPrice())) ?></b></span>
                    <span aria-hidden="true">→</span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
