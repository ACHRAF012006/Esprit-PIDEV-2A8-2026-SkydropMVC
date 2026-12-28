<?php

/**
 * S2 Mili - Shop owner back office: the sales of MY shop (asked by the teacher for the integration).
 * Reads Zamel's orders and order_items tables and Islem's products table; changes nothing.
 * - Revenue: the total of every order that is not cancelled (money already in and money coming).
 * - Earned: the total of the delivered orders (paid online or in cash at the door: orders.payment_status of a
 *   pay-on-delivery order stays 'unpaid', so the delivered status is what says the money is in).
 * - In progress: placed, preparing or ready orders.
 * - Per product: units sold and amount of the not-cancelled orders, and units already delivered. The amounts are
 *   before the coupon discounts (a coupon applies to the whole order), shown on their own line.
 * Auth::requireRole('shop_owner') first; every query has "s.owner_id = :me": an owner only sees their own shop.
 */
final class OwnerSalesController extends Controller
{
    protected string $layout = 'owner';
    private \PDO $db;

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    /** GET /owner/sales: the totals of my shop and the units sold of each of my products. */
    public function index(): void
    {
        Auth::requireRole('shop_owner');
        $me = (int) Auth::id();
        $shop = (new ShopController())->ofOwner($me);
        $ready = $this->ordersReady();
<<<<<<< HEAD
=======
        $products = $shop !== null && $ready ? $this->byProduct($me) : [];
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
        $this->render('owner/sales', [
            'title' => 'My sales | SKYDROP Owner',
            'shop' => $shop,
            'ready' => $ready,
            'totals' => $shop !== null && $ready ? $this->totals($me) : null,
<<<<<<< HEAD
            'products' => $shop !== null && $ready ? $this->byProduct($me) : [],
=======
            'products' => $products,
            'report' => $shop && $ready ? $this->report($me, $shop, $products) : null,
            'pageStyles' => ['css/shop-insights.css'],
            'pageScripts' => ['js/sales.js'],
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
        ]);
    }

    /**
     * The totals of my shop: orders, delivered, in_progress, cancelled (counts), revenue, earned, coming and
     * discount (TND). Also used by the tile of the owner overview (views/owner/sales-tile.php).
     */
    public function totals(int $ownerId): array
    {
        $stmt = $this->db->prepare("SELECT
                COUNT(o.id) AS orders,
                COALESCE(SUM(o.status = 'delivered'), 0) AS delivered,
                COALESCE(SUM(o.status IN ('placed', 'preparing', 'ready')), 0) AS in_progress,
                COALESCE(SUM(o.status = 'cancelled'), 0) AS cancelled,
                COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.total ELSE 0 END), 0) AS revenue,
                COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN o.total ELSE 0 END), 0) AS earned,
                COALESCE(SUM(CASE WHEN o.status IN ('placed', 'preparing', 'ready') THEN o.total ELSE 0 END), 0) AS coming,
                COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.discount ELSE 0 END), 0) AS discount
            FROM orders o
            JOIN shops s ON s.id = o.shop_id
            WHERE s.owner_id = :me");
        $stmt->execute(['me' => $ownerId]);
        $row = $stmt->fetch() ?: [];
        return [
            'orders' => (int) ($row['orders'] ?? 0),
            'delivered' => (int) ($row['delivered'] ?? 0),
            'in_progress' => (int) ($row['in_progress'] ?? 0),
            'cancelled' => (int) ($row['cancelled'] ?? 0),
            'revenue' => (float) ($row['revenue'] ?? 0),
            'earned' => (float) ($row['earned'] ?? 0),
            'coming' => (float) ($row['coming'] ?? 0),
            'discount' => (float) ($row['discount'] ?? 0),
        ];
    }

    /**
     * @return array[] every product of my shop, also the ones never sold: id, name, price, stock, is_active,
     * units (not-cancelled orders), delivered_units, amount (units x the price paid at the time). Best sellers first.
     */
    public function byProduct(int $ownerId): array
    {
        // The cancelled orders are left out in the LEFT JOIN itself, so a product with no sale still has its row (0).
        $stmt = $this->db->prepare("SELECT p.id, p.name, p.price, p.stock, p.is_active,
                COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN i.quantity ELSE 0 END), 0) AS units,
                COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN i.quantity ELSE 0 END), 0) AS delivered_units,
                COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN i.quantity * i.unit_price ELSE 0 END), 0) AS amount
            FROM products p
            JOIN shops s ON s.id = p.shop_id
            LEFT JOIN order_items i ON i.product_id = p.id
            LEFT JOIN orders o ON o.id = i.order_id AND o.status <> 'cancelled'
            WHERE s.owner_id = :me
            GROUP BY p.id, p.name, p.price, p.stock, p.is_active
            ORDER BY units DESC, amount DESC, p.name ASC");
        $stmt->execute(['me' => $ownerId]);
        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'price' => (float) $r['price'],
            'stock' => (int) $r['stock'],
            'is_active' => (bool) $r['is_active'],
            'units' => (int) $r['units'],
            'delivered_units' => (int) $r['delivered_units'],
            'amount' => (float) $r['amount'],
        ], $stmt->fetchAll());
    }

