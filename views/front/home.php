<?php require VIEW_PATH . '/front/product-photos.php'; ?>
<?php if ($flashSales['featured']) require VIEW_PATH . '/front/flash-banner.php'; ?>
<section class="market-hero" aria-labelledby="market-title">
    <div class="container">
        <h1 id="market-title">Shop local.<br><span>Get it delivered.</span></h1>
        <p>Find products in stock at nearby shops. Choose pickup or delivery.</p>
        <?php if (has_route('search')) : ?>
            <form class="market-search" method="get" action="<?= e(route('search')) ?>" role="search">
                <input type="hidden" name="page" value="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <label class="visually-hidden" for="homeSearch">Search for products</label>
                <input type="search" id="homeSearch" name="q" placeholder="Search for products" data-search-shortcut>
                <button type="submit">Search</button>
            </form>
        <?php endif; ?>
    </div>
</section>
<div class="container home-content">
    <?php if ($categories) : ?>
        <nav class="market-categories" aria-label="Shop by category">
            <?php foreach ($categories as $category) : ?>
                <a href="<?= e(route('search', ['category' => $category->getId()])) ?>">
                    <i class="bi <?= e(ProductController::icon($category->getName())) ?>" aria-hidden="true"></i>
                    <?= e($category->getName()) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <?php require VIEW_PATH . '/front/flash-sections.php'; ?>
    <?= slot('home') ?>
    <?= slot('home-top') ?>
</div>
