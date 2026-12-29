<?php $pageTitle = 'Offres flash'; require VIEW_PATH . '/partials/back-title.php'; ?>
<div class="flash-admin">
    <a href="<?= e(route('owner-products')) ?>">← Mes produits</a>
    <p>Les horaires suivent l’heure du serveur. Un produit ne peut avoir qu’une offre à la fois.</p>
    <?php foreach (array_merge([null], $promotions) as $promo) : ?>
        <form method="post" action="<?= e(route('promotion-save')) ?>">
            <?= csrf_field() ?>
            <?php if ($promo) : ?>
                <strong><?= e($promo['name']) ?></strong>
                <input type="hidden" name="id" value="<?= (int) $promo['id'] ?>">
                <input type="hidden" name="product_id" value="<?= (int) $promo['product_id'] ?>">
            <?php else : ?>
                <label>Nouvelle offre
                    <select name="product_id" required>
                        <option value="">Choisir un produit</option>
                        <?php foreach ($products as $p) : ?>
                            <option value="<?= $p->getId() ?>"><?= e($p->getName()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endif; ?>
            <label>Remise (%)<input type="number" name="discount" min="1" max="99" required value="<?= e((string) ($promo['discount_percent'] ?? '')) ?>"></label>
            <?php foreach (['starts_at' => 'Début', 'ends_at' => 'Fin'] as $key => $label) : ?>
                <label><?= $label ?><input type="datetime-local" name="<?= $key ?>" required
                    value="<?= $promo ? e(str_replace(' ', 'T', substr($promo[$key], 0, 16))) : '' ?>"></label>
            <?php endforeach; ?>
            <button><?= $promo ? 'Modifier' : 'Créer' ?></button>
            <?php if ($promo) : ?>
                <button name="remove" formnovalidate data-confirm="Supprimer cette offre ?">Supprimer</button>
            <?php endif; ?>
        </form>
    <?php endforeach; ?>
</div>
