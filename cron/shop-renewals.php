<?php
// S2 Mili. Run daily with PHP CLI, for example 0 8 * * * php /path/to/SkydropMVC/cron/shop-renewals.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('ROOT_PATH', dirname(__DIR__));
require ROOT_PATH . '/config/database.php';
require ROOT_PATH . '/controllers/Controller.php';
require ROOT_PATH . '/models/ShopRenewalModel.php';
require ROOT_PATH . '/controllers/WalletController.php';
require ROOT_PATH . '/controllers/ShopSubscriptionController.php';

$counts = (new ShopSubscriptionController())->runDue();
echo "Shop renewals: " . json_encode($counts) . PHP_EOL;
exit($counts['failed'] ? 1 : 0);
