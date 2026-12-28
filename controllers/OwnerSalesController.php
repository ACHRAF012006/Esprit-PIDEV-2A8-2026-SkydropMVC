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
        $this->render('owner/sales', [
            'title' => 'My sales | SKYDROP Owner',
            'shop' => $shop,
            'ready' => $ready,
            'totals' => $shop !== null && $ready ? $this->totals($me) : null,
            'products' => $shop !== null && $ready ? $this->byProduct($me) : [],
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

    /** True when the orders part (S4 Zamel) and the products part (S3 Islem) are installed. */
    public function ordersReady(): bool
    {
        $tables = new ProductController();
        return $tables->hasTable('orders') && $tables->hasTable('order_items') && $tables->hasTable('products');
    }
}
