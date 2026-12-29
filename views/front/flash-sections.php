<section class="ds-section" aria-labelledby="top-sales">
        <div class="ds-section-head">
            <h2 class="h4" id="top-sales">Top ventes</h2>
            <span>30 derniers jours</span>
        </div>
        <?php if ($flashSales['leaders']) : ?>
            <?php $deals = $flashSales['leaders']; require VIEW_PATH . '/front/flash-grid.php'; ?>
        <?php else : ?>
            <p class="ds-muted">Aucune vente au cours des 30 derniers jours.</p>
        <?php endif; ?>
    </section>
<?php if ($flashSales['lastChance']) : ?>
    <section class="ds-section" aria-labelledby="last-chance">
        <div class="ds-section-head">
            <h2 class="h4" id="last-chance">Dernière chance</h2>
            <a href="<?= e(route('flash-offers')) ?>">Voir les offres →</a>
        </div>
        <?php $deals = $flashSales['lastChance']; require VIEW_PATH . '/front/flash-grid.php'; ?>
    </section>
<?php endif; ?>