<<<<<<< HEAD
=======
    /** Use the shop database's calendar, including for orders placed close to midnight. */
    private function report(int $me, ShopModel $shop, array $products): array
    {
        $date = $this->db->prepare('SELECT CURDATE()');
        $date->execute();
        $today = new DateTimeImmutable($date->fetchColumn());
        $end = $today->format('Y-m-d');
        $start = $today->modify('-89 days')->format('Y-m-d');
        $from = $_GET['from'] ?? $start;
        $to = $_GET['to'] ?? $end;
        $product = $_GET['product'] ?? '';
        $minimum = $_GET['minimum'] ?? '';
        $minimumMessage = 'Enter a non-negative order total with up to 7 digits and 3 decimal places.';
        $error = '';
        $rangeMessage = 'Choose valid dates in order, up to 366 days, ending no later than today.';
        $validDate = static fn ($d) => is_string($d) && preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $d)
            && DateTimeImmutable::createFromFormat('!Y-m-d', $d)->format('Y-m-d') === $d;
        if (!$validDate($from) || !$validDate($to) || $from > $to || $to > $end
            || (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days >= 366) {
            $error = $rangeMessage;
            $from = $start;
            $to = $end;
        }
        if (!is_string($product) || ($product !== '' && !in_array($product, array_map('strval', array_column($products, 'id')), true))) {
            $error = 'Choose a product from your shop.';
            $product = '';
        }
        if (!is_string($minimum) || ($minimum !== '' && !preg_match('/^[0-9]{1,7}(\.[0-9]{1,3})?$/D', $minimum))) {
            $error = $minimumMessage;
            $minimum = '';
        }

        $first = new DateTimeImmutable($from);
        $days = 1 + $first->diff(new DateTimeImmutable($to))->days;
        $previous = $first->modify("-$days days")->format('Y-m-d');
        $previousEnd = $first->modify('-1 day')->format('Y-m-d');
        $weekStart = $today->modify('monday this week')->format('Y-m-d');
        $monthStart = $today->format('Y-m-01');
        $period = $_GET['period'] ?? '';
        if ($period === 'week' && $from === $weekStart && $to === $end) {
            $previous = $first->modify('-1 week')->format('Y-m-d');
            $previousEnd = $today->modify('-1 week')->format('Y-m-d');
        } elseif ($period === 'month' && $from === $monthStart && $to === $end) {
            $previous = $first->modify('first day of last month')->format('Y-m-d');
            $previousEnd = min($previousEnd, (new DateTimeImmutable($previous))->modify('+' . ($days - 1) . ' days')->format('Y-m-d'));
        } else {
            $period = '';
        }
        // Forecast from up to 90 complete trading days, counting days without orders as zero.
        $next = $today->modify('first day of next month');
        $history = max($today->modify('-90 days')->format('Y-m-d'), substr($shop->getCreatedAt(), 0, 10));
        $historyDays = $history < $end ? $today->diff(new DateTimeImmutable($history))->days : 0;
        $daily = [];
        for ($i = 0; $i < $days; $i++) {
            $daily[$first->modify("+$i days")->format('Y-m-d')] = ['revenue' => 0, 'orders' => 0, 'units' => 0];
        }
        $hours = array_fill(0, 24, 0);
        $weekdays = array_fill(0, 7, 0);
        $prior = $historical = 0.0;
        $sample = 0;
        foreach ($this->salesRows($me, $product, (float) $minimum, $previous, $to, $history, $end) as $row) {
            $day = $row['day'];
            $amount = (float) $row['revenue'];
            $count = (int) $row['orders'];
            if ($day >= $history && $day < $end) {
                $historical += $amount;
                $sample += $count;
            }
            if ($day >= $previous && $day <= $previousEnd) {
                $prior += $amount;
            }
            if (isset($daily[$day])) {
                $daily[$day]['revenue'] += $amount;
                $daily[$day]['orders'] += $count;
                $daily[$day]['units'] += (int) $row['units'];
                $hours[$row['hour']] += $count;
                $weekdays[$row['weekday']] += $count;
            }
        }
        $revenue = array_sum(array_column($daily, 'revenue'));
        $orders = array_sum(array_column($daily, 'orders'));
        $change = $prior > 0 ? sprintf('%+.1f%%', 100 * ($revenue - $prior) / $prior) : ($revenue ? 'New sales' : 'No change');
        $forecast = $historyDays && $sample ? $historical / $historyDays * (int) $next->format('t') : null;
        $month = $next->format('F Y');
        $chart = ['daily' => $daily, 'hours' => $hours, 'weekdays' => $weekdays];
        $peakHours = $orders ? array_keys($hours, max($hours), true) : [];
        $peakDays = $orders ? array_keys($weekdays, max($weekdays), true) : [];
        $peak = $orders ? implode(', ', array_map(static fn ($d) => ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'][$d], $peakDays))
            . ' · ' . implode(', ', array_map(static fn ($h) => sprintf('%02d:00', $h), $peakHours)) : 'No orders';
        return compact('from', 'to', 'end', 'product', 'minimum', 'minimumMessage', 'weekStart', 'monthStart', 'period',
            'error', 'rangeMessage', 'previous', 'previousEnd',
            'revenue', 'prior', 'orders', 'change', 'forecast', 'month', 'sample', 'historyDays', 'chart', 'peak');
    }

    /** Group before display. For one product, spread order discounts in proportion to its share of the subtotal. */
    private function salesRows(int $me, string $product, float $minimum, string $previous, string $to, string $history, string $end): PDOStatement
    {
        $args = compact('me', 'minimum', 'previous', 'to', 'history', 'end');
        $filter = '';
        $amount = 'o.total';
        if ($product !== '') {
            $filter = ' AND i.product_id = :product';
            $args['product'] = (int) $product;
            $amount = 'COALESCE(o.total * SUM(i.quantity * i.unit_price) / NULLIF(o.subtotal, 0), 0)';
        }
        $stmt = $this->db->prepare("SELECT DATE(placed_at) AS day, WEEKDAY(placed_at) AS weekday,
                HOUR(placed_at) AS hour, COUNT(*) AS orders, SUM(units) AS units, SUM(amount) AS revenue
            FROM (
                SELECT o.id, o.placed_at, SUM(i.quantity) AS units, $amount AS amount
                FROM shops s JOIN orders o ON o.shop_id = s.id JOIN order_items i ON i.order_id = o.id
                WHERE s.owner_id = :me AND o.status <> 'cancelled' AND o.total >= :minimum $filter
                  AND ((o.placed_at >= :previous AND o.placed_at < DATE_ADD(:to, INTERVAL 1 DAY))
                    OR (o.placed_at >= :history AND o.placed_at < :end))
                GROUP BY o.id, o.placed_at, o.subtotal, o.total
            ) sales GROUP BY DATE(placed_at), WEEKDAY(placed_at), HOUR(placed_at)");
        $stmt->execute($args);
        return $stmt;
    }

>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    /** True when the orders part (S4 Zamel) and the products part (S3 Islem) are installed. */
    public function ordersReady(): bool
    {
        $tables = new ProductController();
        return $tables->hasTable('orders') && $tables->hasTable('order_items') && $tables->hasTable('products');
    }
}
