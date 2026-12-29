<?php
// S3 Islem. All dates use the database clock. End times are exclusive.
final class PromotionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function installed(): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name = ?');
        $stmt->execute(['product_promotions']);
        return (bool) $stmt->fetchColumn();
    }

    // The same expression is used for catalogue, price filters, cart and checkout.
    public const PRICE = 'ROUND(p.price * (100 - COALESCE(f.discount_percent, 0)) / 100, 3)';
    public const ACTIVE = ' LEFT JOIN product_promotions f ON f.product_id = p.id
        AND f.starts_at <= NOW() AND f.ends_at > NOW() ';

    // Only the local classroom database gets the two sample offers.
    private function startDemoOffers(): void
    {
        if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) return;
        if (getenv('SKYDROP_DEMO_OFFERS') === '0') return;

        try {
            $demo = $this->db->prepare("SELECT 1 FROM users WHERE DATABASE() = ? AND id = 3 AND email = ?");
            $demo->execute(['skydrop_mvc', 'customer@skydrop.test']);
            if (!$demo->fetchColumn()) return;

            if (!$this->installed()) {
                $this->db->exec(file_get_contents(__DIR__ . '/../database/product_promotions.sql'));
            }

            // A used table stays untouched, even if the owner deleted the offers.
            $check = $this->db->prepare('SELECT AUTO_INCREMENT FROM information_schema.tables
                WHERE table_schema = DATABASE() AND table_name = ?');
            $check->execute(['product_promotions']);
            if ((int) $check->fetchColumn() !== 1) return;

            $insert = $this->db->prepare("INSERT INTO product_promotions
                (id, product_id, discount_percent, starts_at, ends_at)
                SELECT IF(p.id = 23, 1, 2), p.id, IF(p.id = 23, 35, 20), NOW(),
                       TIMESTAMPADD(HOUR, IF(p.id = 23, 22, 16), NOW())
                FROM products p
                WHERE ((p.id = 23 AND p.shop_id = 8 AND p.name = ?)
                    OR (p.id = 3 AND p.shop_id = 1 AND p.name = ?))
                AND NOT EXISTS (SELECT 1 FROM product_promotions)");
            $insert->execute(['Sunscreen SPF 50, 50 ml', 'Eggs, box of 6']);
        } catch (PDOException $e) {
            error_log('SKYDROP demo offers unavailable: ' . $e->getMessage());
        }
    }

    public function offers(): array
    {
        $this->startDemoOffers();
        if (!$this->installed()) return [];
        $stmt = $this->db->prepare("SELECT p.*, c.name AS category_name, f.discount_percent,
            f.ends_at, TIMESTAMPDIFF(SECOND, NOW(), f.ends_at) AS seconds_left,
            " . self::PRICE . " AS sale_price,
            (SELECT file FROM product_images WHERE product_id = p.id ORDER BY position, id LIMIT 1) AS main_image
            FROM products p JOIN shops s ON s.id = p.shop_id JOIN categories c ON c.id = p.category_id
            " . self::ACTIVE . "
            WHERE f.id IS NOT NULL AND p.is_active = 1 AND p.stock > 0 AND s.status = ?
            ORDER BY f.ends_at, p.id");
        $stmt->execute(['approved']);
        return $stmt->fetchAll();
    }

    public function bestSellers(): array
    {
        $price = $this->installed() ? self::PRICE : 'p.price';
        $join = $this->installed() ? self::ACTIVE : '';
        $stmt = $this->db->prepare("SELECT p.*, c.name AS category_name, sales.units, $price AS sale_price,
            (SELECT file FROM product_images WHERE product_id = p.id ORDER BY position, id LIMIT 1) AS main_image
            FROM (SELECT i.product_id, SUM(i.quantity) AS units
                FROM order_items i JOIN orders o ON o.id = i.order_id
                WHERE o.status <> ? AND o.placed_at BETWEEN NOW() - INTERVAL 30 DAY AND NOW()
                GROUP BY i.product_id) sales
            JOIN products p ON p.id = sales.product_id JOIN shops s ON s.id = p.shop_id
            JOIN categories c ON c.id = p.category_id $join
            WHERE p.is_active = 1 AND s.status = ?
            ORDER BY sales.units DESC, p.id LIMIT 3");
        $stmt->execute(['cancelled', 'approved']);
        return $stmt->fetchAll();
    }

    public function forOwner(int $owner): array
    {
        $stmt = $this->db->prepare("SELECT f.*, p.name FROM product_promotions f
            JOIN products p ON p.id = f.product_id JOIN shops s ON s.id = p.shop_id
            WHERE s.owner_id = ? ORDER BY f.ends_at DESC");
        $stmt->execute([$owner]);
        return $stmt->fetchAll();
    }

    public function save(int $owner, int $id, int $product, int $discount, string $start, string $end): bool
    {
        // Lock this product until the overlap check and write are both complete.
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT p.id FROM products p JOIN shops s ON s.id = p.shop_id
                WHERE p.id = ? AND s.owner_id = ? AND s.status = 'approved' FOR UPDATE");
            $stmt->execute([$product, $owner]);
            if (!$stmt->fetchColumn()) {
                $this->db->rollBack();
                return false;
            }
            $stmt = $this->db->prepare('SELECT id FROM product_promotions
                WHERE product_id = ? AND id <> ? AND starts_at < ? AND ends_at > ?');
            $stmt->execute([$product, $id, $end, $start]);
            if ($stmt->fetchColumn()) {
                $this->db->rollBack();
                return false;
            }
            if ($id) {
                $stmt = $this->db->prepare('UPDATE product_promotions SET discount_percent=?, starts_at=?, ends_at=?
                    WHERE product_id=? AND id=?');
                $stmt->execute([$discount, $start, $end, $product, $id]);
            } else {
                $stmt = $this->db->prepare('INSERT INTO product_promotions
                    (discount_percent, starts_at, ends_at, product_id) VALUES (?, ?, ?, ?)');
                $stmt->execute([$discount, $start, $end, $product]);
            }
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function remove(int $owner, int $id): void
    {
        $stmt = $this->db->prepare('DELETE f FROM product_promotions f JOIN products p ON p.id=f.product_id
            JOIN shops s ON s.id=p.shop_id WHERE f.id=? AND s.owner_id=?');
        $stmt->execute([$id, $owner]);
    }
}
