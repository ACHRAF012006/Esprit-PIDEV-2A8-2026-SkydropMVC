<?php require VIEW_PATH . '/front/product-photos.php'; ?>
<div class="container ds-main">
    <div class="flash-heading">
        <a href="<?= e(route('home')) ?>">← Accueil</a>
        <h1>Offres flash</h1>
        <p>Les offres qui se terminent le plus tôt apparaissent en premier.</p>
    </div>
    <?php if ($offers) : ?>
        <?php $deals = $offers; require VIEW_PATH . '/front/flash-grid.php'; ?>
    <?php else : ?>
        <div class="ds-empty">
            <h2 class="h5">Aucune offre en cours</h2>
            <a class="btn btn-primary" href="<?= e(route('search')) ?>">Voir les produits</a>
        </div>
    <?php endif; ?>
</div>
