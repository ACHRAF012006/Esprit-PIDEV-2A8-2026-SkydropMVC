<?php
/**
 * S6 Hedi - Customer: which delivery types can serve one of my addresses from the demo shop. Only the page content.
 * Variables: $addresses (AddressModel[]), $address (?AddressModel, the chosen one), $weight (typed text), $errors,
 * $distance (?float km), $rows ([['name', 'kind', 'ok', 'text'], ...], the types that can serve first), $shopName.
 */
$bannerTitle = 'Delivery options';
$bannerLead = 'Choose one of your addresses and the weight of the parcel: we show the delivery types that can bring it.';
$bannerParents = [['My addresses', 'my-addresses']];
require VIEW_PATH . '/partials/page-banner.php';
?>
    <div class="container ds-main">
        <?php if (!$addresses) : ?>
            <div class="ds-empty">
                <h2 class="h5">No address yet</h2>
                <p class="ds-muted">Add an address first: the delivery options depend on where we deliver.</p>
                <a class="btn btn-primary" href="<?= e(route('my-address-form')) ?>">Add an address</a>
            </div>
        <?php else : ?>
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="ds-card">
                        <div class="ds-card-body">
                            <form method="get" action="<?= e(route('delivery-options')) ?>" novalidate data-validate>
                                <input type="hidden" name="page" value="delivery-options">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="address" name="address">
                                        <?php foreach ($addresses as $a) : ?>
                                            <option value="<?= e((string) $a->getId()) ?>" <?= $address && $a->getId() === $address->getId() ? 'selected' : '' ?>>
                                                <?= e($a->getLabel()) ?><?= $a->isDefault() ? ' (default)' : '' ?> - <?= e($a->getCity()) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="address">My address</label>
                                </div>
                                <div class="form-floating mb-3">
                                    <input type="text" inputmode="numeric" class="form-control <?= isset($errors['weight']) ? 'is-invalid' : '' ?>" id="weight" name="weight"
                                           data-required data-integer data-min="<?= e((string) DeliveryController::WEIGHT_MIN) ?>" data-max="<?= e((string) DeliveryController::WEIGHT_MAX) ?>"
                                           placeholder="Weight" value="<?= e($weight) ?>">
                                    <label for="weight">Parcel weight (grams)</label>
                                    <?php if (isset($errors['weight'])) : ?><div class="invalid-feedback"><?= e($errors['weight']) ?></div><?php endif; ?>
                                </div>
                                <button class="btn btn-primary w-100" type="submit">See the options</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="ds-card">
                        <div class="ds-card-body">
                            <div class="ds-section-head">
                                <h2 class="h5">From the shop to <?= e($address->getLabel()) ?></h2>
                                <span class="simulation-badge">Simulation</span>
                            </div>
                            <dl class="ds-rows mb-3">
                                <div><dt>From</dt><dd><?= e($shopName) ?></dd></div>
                                <div><dt>To</dt><dd><?= e($address->getStreet()) ?>, <?= e($address->getCity()) ?></dd></div>
                                <?php if ($distance !== null) : ?>
                                    <div><dt>Distance (straight line)</dt><dd><?= e(number_format($distance, 2, '.', '')) ?> km</dd></div>
                                    <div>
                                        <dt>Local weather</dt>
                                        <dd>
                                            <?php if ($weather) : ?>
                                                <?php if (is_numeric($weather['temperature_2m'] ?? null)) : ?>
                                                    Temperature: <?= e((string) $weather['temperature_2m']) ?> °C ·
                                                <?php endif; ?>
                                                Precipitation: <?= e((string) $weather['precipitation']) ?> mm · Wind: <?= e((string) $weather['wind_speed_10m']) ?> km/h
                                                <a href="https://open-meteo.com/" rel="noreferrer">Open-Meteo</a>
                                            <?php else : ?>
                                                Weather unavailable. Drone availability is unverified.
                                            <?php endif; ?>
                                        </dd>
                                    </div>
                                <?php endif; ?>
                            </dl>
                            <?php if ($weather) : ?>
                                <p class="ds-muted small">In this simulation, drones are unavailable during precipitation or when wind reaches <?= DeliveryController::DRONE_WIND_LIMIT ?> km/h.</p>
                            <?php endif; ?>

                            <?php if ($errors) : ?>
                                <p class="ds-muted mb-0">Correct the weight to see the delivery options.</p>
                            <?php elseif (!$rows) : ?>
                                <p class="ds-muted mb-0">No delivery type is active for the moment.</p>
                            <?php else : ?>
                                <div class="table-responsive">
                                    <table class="ds-table">
                                        <thead><tr><th>Delivery type</th><th>Vehicle</th><th class="ds-right">Fee</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($rows as $r) : ?>
                                                <tr>
                                                    <td><?= e($r['name']) ?></td>
                                                    <td><?= e($r['kind']) ?></td>
                                                    <?php if ($r['ok']) : ?>
                                                        <td class="ds-right"><strong><?= e($r['text']) ?></strong></td>
                                                    <?php else : ?>
                                                        <td class="ds-right ds-muted"><?= e($r['text']) ?></td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <p class="ds-muted small mt-3 mb-0">Fee = base fee + fee per km x distance. The positions and the fees are a simulation.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
