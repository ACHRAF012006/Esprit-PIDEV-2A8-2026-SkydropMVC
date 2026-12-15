<?php
// S1 Achref - Daily task: one email to each customer whose coupon ends within 7 days.
// Command line only:  php cron/coupon-reminders.php
// Linux (crontab -e):  0 9 * * * php /path/to/project/cron/coupon-reminders.php
// Windows (XAMPP):     Task Scheduler, daily, program C:\xampp\php\php.exe, argument C:\xampp\htdocs\<folder>\cron\coupon-reminders.php

if (PHP_SAPI != 'cli') {
    http_response_code(404); // never from the browser
    exit;
}

define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('VIEW_PATH', ROOT_PATH . '/views');

require_once CONFIG_PATH . '/helpers.php';
require_once CONFIG_PATH . '/database.php';
require_once ROOT_PATH . '/controllers/View.php';
require_once ROOT_PATH . '/controllers/Controller.php';
require_once ROOT_PATH . '/controllers/CouponController.php';
require_once ROOT_PATH . '/controllers/AdminCouponReminderController.php';
require_once ROOT_PATH . '/models/CouponReminderModel.php';

$controller = new AdminCouponReminderController();
$counts = $controller->sendDue();
echo date('Y-m-d H:i') . ' Coupon reminders: ' . $counts['total'] . ' (' . $counts['sent'] . ' sent, '
    . $counts['simulated'] . ' simulated, ' . $counts['failed'] . ' failed)' . "\n";
