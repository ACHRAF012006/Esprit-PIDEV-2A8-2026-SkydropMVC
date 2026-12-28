<?php
/**
 * S5 Karim - Block of the profile page (slot "profile"): "Where do you live?". The governorate is saved in user_areas
 * by AdController::saveArea() and decides which ads the user sees. A slot view has no controller of its own: it asks
 * AdController for the saved governorate and the list (no SQL here). Variables: $user (UserModel, from the slot).
 */
$adController = new AdController();
$myArea = $adController->areaOf($user->getId());
?>
<div class="ds-card mb-4">
    <div class="ds-card-body">
        <h2 class="h4 mb-1">Where do you live?</h2>
        <p class="ds-muted mb-3">Your governorate: the home page shows you the offers of your area and of all Tunisia.</p>
        <form method="post" action="<?= e(route('ad-area')) ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="back" value="profile">
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label" for="profileArea">Governorate</label>
                    <select class="form-select" id="profileArea" name="area" data-required>
                        <option value="">Choose your governorate</option>
                        <?php foreach (AdController::governorates() as $name) : ?>
                            <option value="<?= e($name) ?>" <?= $name === $myArea ? 'selected' : '' ?>><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <button class="btn btn-outline-primary" type="submit">Save my governorate</button>
                </div>
            </div>
        </form>
    </div>
</div>
