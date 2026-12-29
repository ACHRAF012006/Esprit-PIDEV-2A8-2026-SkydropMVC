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

    public function offers(): array
    {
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
