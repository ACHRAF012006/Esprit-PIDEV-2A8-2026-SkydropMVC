<?php $deal = $flashSales['featured']; ?>
<section class="flash-hero container" aria-labelledby="flash-title">
    <div class="flash-ribbon">
        <div class="flash-copy">
            <div class="flash-label"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> OFFRES FLASH</div>
            <h2 id="flash-title">Jusqu’à <span>−<?= (int) $deal['discount_percent'] ?> %</span></h2>
            <p>Prochaine fin d’offre <strong data-countdown="<?= (int) $flashSales['nextExpiry'] ?>"></strong></p>
            <a class="flash-action" href="<?= e(route('flash-offers')) ?>">Voir les offres <span aria-hidden="true">→</span></a>
        </div>
        <a class="flash-feature" href="<?= e(route('product', ['id' => $deal['id']])) ?>">
            <?php require VIEW_PATH . '/front/flash-image.php'; ?>
            <div>
                <strong><?= e($deal['name']) ?></strong>
                <del><?= e(money($deal['price'])) ?></del>
                <b><?= e(money($deal['sale_price'])) ?></b>
            </div>
        </a>
    </div>
</section>
