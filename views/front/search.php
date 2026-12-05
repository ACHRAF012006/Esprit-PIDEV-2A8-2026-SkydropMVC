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
$link = static fn (array $change = []): string => route('search', array_filter($change + $filters + ['p' => $page], static fn ($v) => $v !== '' && $v !== null));
$filtered = $filters['q'] !== '' || $filters['category'] !== '' || $filters['max_price'] !== '';
$first = ($page - 1) * ProductController::PER_PAGE + 1;
$last = min($total, $page * ProductController::PER_PAGE);
?>
    <div class="container ds-main pr-page">
        <div class="row g-4">
            <!-- Shop by -->
            <aside class="col-lg-3">
                <form class="pr-filters" id="productFilters" method="get" action="<?= e(route('search')) ?>" role="search" novalidate data-validate>
                    <input type="hidden" name="page" value="search">
                    <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">

                    <label class="pr-filter-title" for="searchQ">Search</label>
                    <input class="form-control <?= $invalid('q') ?>" type="search" id="searchQ" name="q" value="<?= e($typed['q']) ?>"
                           placeholder="For example milk" data-max-length="80">
                    <?php if (isset($errors['q'])) : ?><div class="invalid-feedback"><?= e($errors['q']) ?></div><?php endif; ?>

                    <fieldset>
                        <legend class="pr-filter-title">Category</legend>
                        <div class="pr-radio">
                            <input type="radio" id="catAll" name="category" value="" data-autosubmit <?= $filters['category'] === '' ? 'checked' : '' ?>>
                            <label for="catAll">All</label>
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

                    <label class="pr-filter-title" for="searchMaxPrice">Max price (TND)</label>
                    <input class="form-control <?= $invalid('max_price') ?>" type="text" inputmode="decimal" id="searchMaxPrice" name="max_price"
                           value="<?= e($typed['max_price']) ?>" placeholder="5.000" data-number data-min="0.001">
                    <?php if (isset($errors['max_price'])) : ?><div class="invalid-feedback"><?= e($errors['max_price']) ?></div><?php endif; ?>

                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button class="btn btn-primary" type="submit">Apply</button>
                        <?php if ($filtered || $errors) : ?>
                            <a class="btn btn-outline" href="<?= e(route('search')) ?>">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </aside>

            <!-- Results -->
            <div class="col-lg-9">
                <div class="pr-results-head">
                    <div>
                        <h1 class="pr-h1">Shop all</h1>
                        <p class="pr-muted mb-0">
                            <?php if ($total > 0) : ?>
                                <?= (int) $first ?>-<?= (int) $last ?> of <?= (int) $total ?> product<?= $total === 1 ? '' : 's' ?>
                                <?php if ($filters['q'] !== '') : ?> for <strong>"<?= e($filters['q']) ?>"</strong><?php endif; ?>
                            <?php else : ?>
                                0 products
                            <?php endif; ?>
                        </p>
                    </div>
                    <form class="pr-sort" method="get" action="<?= e(route('search')) ?>">
                        <input type="hidden" name="page" value="search">
                        <?php foreach (['q', 'category', 'max_price'] as $keep) : ?>
                            <?php if ($filters[$keep] !== '') : ?><input type="hidden" name="<?= $keep ?>" value="<?= e((string) $filters[$keep]) ?>"><?php endif; ?>
                        <?php endforeach; ?>
                        <label for="searchSort">Sort by:</label>
                        <select id="searchSort" name="sort" data-autosubmit>
                            <?php foreach ($sorts as $key => $label) : ?>
                                <option value="<?= e($key) ?>" <?= $key === $filters['sort'] ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button class="btn btn-outline btn-sm" type="submit">Sort</button></noscript>
                    </form>
                </div>

                <?php if (!$products) : ?>
                    <div class="ds-empty">
                        <h2 class="h5">No product found</h2>
                        <p class="ds-muted mb-0"><?= $filtered ? 'No product in stock matches these filters. Try another word or a higher price.' : 'No product is in stock at the moment.' ?></p>
                    </div>
                <?php else : ?>
                    <div class="row g-3 g-lg-4">
                        <?php foreach ($products as $product) : ?>
                            <?php require View::file('front/product-card'); ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($pages > 1) : ?>
                    <nav class="pr-pager" aria-label="Pages of the results">
                        <?php if ($page > 1) : ?><a class="btn btn-outline" href="<?= e($link(['p' => $page - 1])) ?>"><i class="bi bi-chevron-left" aria-hidden="true"></i> Previous</a><?php endif; ?>
                        <?php for ($i = 1; $i <= $pages; $i++) : ?>
                            <?php if ($i === $page) : ?>
                                <span class="pr-pager-current" aria-current="page"><?= $i ?></span>
                            <?php else : ?>
                                <a href="<?= e($link(['p' => $i])) ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $pages) : ?><a class="btn btn-outline" href="<?= e($link(['p' => $page + 1])) ?>">Next <i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
