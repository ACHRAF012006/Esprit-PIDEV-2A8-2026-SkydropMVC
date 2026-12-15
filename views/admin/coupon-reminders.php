<?php
// S1 Achref - View: the email reminders (admin). Given by AdminCouponReminderController::index():
// $reminders (rows), $waiting (number of emails to send now), $simulated (true if no mail server is set).
$pageTitle = 'Email reminders';
require VIEW_PATH . '/coupon-parts/admin-header.php'; // top of the page (head, sidebar, top bar, title)
require VIEW_PATH . '/partials/user-ui.php';         // the CSS classes of the back office ($ui)
?>
<div class="<?= $ui['card'] ?> mb-6 px-5 py-4 sm:px-6">
  <p class="text-sm text-gray-700 dark:text-gray-300">
    Every customer who can still use a coupon gets one email when the coupon ends within 7 days.
    The reminders are sent every day by <code>cron/coupon-reminders.php</code>; the button sends the ones waiting now.
  </p>
  <?php if ($simulated) { ?>
    <p class="<?= $ui['help'] ?> mt-2"><span class="simulation-badge">Simulation</span> No mail server in config/config.php: the emails are saved here, not sent.</p>
  <?php } ?>
  <div class="mt-4 flex flex-wrap items-center gap-3">
    <form method="post" action="<?= e(route('admin-coupon-reminders-send')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="<?= $ui['primary'] ?>" <?php if ($waiting == 0) { echo 'disabled'; } ?>>
        <i class="bi bi-send" aria-hidden="true"></i> Send now (<?= $waiting ?> waiting)
      </button>
    </form>
    <a class="<?= $ui['outline'] ?>" href="<?= e(route('admin-coupons')) ?>">Coupons</a>
  </div>
</div>

<div class="<?= $ui['card'] ?>">
  <div class="px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Last reminders</h3>
  </div>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-y border-gray-100 dark:border-white/5">
        <tr>
          <th class="<?= $ui['th'] ?>">Date</th>
          <th class="<?= $ui['th'] ?>">Coupon</th>
          <th class="<?= $ui['th'] ?>">Customer</th>
          <th class="<?= $ui['th'] ?>">Email</th>
          <th class="<?= $ui['th'] ?>">Status</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-white/5">
        <?php if (count($reminders) == 0) { ?>
          <tr><td colspan="5" class="px-5 py-6 text-center text-sm text-gray-500 sm:px-6 dark:text-gray-400">No reminder sent yet.</td></tr>
        <?php } ?>
        <?php foreach ($reminders as $r) { ?>
          <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
            <td class="<?= $ui['td'] ?> whitespace-nowrap"><?= e($r['sent_at']) ?></td>
            <td class="px-5 py-4 text-start sm:px-6"><span class="<?= $ui['strong'] ?>"><?= e($r['code']) ?></span></td>
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="<?= $ui['strong'] ?>"><?= e($r['full_name']) ?></span>
              <span class="<?= $ui['small'] ?>"><?= e($r['email']) ?></span>
            </td>
            <td class="<?= $ui['td'] ?>">
              <span class="<?= $ui['strong'] ?>"><?= e($r['subject']) ?></span>
              <span class="<?= $ui['small'] ?> whitespace-pre-line"><?= e($r['message']) ?></span>
            </td>
            <td class="px-5 py-4 text-start sm:px-6">
              <?php if ($r['status'] == 'sent') { ?>
                <span class="<?= $ui['badge'] ?> bg-green-50 text-green-600">Sent</span>
              <?php } elseif ($r['status'] == 'simulated') { ?>
                <span class="<?= $ui['badge'] ?> <?= $ui['status']['deactivated'] ?>">Simulated</span>
              <?php } else { ?>
                <span class="<?= $ui['badge'] ?> bg-red-50 text-red-600">Failed</span>
                <span class="<?= $ui['small'] ?> mt-1"><?= e($r['error']) ?></span>
              <?php } ?>
            </td>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>

<?php require VIEW_PATH . '/coupon-parts/admin-footer.php'; // bottom of the page (footer, scripts) ?>
