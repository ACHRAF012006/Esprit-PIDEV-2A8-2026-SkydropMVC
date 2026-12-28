<?php
// S1 Achref - View: the "My coupons" block of the profile page (not a page alone).
// Like in the course, the view calls the controller to get the data: $user is the signed-in user, given by the profile page.
$couponController = new CouponController();
$uses = $couponController->listMyUses($user->getId());
$saved = 0;
foreach ($uses as $u) {
    $saved = $saved + $u['discount'];
}
?>
<div class="ds-card mb-4" id="my-coupons">
    <div class="ds-card-body">
        <div class="ds-section-head">
            <h2 class="h4">My coupons</h2>
            <a href="<?= e(route('offers')) ?>">See the offers</a>
        </div>
        <?php if (count($uses) == 0) { ?>
            <p class="ds-muted mb-0">You have not used a coupon yet. The current offers are on the Offers page.</p>
        <?php } else { ?>
            <p class="mb-3">You saved <strong><?= e(money($saved)) ?></strong> with <?= count($uses) ?> coupon(s).</p>
            <div class="table-responsive">
                <table class="ds-table">
                    <thead><tr><th>Code</th><th>Date</th><th class="ds-right">Saved</th></tr></thead>
                    <tbody>
                        <?php foreach ($uses as $u) { ?>
                            <tr>
                                <td><?= e($u['code']) ?></td>
                                <td><?= e(substr($u['used_at'], 0, 10)) ?></td>
                                <td class="ds-right"><?= e(money($u['discount'])) ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
</div>
