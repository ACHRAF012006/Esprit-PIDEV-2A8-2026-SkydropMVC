<?php
/**
 * S3 Islem - Front office: product search (ProductController::search). Only the page content.
 * Layout of a shop catalogue: "Shop by" filters on the left, "Sort by" at the top right, a grid of product cards.
 * Variables: $products (ProductModel[], this page), $categories (CategoryModel[], active ones), $sorts [key => label],
 * $filters (q, category, max_price, sort: the values used by the SQL), $typed (q, max_price as typed),
 * $errors (field => message), $total, $page, $pages.
 */
$invalid = static fn (string $name): string => isset($errors[$name]) ? 'is-invalid' : '';
// A link to this list with the current filters and some of them changed (empty values are left out).
$pageLink = static fn (array $change = []): string => route('search', array_filter($change + $filters + ['p' => $page], static fn ($v) => $v !== '' && $v !== null));
$filtered = $filters['q'] !== '' || $filters['category'] !== '' || $filters['max_price'] !== '';
$first = ($page - 1) * ProductController::PER_PAGE + 1;
$last = min($total, $page * ProductController::PER_PAGE);
?>
    <?php $catalogueFr = true; require VIEW_PATH . '/front/product-photos.php'; ?>
    <div class="container ds-main pr-page catalogue">
        <?php if ($leader || $picks) require VIEW_PATH . '/front/product-highlights.php'; ?>
        <?php if ($flashOffers) : ?>
            <section class="mb-5" aria-labelledby="catalogue-offers">
                <div class="ds-section-head">
                    <h2 id="catalogue-offers"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> Offres flash</h2>
                    <a href="<?= e(route('flash-offers')) ?>">Voir les offres →</a>
                </div>
                <?php $deals = $flashOffers; require VIEW_PATH . '/front/flash-grid.php'; ?>
            </section>
        <?php endif; ?>
        <div class="row g-4">
            <!-- Shop by -->
            <aside class="col-lg-3">
                <form class="pr-filters" id="productFilters" method="get" action="<?= e(route('search')) ?>" role="search" novalidate data-validate>
                    <input type="hidden" name="page" value="search">
                    <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">

                    <label class="pr-filter-title" for="searchQ">Rechercher</label>
                    <input class="form-control <?= $invalid('q') ?>" type="search" id="searchQ" name="q" value="<?= e($typed['q']) ?>"
                           placeholder="Ex. lait" data-max-length="80">
                    <?php if (isset($errors['q'])) : ?><div class="invalid-feedback"><?= e($errors['q']) ?></div><?php endif; ?>

                    <fieldset>
                        <legend class="pr-filter-title">Catégorie</legend>
                        <div class="pr-radio">
                            <input type="radio" id="catAll" name="category" value="" data-autosubmit <?= $filters['category'] === '' ? 'checked' : '' ?>>
                            <label for="catAll">Toutes</label>
                        </div>
                        <?php foreach ($categories as $c) : ?>
                            <div class="pr-radio">
                                <input type="radio" id="cat<?= (int) $c->getId() ?>" name="category" value="<?= (int) $c->getId() ?>" data-autosubmit
                                    <?= (string) $c->getId() === $filters['category'] ? 'checked' : '' ?>>
                                <label for="cat<?= (int) $c->getId() ?>"><?= e($c->getName()) ?></label>
                            </div>
                        <?php endforeach; ?>
                        <?php if (isset($errors['category'])) : ?><div class="invalid-feedback d-block"><?= e($errors['category']) ?></div><?php endif; ?>
                    </fieldset>

                    <label class="pr-filter-title" for="searchMaxPrice">Prix maximal (TND)</label>
                    <input class="form-control <?= $invalid('max_price') ?>" type="text" inputmode="decimal" id="searchMaxPrice" name="max_price"
                           value="<?= e($typed['max_price']) ?>" placeholder="5.000" data-number data-min="0.001">
                    <?php if (isset($errors['max_price'])) : ?><div class="invalid-feedback"><?= e($errors['max_price']) ?></div><?php endif; ?>

                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button class="btn btn-primary" type="submit">Appliquer</button>
                        <?php if ($filtered || $errors) : ?>
                            <a class="btn btn-outline" href="<?= e(route('search')) ?>">Effacer</a>
                        <?php endif; ?>
                    </div>
                </form>
            </aside>

            <!-- Results -->
            <div class="col-lg-9">
                <div class="pr-results-head">
                    <div>
                        <h1 class="pr-h1">Tous les produits</h1>
                        <p class="pr-muted mb-0">
                            <?php if ($total > 0) : ?>
                                <?= (int) $first ?>-<?= (int) $last ?> sur <?= (int) $total ?> produit<?= $total === 1 ? '' : 's' ?>
                                <?php if ($filters['q'] !== '') : ?> pour <strong>"<?= e($filters['q']) ?>"</strong><?php endif; ?>
                            <?php else : ?>
                                0 produit
                            <?php endif; ?>
                        </p>
                    </div>
                    <form class="pr-sort" method="get" action="<?= e(route('search')) ?>">
                        <input type="hidden" name="page" value="search">
                        <?php foreach (['q', 'category', 'max_price'] as $keep) : ?>
                            <?php if ($filters[$keep] !== '') : ?><input type="hidden" name="<?= $keep ?>" value="<?= e((string) $filters[$keep]) ?>"><?php endif; ?>
                        <?php endforeach; ?>
                        <label for="searchSort">Trier par</label>
                        <select id="searchSort" name="sort" data-autosubmit>
                            <?php foreach ($sorts as $key => $label) : ?>
                                <option value="<?= e($key) ?>" <?= $key === $filters['sort'] ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button class="btn btn-outline btn-sm" type="submit">Trier</button></noscript>
                    </form>
                </div>

                <?php if (!$products) : ?>
                    <div class="ds-empty">
                        <h2 class="h5">Aucun produit trouvé</h2>
                        <p class="ds-muted mb-0"><?= $filtered ? 'Essayez un autre mot ou un prix maximal plus élevé.' : 'Aucun produit disponible actuellement.' ?></p>
                    </div>
                <?php else : ?>
                    <div class="row g-3 g-lg-4">
                        <?php foreach ($products as $product) : ?>
                            <?php
                            $demoPhoto = $demoPhotos[$product->getName()] ?? null;
                            require View::file('front/product-card');
                            ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($pages > 1) : ?>
                    <nav class="pr-pager" aria-label="Pages de résultats">
                        <?php if ($page > 1) : ?><a class="btn btn-outline" href="<?= e($pageLink(['p' => $page - 1])) ?>"><i class="bi bi-chevron-left" aria-hidden="true"></i> Précédent</a><?php endif; ?>
                        <?php for ($i = 1; $i <= $pages; $i++) : ?>
                            <?php if ($i === $page) : ?>
                                <span class="pr-pager-current" aria-current="page"><?= $i ?></span>
                            <?php else : ?>
                                <a href="<?= e($pageLink(['p' => $i])) ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $pages) : ?><a class="btn btn-outline" href="<?= e($pageLink(['p' => $page + 1])) ?>">Suivant <i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
