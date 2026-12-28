<?php
// S1 Achref - Controller: coupons in the front office (customers).
//   - the Offers page (the coupons valid today)
//   - the "My coupons" block of the profile page
//   - check() and recordUse(): called by the checkout (OrderController, Zamel's part)

class CouponController extends Controller
{
    // ============ CRUD and reads ============

    // Read: the coupons a customer can use today (active, started, not ended, total limit not reached).
    public function listOffers()
    {
        $sql = 'SELECT c.*, t.name AS type_name, t.key_name AS type_key, COUNT(u.id) AS uses_count
                FROM coupons c
                JOIN coupon_types t ON t.id = c.type_id
                LEFT JOIN coupon_uses u ON u.coupon_id = c.id
                WHERE c.is_active = 1 AND t.is_active = 1 AND c.starts_at <= CURDATE() AND c.ends_at >= CURDATE()
                GROUP BY c.id
                HAVING c.max_uses IS NULL OR COUNT(u.id) < c.max_uses
                ORDER BY c.ends_at, c.code';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Read: one coupon by its code, with its type, or false if the code does not exist.
    public function getCouponByCode($code)
    {
        $sql = 'SELECT c.*, t.name AS type_name, t.key_name AS type_key, t.is_active AS type_active
                FROM coupons c
                JOIN coupon_types t ON t.id = c.type_id
                WHERE c.code = :code';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['code' => $code]);
            return $query->fetch();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // How many times a coupon was used: by everybody ($userId = 0) or by one customer.
    public function countUses($couponId, $userId)
    {
        $sql = 'SELECT COUNT(*) FROM coupon_uses WHERE coupon_id = :coupon_id';
        $params = ['coupon_id' => $couponId];
        if ($userId > 0) {
            $sql .= ' AND user_id = :user_id';
            $params['user_id'] = $userId;
        }
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return (int) $query->fetchColumn();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Create: one row in coupon_uses.
    public function addUse($use)
    {
        $sql = 'INSERT INTO coupon_uses (coupon_id, user_id, order_id, discount)
                VALUES (:coupon_id, :user_id, :order_id, :discount)';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'coupon_id' => $use->getCouponId(),
                'user_id' => $use->getUserId(),
                'order_id' => $use->getOrderId(),
                'discount' => $use->getDiscount(),
            ]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Read: the coupons used by one customer, with their code (JOIN coupons).
    public function listMyUses($userId)
    {
        $sql = 'SELECT u.*, c.code
                FROM coupon_uses u
                JOIN coupons c ON c.id = u.coupon_id
                WHERE u.user_id = :user_id
                ORDER BY u.used_at DESC';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['user_id' => $userId]);
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // What a coupon gives, in plain words. $c is a row of coupons joined with coupon_types (type_key).
    public function describeCoupon($c)
    {
        if ($c['type_key'] == 'percent') {
            $text = (float) $c['value'] . ' % off your order';
        } elseif ($c['type_key'] == 'fixed') {
            $text = money($c['value']) . ' off your order';
        } else {
            $text = 'Free delivery on your order';
        }
        if ($c['min_order'] > 0) {
            $text .= ' from ' . money($c['min_order']);
        }
        return $text . '.';
    }

    // ============ Pages ============

    // GET offers: open to everybody. A signed-in customer also sees how many times they can still use each coupon.
    public function offers()
    {
        $offers = $this->listOffers();
        $userId = 0;
        if (Auth::check()) {
            $userId = Auth::id();
        }
        for ($i = 0; $i < count($offers); $i++) {
            $offers[$i]['description'] = $this->describeCoupon($offers[$i]);
            $offers[$i]['left'] = null; // null = no limit per customer
            if ($userId > 0 && $offers[$i]['per_user_limit'] !== null) {
                $left = $offers[$i]['per_user_limit'] - $this->countUses($offers[$i]['id'], $userId);
                if ($left < 0) {
                    $left = 0;
                }
                $offers[$i]['left'] = $left;
            }
        }
        // The variables used by the view, then the view itself
        $title = 'Offers | SKYDROP';
        $pageStyles = ['css/coupons.css'];
        $signedIn = $userId > 0;
        require VIEW_PATH . '/front/offers.php';
    }

    // ============ Called by the checkout (OrderController) ============

    // May this customer use this code on an order of $subtotal TND? Returns
    // ['ok' => true or false, 'discount' => the amount taken off, 'message' => why it is refused or what it gives].
    public function check($code, $userId, $subtotal)
    {
        $code = strtoupper(trim($code));
        $coupon = $this->getCouponByCode($code);
        $today = date('Y-m-d');

        if (!$coupon) {
            return ['ok' => false, 'discount' => 0, 'message' => 'This coupon code does not exist.'];
        }
        if ($coupon['is_active'] == 0 || $coupon['type_active'] == 0) {
            return ['ok' => false, 'discount' => 0, 'message' => 'This coupon is not active.'];
        }
        if ($coupon['starts_at'] > $today) {
            return ['ok' => false, 'discount' => 0, 'message' => 'This coupon starts on ' . $coupon['starts_at'] . '.'];
        }
        if ($coupon['ends_at'] < $today) {
            return ['ok' => false, 'discount' => 0, 'message' => 'This coupon expired on ' . $coupon['ends_at'] . '.'];
        }
        if ($coupon['max_uses'] !== null && $this->countUses($coupon['id'], 0) >= $coupon['max_uses']) {
            return ['ok' => false, 'discount' => 0, 'message' => 'This coupon has been used the maximum number of times.'];
        }
        $myUses = $this->countUses($coupon['id'], $userId);
        if ($coupon['per_user_limit'] !== null && $myUses >= $coupon['per_user_limit']) {
            return ['ok' => false, 'discount' => 0,
                'message' => 'You have already used this coupon ' . $myUses . ' time(s) (limit: ' . $coupon['per_user_limit'] . ').'];
        }
        if ($subtotal < $coupon['min_order']) {
            return ['ok' => false, 'discount' => 0, 'message' => 'This coupon needs an order of at least ' . money($coupon['min_order']) . '.'];
        }

        // The discount
        $discount = 0;
        if ($coupon['type_key'] == 'percent') {
            $discount = round($subtotal * $coupon['value'] / 100, 3);
        } elseif ($coupon['type_key'] == 'fixed') {
            $discount = (float) $coupon['value'];
        }
        if ($discount > $subtotal) {
            $discount = $subtotal; // never more than the order
        }

        if ($coupon['type_key'] == 'free_delivery') {
            return ['ok' => true, 'discount' => 0, 'message' => 'Coupon ' . $code . ': free delivery.'];
        }
        return ['ok' => true, 'discount' => $discount, 'message' => 'Coupon ' . $code . ': ' . money($discount) . ' off.'];
    }

    // Save one use of the coupon once the order is placed (an unknown code is ignored).
    public function recordUse($code, $userId, $orderId, $discount)
    {
        $coupon = $this->getCouponByCode(strtoupper(trim($code)));
        if ($coupon) {
            $use = new CouponUseModel($coupon['id'], $userId, $orderId, $discount);
            $this->addUse($use);
        }
    }
}
