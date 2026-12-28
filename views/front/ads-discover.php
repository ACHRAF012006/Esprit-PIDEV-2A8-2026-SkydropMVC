<?php
/**
 * S5 Karim - "Discover Tunisia": the mosaic of the placement "Home discovery", under the shop blocks of the home page
 * (slot "home"). A slot view has no controller of its own: it asks AdController::discovery() (no SQL here).
 * The ads of the visitor's governorate come first ("Near you"), then other ads of the country in a random order that
 * changes on every visit. Each position has its own shape, so the same ad is not always shown the same way:
 *   1: wide card   2: tall card   3 to 5: small cards side by side   6: thin strip.
 * At most 6 ads, in a quiet section with a small title: the ads never take more room than the shop.
 */
$discover = (new AdController())->discovery();
$ads = array_merge($discover['near'], $discover['others']);
$nearIds = array_map(static fn (AdModel $ad): int => $ad->getId(), $discover['near']);
/** The image of an ad in a Bootstrap ratio box (the image is cut to fill the box). */
$image = static function (AdModel $ad, string $ratio, string $corner): string {
    if ($ad->getImage() === null) {
        return '';
    }
    return '<div class="ratio ' . $ratio . '"><img class="' . $corner . '" style="object-fit: cover" loading="lazy" src="'
        . e(url(AdController::IMAGE_DIR . '/' . $ad->getImage())) . '" alt="' . e($ad->getTitle()) . '"></div>';
};
/** Tag, title, text (cut to $words words) and link of an ad. */
$text = static function (AdModel $ad, bool $near, int $words): string {
    $description = $ad->getDescription();
    $parts = preg_split('/\s+/', $description);
    if (count($parts) > $words) {
        $description = implode(' ', array_slice($parts, 0, $words)) . '...';
    }
    $html = '<span class="ds-tag mb-2">' . ($near ? 'Near you, ' : 'Sponsored, ') . e($ad->getArea()) . '</span>'
        . '<h3 class="ds-card-title h6 mb-1">' . e($ad->getTitle()) . '</h3>'
        . '<div class="ds-muted small">' . e($description) . '</div>';
    if ($ad->getLink() !== null) {
        $html .= '<a class="d-inline-block mt-2 small" href="' . e(route('ad-click', ['id' => $ad->getId()])) . '" rel="sponsored noopener nofollow">Visit the offer</a>';
    }
    return $html;
};
?>
<?php if ($ads) : ?>
<section class="mt-5" aria-labelledby="adsDiscoverTitle">
    <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
        <h2 class="h5 mb-0" id="adsDiscoverTitle">Discover Tunisia</h2>
        <span class="ds-muted small">Sponsored offers<?= $discover['area'] !== '' ? ', ' . e($discover['area']) . ' first' : '' ?></span>
    </div>
    <div class="row g-3">
        <?php foreach ($ads as $i => $ad) : ?>
            <?php $near = in_array($ad->getId(), $nearIds, true); ?>
            <?php if ($i === 0) : ?>
                <div class="col-lg-8">
                    <div class="ds-card h-100"><?= $image($ad, 'ratio-21x9', 'rounded-top') ?><div class="ds-card-body"><?= $text($ad, $near, 30) ?></div></div>
                </div>
            <?php elseif ($i === 1) : ?>
                <div class="col-lg-4">
                    <div class="ds-card h-100"><?= $image($ad, 'ratio-4x3', 'rounded-top') ?><div class="ds-card-body"><?= $text($ad, $near, 18) ?></div></div>
                </div>
            <?php elseif ($i <= 4) : ?>
                <div class="col-md-4">
                    <div class="ds-card h-100">
                        <div class="row g-0 h-100">
                            <div class="col-5"><?= $image($ad, 'ratio-1x1', 'rounded-start') ?></div>
                            <div class="col-7"><div class="ds-card-body p-3"><?= $text($ad, $near, 10) ?></div></div>
                        </div>
                    </div>
                </div>
            <?php else : ?>
                <div class="col-12">
                    <div class="ds-card">
                        <div class="row g-0 align-items-center">
                            <div class="col-4 col-md-3"><?= $image($ad, 'ratio-21x9', 'rounded-start') ?></div>
                            <div class="col-8 col-md-9"><div class="ds-card-body py-2 px-3"><?= $text($ad, $near, 22) ?></div></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
