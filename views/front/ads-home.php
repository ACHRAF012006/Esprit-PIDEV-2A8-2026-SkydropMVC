<?php
/**
 * S5 Karim - Ads of the placement "Home banner" inside the home page (slot "home-top", under the search box).
 * A slot view has no controller of its own: it asks AdController::homeBanner() for the active ads of the governorate
 * where the visitor lives (no SQL here); "All Tunisia" ads are shown everywhere. The visitor chooses the governorate
 * with the small form (POST index.php?page=ad-area, saved with the account when signed in).
 * The link of an ad goes through index.php?page=ad-click, which counts the click before opening the advertiser's page.
 */
$banner = (new AdController())->homeBanner();
?>
<div class="mt-3 text-start" aria-label="Sponsored">
    <form method="post" action="<?= e(route('ad-area')) ?>" class="d-flex flex-wrap align-items-center gap-2 small" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="home">
        <label class="ds-muted" for="adArea"><?= $banner['area'] === '' ? 'Where do you live? See the offers near you:' : 'You live in' ?></label>
        <select class="form-select form-select-sm w-auto" id="adArea" name="area" data-required>
            <option value="">Choose your governorate</option>
            <?php foreach ($banner['governorates'] as $name) : ?>
                <option value="<?= e($name) ?>" <?= $name === $banner['area'] ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-outline-primary" type="submit"><?= $banner['area'] === '' ? 'Show' : 'Change' ?></button>
    </form>
    <?php if ($banner['ads']) : ?>
        <div class="row g-3 mt-1">
            <?php foreach ($banner['ads'] as $ad) : ?>
                <div class="col-md-6 col-lg-4">
                    <div class="ds-card h-100">
                        <?php if ($ad->getImage() !== null) : ?>
                            <div class="ratio ratio-4x3">
                                <img class="rounded-top" style="object-fit: cover" src="<?= e(url(AdController::IMAGE_DIR . '/' . $ad->getImage())) ?>" alt="<?= e($ad->getTitle()) ?>">
                            </div>
                        <?php endif; ?>
                        <div class="ds-card-body">
                            <span class="ds-tag mb-2">Sponsored<?= $ad->getArea() !== 'All Tunisia' ? ', ' . e($ad->getArea()) : '' ?></span>
                            <h2 class="ds-card-title"><?= e($ad->getTitle()) ?></h2>
                            <div class="ds-muted small"><?= e($ad->getDescription()) ?></div>
                            <?php if ($ad->getLink() !== null) : ?>
                                <a class="d-inline-block mt-2 small" href="<?= e(route('ad-click', ['id' => $ad->getId()])) ?>" rel="sponsored noopener nofollow">Visit the offer</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <p class="ds-muted small mt-2 mb-0">No offer for this area right now.</p>
    <?php endif; ?>
</div>
