<?php
/**
 * S3 Islem - Front office: product search (ProductController::search). Only the page content.
 * Variables: $products (ProductModel[], this page), $categories (CategoryModel[], active ones), $sorts [key => label],
 * $filters (q, category, max_price, sort: the values used by the SQL), $typed (q, max_price as typed),
 * $errors (field => message), $total, $page, $pages.
 */
$bannerTitle = 'Products';
$bannerLead = 'Products in stock in the approved shops of SKYDROP.';
require VIEW_PATH . '/partials/page-banner.php';
$invalid = static fn (string $name): string => isset($errors[$name]) ? 'is-invalid' : '';
// A link to this list with the current filters and some of them changed (empty values are left out).
$link = static fn (array $change = []): string => route('search', array_filter($change + $filters + ['p' => $page], static fn ($v) => $v !== '' && $v !== null));
$filtered = $filters['q'] !== '' || $filters['category'] !== '' || $filters['max_price'] !== '';
?>
    <div class="container ds-main">
        <form class="ds-card mb-4" method="get" action="<?= e(route('search')) ?>" role="search" novalidate data-validate>
            <input type="hidden" name="page" value="search">
            <div class="ds-card-body">
                <div class="row g-3 align-items-start">
                    <div class="col-md-4">
                        <label class="ds-label" for="searchQ">Product</label>
                        <input class="form-control <?= $invalid('q') ?>" type="search" id="searchQ" name="q" value="<?= e($typed['q']) ?>"
                               placeholder="For example milk" data-max-length="80">
                        <?php if (isset($errors['q'])) : ?><div class="invalid-feedback"><?= e($errors['q']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-3">
                        <label class="ds-label" for="searchCategory">Category</label>
                        <select class="form-select <?= $invalid('category') ?>" id="searchCategory" name="category">
                            <option value="">All categories</option>
                            <?php foreach ($categories as $c) : ?>
                                <option value="<?= (int) $c->getId() ?>" <?= (string) $c->getId() === $filters['category'] ? 'selected' : '' ?>><?= e($c->getName()) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['category'])) : ?><div class="invalid-feedback"><?= e($errors['category']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-2">
                        <label class="ds-label" for="searchMaxPrice">Max price (TND)</label>
                        <input class="form-control <?= $invalid('max_price') ?>" type="text" inputmode="decimal" id="searchMaxPrice" name="max_price"
                               value="<?= e($typed['max_price']) ?>" placeholder="5.000" data-number data-min="0.001">
                        <?php if (isset($errors['max_price'])) : ?><div class="invalid-feedback"><?= e($errors['max_price']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-3">
                        <label class="ds-label" for="searchSort">Sort by</label>
                        <select class="form-select" id="searchSort" name="sort">
                            <?php foreach ($sorts as $key => $label) : ?>
                                <option value="<?= e($key) ?>" <?= $key === $filters['sort'] ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button class="btn btn-primary" type="submit">Search</button>
                        <?php if ($filtered || $errors) : ?>
                            <a class="btn btn-outline" href="<?= e(route('search')) ?>">Clear the filters</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>

        <div class="ds-section-head">
            <h2 class="h5"><?= (int) $total ?> product<?= $total === 1 ? '' : 's' ?></h2>
            <?php if ($pages > 1) : ?><p>Page <?= (int) $page ?> of <?= (int) $pages ?></p><?php endif; ?>
        </div>

        <?php if (!$products) : ?>
            <div class="ds-empty">
                <h2 class="h5">No product found</h2>
                <p class="ds-muted mb-0"><?= $filtered ? 'No product in stock matches these filters. Try another word or a higher price.' : 'No product is in stock at the moment.' ?></p>
            </div>
        <?php else : ?>
            <div class="row g-3">
                <?php foreach ($products as $product) : ?>
                    <?php require View::file('front/product-card'); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($pages > 1) : ?>
            <nav class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4" aria-label="Pages of the results">
                <span class="ds-muted">Page <?= (int) $page ?> of <?= (int) $pages ?></span>
                <span class="d-flex gap-2">
                    <?php if ($page > 1) : ?><a class="btn btn-outline" href="<?= e($link(['p' => $page - 1])) ?>">Previous</a><?php endif; ?>
                    <?php if ($page < $pages) : ?><a class="btn btn-outline" href="<?= e($link(['p' => $page + 1])) ?>">Next</a><?php endif; ?>
                </span>
            </nav>
        <?php endif; ?>
    </div>
