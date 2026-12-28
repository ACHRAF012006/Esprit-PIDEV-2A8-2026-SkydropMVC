<?php

/** S2 Mili. Each renewal needs the owner's consent to the current plan and monthly price. */
final class ShopSubscriptionController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /** Keep the original billing day after short months, e.g. Jan 31 → Feb 28 → Mar 31. */
    private static function nextDate(string $today, int $day): string
    {
        $next = (new DateTimeImmutable($today))->modify('first day of next month');
        return $next->format('Y-m-') . sprintf('%02d', min($day, (int) $next->format('t')));
    }

    /** Recommend the least expensive tier with room for the catalogue and sales-driven growth. */
    public function overview(ShopModel $shop, array $plans): array
    {
        $stmt = $this->db->prepare("SELECT p.monthly_price, p.max_products, p.is_active, CURDATE() AS today,
                r.shop_id, r.plan_id, r.billing_day, r.next_due, r.agreed_price,
                (SELECT COUNT(*) FROM products WHERE shop_id = s.id) AS products,
                (SELECT COUNT(*) FROM orders WHERE shop_id = s.id AND status = 'delivered'
                    AND placed_at BETWEEN NOW() - INTERVAL 30 DAY AND NOW()) AS sales
            FROM shops s JOIN shop_plans p ON p.id = s.plan_id LEFT JOIN shop_renewals r ON r.shop_id = s.id
            WHERE s.id = :shop AND s.owner_id = :me");
        $stmt->execute(['shop' => $shop->getId(), 'me' => (int) Auth::id()]);
        $row = $stmt->fetch() ?: abort(404);
        $capacity = (int) $row['max_products'];
        $products = (int) $row['products'];
        $sales = (int) $row['sales'];
        // One spare listing per five recent orders, capped at 50% of the catalogue.
        $target = max(1, $products + min((int) ceil($sales / 5), (int) ceil($products / 2)));
        usort($plans, static fn ($a, $b) => $a->getMonthlyPrice() <=> $b->getMonthlyPrice()
            ?: $b->getMaxProducts() <=> $a->getMaxProducts());
        $suggestion = null;
        foreach ($plans as $candidate) {
            if ($candidate->getMaxProducts() >= $target) {
                $suggestion = $candidate;
                break;
            }
        }
        $price = (float) $row['monthly_price'];
        $today = $row['today'];
        $schedule = $row['shop_id'] !== null ? ShopRenewalModel::fromArray($row) : null;
        $enabled = $schedule !== null;
        $due = $schedule?->getNextDue() ?? self::nextDate($today, (int) substr($today, -2));
        $balance = (new WalletController())->balanceOf($shop->getOwnerId());
        $pause = '';
        if (!$row['is_active'] || $shop->getStatus() !== 'approved') {
            $pause = 'Renewal requires an approved shop and an active plan.';
        } elseif ($schedule && ($schedule->getPlanId() !== $shop->getPlanId() || $schedule->getAgreedPrice() !== $price)) {
            $pause = 'Your plan or price changed. Turn renewal off and enable it again to accept the new terms.';
        } elseif (!$price) {
            $pause = 'Your plan is free. No payment is needed.';
        }
        return compact('capacity', 'products', 'sales', 'target', 'suggestion', 'price', 'enabled', 'due', 'balance', 'pause', 'today');
    }

    /** POST /owner/shop/renewal. Lock the same shop row as the billing job. */
    public function update(): void
    {
        Auth::requireRole('shop_owner');
        Csrf::check();
        $action = $_POST['renewal'] ?? '';
        $me = (int) Auth::id();
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT s.id, s.plan_id, s.status, p.monthly_price, p.is_active,
                    CURDATE() AS today, r.next_due
                FROM shops s JOIN shop_plans p ON p.id = s.plan_id
                LEFT JOIN shop_renewals r ON r.shop_id = s.id WHERE s.owner_id = :me FOR UPDATE');
            $stmt->execute(['me' => $me]);
            $row = $stmt->fetch();
            $message = null;
            if ($row && $action === 'disable') {
                $stmt = $this->db->prepare('DELETE FROM shop_renewals WHERE shop_id = :shop');
                $stmt->execute(['shop' => $row['id']]);
                $message = 'Automatic renewal is off.';
            } elseif ($row && $action === 'enable' && !$row['next_due'] && $row['status'] === 'approved'
                && $row['is_active'] && (float) $row['monthly_price'] > 0
                && ($_POST['plan'] ?? '') === (string) $row['plan_id']
                && ($_POST['price'] ?? '') === $row['monthly_price']) {
                $day = (int) substr($row['today'], -2);
                $due = self::nextDate($row['today'], $day);
                $stmt = $this->db->prepare('INSERT INTO shop_renewals (shop_id, plan_id, agreed_price, billing_day, next_due)
                    VALUES (:shop, :plan, :price, :day, :due)');
                $stmt->execute(['shop' => $row['id'], 'plan' => $row['plan_id'], 'price' => $row['monthly_price'],
                    'day' => $day, 'due' => $due]);
                $message = "Automatic renewal is on. First charge on $due.";
            }
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
        flash($message ? 'success' : 'error', $message ?? 'Check the current shop, plan and price before enabling renewal.');
        $this->redirect(route('owner-shop'));
    }

    /** The CLI worker never charges a missed month twice or charges multiple arrears at once. */
    public function runDue(): array
    {
        if (PHP_SAPI !== 'cli') {
            throw new LogicException('Only the scheduled job can charge renewals.');
        }
        $stmt = $this->db->prepare('SELECT shop_id FROM shop_renewals WHERE next_due <= CURDATE() ORDER BY next_due');
        $stmt->execute();
        $counts = ['paid' => 0, 'pending' => 0, 'failed' => 0];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            try {
                $counts[$this->chargeDue((int) $id) ? 'paid' : 'pending']++;
            } catch (Throwable $ex) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                error_log("Renewal failed for shop $id: " . $ex->getMessage());
                $counts['failed']++;
            }
        }
        return $counts;
    }

    private function chargeDue(int $id): bool
    {
        $this->db->beginTransaction();
        // Recheck the deadline under lock. Another worker may already have paid this period.
        $stmt = $this->db->prepare("SELECT s.owner_id, r.*, CURDATE() AS today
            FROM shops s JOIN users u ON u.id = s.owner_id JOIN shop_plans p ON p.id = s.plan_id
            JOIN shop_renewals r ON r.shop_id = s.id AND r.plan_id = p.id
            WHERE s.id = :shop AND s.status = 'approved' AND u.is_active = 1 AND u.role = 'shop_owner'
                AND p.is_active = 1 AND p.monthly_price = r.agreed_price AND r.next_due <= CURDATE() FOR UPDATE");
        $stmt->execute(['shop' => $id]);
        $row = $stmt->fetch();
        $schedule = $row ? ShopRenewalModel::fromArray($row) : null;
        if (!$schedule || !(new WalletController())->chargePlan((int) $row['owner_id'], $schedule->getAgreedPrice(),
            'PLAN-' . strtoupper(bin2hex(random_bytes(6))))) {
            $this->db->rollBack();
            return false;
        }
        $stmt = $this->db->prepare('UPDATE shop_renewals SET next_due = :due WHERE shop_id = :shop');
        $stmt->execute(['due' => self::nextDate($row['today'], $schedule->getBillingDay()), 'shop' => $schedule->getShopId()]);
        $this->db->commit();
        return true;
    }
}
