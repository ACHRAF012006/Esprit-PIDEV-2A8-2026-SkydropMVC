<?php
/**
 * S6 Hedi - Customer: add or edit one of my addresses. Only the page content.
 * Variables: $address (?AddressModel, null = new address), $errors, $old.
 * The position is picked on the map (assets/js/delivery-maps.js) or typed in the two fields.
 */
$bannerTitle = $address ? 'Edit ' . $address->getLabel() : 'Add an address';
$bannerParents = [['My profile', 'profile', ['open' => 'addresses']], ['My addresses', 'my-addresses']];
require VIEW_PATH . '/partials/page-banner.php';
$invalid = static fn (string $name): string => isset($errors[$name]) ? 'is-invalid' : '';
// The value of a field: what the customer typed (after an error), otherwise the saved value.
$value = static fn (string $name, string $current): string => (string) ($old[$name] ?? $current);
?>
    <div class="container ds-main">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="ds-card">
                    <div class="ds-card-body">
                        <form method="post" action="<?= e(route('my-address-form')) ?>" novalidate data-validate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $address ? e((string) $address->getId()) : '0' ?>">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="form-floating">
                                        <input type="text" class="form-control <?= $invalid('label') ?>" id="label" name="label" maxlength="40"
                                               data-required data-min-length="2" data-max-length="40" placeholder="Label"
                                               value="<?= e($value('label', $address ? $address->getLabel() : '')) ?>">
                                        <label for="label">Label (Home, Work...)</label>
                                        <?php if (isset($errors['label'])) : ?><div class="invalid-feedback"><?= e($errors['label']) ?></div><?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="form-floating">
                                        <input type="text" class="form-control <?= $invalid('street') ?>" id="street" name="street" maxlength="120"
                                               data-required data-min-length="5" data-max-length="120" placeholder="Street" autocomplete="street-address"
                                               value="<?= e($value('street', $address ? $address->getStreet() : '')) ?>">
                                        <label for="street">Street and number</label>
                                        <?php if (isset($errors['street'])) : ?><div class="invalid-feedback"><?= e($errors['street']) ?></div><?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control <?= $invalid('city') ?>" id="city" name="city" maxlength="60"
                                               data-required data-min-length="2" data-max-length="60" placeholder="City" autocomplete="address-level2"
                                               value="<?= e($value('city', $address ? $address->getCity() : '')) ?>">
                                        <label for="city">City</label>
                                        <?php if (isset($errors['city'])) : ?><div class="invalid-feedback"><?= e($errors['city']) ?></div><?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <h2 class="h5 mt-4 mb-1">Position <span class="simulation-badge">Simulation</span></h2>
                            <p class="ds-muted mb-0">Click on the map to place your address, or type the latitude and longitude (in Tunisia).</p>
                            <div class="delivery-map mt-3" data-map-picker data-lat-input="lat" data-lng-input="lng" hidden></div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" inputmode="decimal" class="form-control <?= $invalid('lat') ?>" id="lat" name="lat"
                                               data-required data-number data-min="<?= e((string) AddressController::LAT_MIN) ?>" data-max="<?= e((string) AddressController::LAT_MAX) ?>" placeholder="Latitude"
                                               value="<?= e($value('lat', $address ? number_format($address->getLat(), 6, '.', '') : '36.806500')) ?>">
                                        <label for="lat">Latitude</label>
                                        <?php if (isset($errors['lat'])) : ?><div class="invalid-feedback"><?= e($errors['lat']) ?></div><?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" inputmode="decimal" class="form-control <?= $invalid('lng') ?>" id="lng" name="lng"
                                               data-required data-number data-min="<?= e((string) AddressController::LNG_MIN) ?>" data-max="<?= e((string) AddressController::LNG_MAX) ?>" placeholder="Longitude"
                                               value="<?= e($value('lng', $address ? number_format($address->getLng(), 6, '.', '') : '10.181500')) ?>">
                                        <label for="lng">Longitude</label>
                                        <?php if (isset($errors['lng'])) : ?><div class="invalid-feedback"><?= e($errors['lng']) ?></div><?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mt-4">
                                <button class="btn btn-primary" type="submit"><?= $address ? 'Save the address' : 'Add the address' ?></button>
                                <a class="btn btn-outline" href="<?= e(route('my-addresses')) ?>">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
