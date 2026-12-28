<?php

/**
 * S2 Mili - The wallet of every account (asked by the teacher for the integration): the balance, its history, and
 * the moves of money. Every payment of SKYDROP is simulated, the top-ups too.
 * - Every role: see my balance and history, top up (1 to 500 TND, the balance stays at 5 000 TND or less).
 * - Customer: pay an order of mine that is still unpaid and not finished (Zamel's orders table: payment_status ->
 *   'paid'); get the money of a cancelled order paid with the wallet back.
<<<<<<< HEAD
 * - Shop owner: receive the money of the delivered orders of my shop that were paid online (wallet or card).
=======
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
 * - Advertiser and shop owner: pay an approved ad of mine (Karim's ads table: payment_method 'wallet').
 * Other members' files are not changed: their tables are read and updated here with the same rules as their own
 * code (the conditions are inside each UPDATE, so a second click or another tab can never pay twice).
 * Rules of every action: Auth::requireRole first, Csrf::check on POST, "= :me" on every row read or changed.
 * Money moves run in a transaction: the wallet, its history and the order (or ad) change together, or nothing does.
 */
final class WalletController extends Controller
{
    public const TOP_UP_MIN = 1;
    public const TOP_UP_MAX = 500;
    public const MAX_BALANCE = 5000;
    public const TOP_UP_METHODS = ['card' => 'Bank card', 'd17' => 'D17 mobile wallet'];
    public const KINDS = [
        'top_up' => 'Top-up',
<<<<<<< HEAD
        'order_payment' => 'Order paid',
        'order_refund' => 'Cancelled order refunded',
        'order_income' => 'Delivered order received',
=======
        'plan_renewal' => 'Shop plan renewed',
        'order_payment' => 'Order paid',
        'order_refund' => 'Cancelled order refunded',
        'order_income' => 'Delivered order received', // Historical entries only.
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
        'ad_payment' => 'Ad paid',
        'ad_fee' => 'Ad creation fee', // S5 Karim: taken when an ad is created (OwnerAdController::save())
    ];
    private const ROLES = ['customer', 'shop_owner', 'advertiser', 'admin'];
    private const HISTORY = 50;

    private \PDO $db;

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    // =================================================================================================
    // PAGE
    // =================================================================================================

<<<<<<< HEAD
    /** GET /wallet: my balance, what I can pay or receive, and my last movements. */
=======
    /** GET /wallet: my balance, payments, refunds and recent movements. */
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    public function index(): void
    {
        Auth::requireRole(...self::ROLES);
        $me = (int) Auth::id();
        $role = (string) ($_SESSION['role'] ?? '');
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['errors'], $_SESSION['old']);
        $data = [
            'title' => 'My wallet | SKYDROP',
            'balance' => $this->balanceOf($me),
            'movements' => $this->movementsOf($me),
            'kinds' => self::KINDS,
            'methods' => self::TOP_UP_METHODS,
            'min' => self::TOP_UP_MIN,
            'max' => self::TOP_UP_MAX,
            'errors' => $errors,
            'old' => $old,
            'orders' => $role === 'customer' ? $this->payableOrders($me) : [],
            'refunds' => $role === 'customer' ? $this->refundableOrders($me) : [],
<<<<<<< HEAD
            'income' => $role === 'shop_owner' ? $this->incomeOrders($me) : [],
=======
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
            'ads' => in_array($role, ['advertiser', 'shop_owner'], true) ? $this->payableAds($me) : [],
        ];
        // Customers live in the front office; the other roles in their back office (same page content).
        if ($role === 'customer') {
            $this->render('front/wallet', $data + ['activeMenu' => 'my-wallet', 'pageStyles' => ['css/wallet.css']], 'front');
            return;
        }
        $this->render('owner/wallet', $data, $role === 'admin' ? 'admin' : 'owner');
    }

    // =================================================================================================
    // ACTIONS (POST)
    // =================================================================================================

    /** POST /wallet/top-up: adds 1 to 500 TND (simulated payment). */
    public function topUp(): void
    {
        Auth::requireRole(...self::ROLES);
        Csrf::check();
        $me = (int) Auth::id();
        $v = (new Validator($_POST))
            ->required('amount')->decimal('amount', self::TOP_UP_MIN, self::TOP_UP_MAX)
            ->required('method')->in('method', array_keys(self::TOP_UP_METHODS));
        $errors = $v->errors();
        if (!isset($errors['amount']) && !preg_match('/^\d+(\.\d{1,3})?$/', $v->get('amount'))) {
            $errors['amount'] = 'Write an amount like 20 or 12.500 (3 decimals at most).';
        }
        if ($errors) {
            $this->back($errors, ['amount' => $v->get('amount'), 'method' => $v->get('method')]);
        }
        $amount = round((float) $v->get('amount'), 3);
        $ref = 'SIM-' . strtoupper(bin2hex(random_bytes(4)));
        $this->db->beginTransaction();
        if ($this->move($me, 'top_up', $amount, null, null, $ref) === null) {
            $this->db->rollBack();
            $this->back(['amount' => sprintf('Your balance can be %s at most: top up %s or less.',
                money(self::MAX_BALANCE), money(max(0, self::MAX_BALANCE - $this->balanceOf($me))))], ['amount' => $v->get('amount'), 'method' => $v->get('method')]);
        }
        $this->db->commit();
        flash('success', sprintf('%s added to your wallet (simulation, reference %s).', money($amount), $ref));
        $this->redirect(route('my-wallet'));
    }

    /** POST /wallet/orders/{id}/pay: the customer pays an unpaid order of theirs that is not finished. */
    public function payOrder(string $id): void
    {
        Auth::requireRole('customer');
        Csrf::check();
        $me = (int) Auth::id();
        $stmt = $this->db->prepare('SELECT id, total, status, payment_status FROM orders WHERE id = :id AND customer_id = :me');
        $stmt->execute(['id' => (int) $id, 'me' => $me]);
        $order = $stmt->fetch() ?: abort(404, 'This order does not exist.');
        if ($order['payment_status'] !== 'unpaid' || !in_array($order['status'], ['placed', 'preparing', 'ready'], true)) {
            $this->fail('Order #' . $order['id'] . ' cannot be paid now: it is already paid, delivered or cancelled.');
        }
        $total = (float) $order['total'];
        $this->db->beginTransaction();
        if ($this->move($me, 'order_payment', -$total, (int) $order['id'], null, null) === null) {
            $this->db->rollBack();
            $this->fail(sprintf('Not enough money: order #%d costs %s and your wallet has %s. Top up first.',
                $order['id'], money($total), money($this->balanceOf($me))));
        }
        // Same conditions inside the UPDATE: if the order changed meanwhile, nothing is paid and the money stays.
        $stmt = $this->db->prepare("UPDATE orders SET payment_status = 'paid'
            WHERE id = :id AND customer_id = :me AND payment_status = 'unpaid' AND status IN ('placed', 'preparing', 'ready')");
        $stmt->execute(['id' => (int) $order['id'], 'me' => $me]);
        if ($stmt->rowCount() !== 1) {
            $this->db->rollBack();
            $this->fail('Order #' . $order['id'] . ' changed meanwhile: nothing was paid.');
        }
        $this->db->commit();
        flash('success', sprintf('Order #%d is paid with your wallet: %s.', $order['id'], money($total)));
        $this->redirect(route('my-wallet'));
    }

    /** POST /wallet/refunds: the money of my cancelled orders paid with the wallet comes back. */
    public function refund(): void
    {
        Auth::requireRole('customer');
        Csrf::check();
        $me = (int) Auth::id();
        $orders = $this->refundableOrders($me);
        if (!$orders) {
            $this->fail('There is no money to get back.');
        }
<<<<<<< HEAD
        $total = $this->addAll($me, 'order_refund', $orders);
=======
        $total = $this->refundOrders($me, $orders);
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
        flash('success', sprintf('%s came back to your wallet from %d cancelled order%s.', money($total), count($orders), count($orders) === 1 ? '' : 's'));
        $this->redirect(route('my-wallet'));
    }

<<<<<<< HEAD
    /** POST /wallet/income: the shop owner receives the delivered orders of their shop paid online. */
    public function collect(): void
    {
        Auth::requireRole('shop_owner');
        Csrf::check();
        $me = (int) Auth::id();
        $orders = $this->incomeOrders($me);
        if (!$orders) {
            $this->fail('There is no money to receive.');
        }
        $total = $this->addAll($me, 'order_income', $orders);
        flash('success', sprintf('%s received from %d delivered order%s.', money($total), count($orders), count($orders) === 1 ? '' : 's'));
        $this->redirect(route('my-wallet'));
    }

=======
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    /** POST /wallet/ads/{id}/pay: an approved, unpaid ad of mine is paid with the wallet. */
    public function payAd(string $id): void
    {
        Auth::requireRole('advertiser', 'shop_owner');
        Csrf::check();
        $me = (int) Auth::id();
        $ads = new AdController();
        $ads->refreshStatuses();
        $stmt = $this->db->prepare('SELECT id, title, total_price, status, payment_status FROM ads WHERE id = :id AND advertiser_id = :me');
        $stmt->execute(['id' => (int) $id, 'me' => $me]);
        $ad = $stmt->fetch() ?: abort(404, 'This ad does not exist.');
        if ($ad['status'] !== 'approved' || $ad['payment_status'] !== 'unpaid') {
            $this->fail('The ad "' . $ad['title'] . '" cannot be paid: only an approved ad that is not paid yet can be.');
        }
        $price = (float) $ad['total_price'];
        $ref = 'SIM-' . strtoupper(bin2hex(random_bytes(4)));
        $this->db->beginTransaction();
        if ($this->move($me, 'ad_payment', -$price, null, (int) $ad['id'], $ref) === null) {
            $this->db->rollBack();
            $this->fail(sprintf('Not enough money: the ad "%s" costs %s and your wallet has %s. Top up first.',
                $ad['title'], money($price), money($this->balanceOf($me))));
        }
        // The same UPDATE as Karim's pay(): a second click cannot pay twice.
        $stmt = $this->db->prepare("UPDATE ads SET payment_status = 'paid', payment_method = 'wallet', payment_ref = :ref, paid_at = NOW()
            WHERE id = :id AND advertiser_id = :me AND status = 'approved' AND payment_status = 'unpaid'");
        $stmt->execute(['ref' => $ref, 'id' => (int) $ad['id'], 'me' => $me]);
        if ($stmt->rowCount() !== 1) {
            $this->db->rollBack();
            $this->fail('The ad "' . $ad['title'] . '" changed meanwhile: nothing was paid.');
        }
        $this->db->commit();
        $ads->refreshStatuses(); // paid + today in its dates -> active at once, as after Karim's payment
        flash('success', sprintf('The ad "%s" is paid with your wallet: %s (reference %s).', $ad['title'], money($price), $ref));
        $this->redirect(route('my-wallet'));
    }

    // =================================================================================================
    // FOR THE OTHER PAGES
    // =================================================================================================

<<<<<<< HEAD
=======
    /** The scheduler locks the subscription and advances its due date in this same transaction. */
    public function chargePlan(int $owner, float $price, string $reference): bool
    {
        if (!$this->db->inTransaction() || $price <= 0) {
            throw new LogicException('A renewal requires a transaction and a positive price.');
        }
        return $this->move($owner, 'plan_renewal', -$price, null, null, $reference) !== null;
    }

>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    /**
     * S5 Karim - The creation fee of an ad (OwnerAdController::save()): takes $fee out of the wallet, kind 'ad_fee'.
     * Call it inside the caller's transaction (same PDO connection), so the ad and its fee are saved together.
     * Returns the new balance, or null when the wallet has not enough money (nothing is taken).
     * The UNIQUE (kind, ad_id) key stops the same ad from paying its fee twice.
     */
    public function chargeAdFee(int $userId, int $adId, float $fee, string $ref): ?float
    {
        return $this->move($userId, 'ad_fee', -$fee, null, $adId, $ref);
    }

    /** The balance of an account; 0 when it never used its wallet. */
    public function balanceOf(int $userId): float
    {
        $stmt = $this->db->prepare('SELECT balance FROM wallets WHERE user_id = :me');
        $stmt->execute(['me' => $userId]);
        return (float) ($stmt->fetchColumn() ?: 0);
    }

    // =================================================================================================
    // DATA ACCESS AND RULES
    // =================================================================================================

    /** @return array[] my last movements, newest first (kind, amount, balance_after, order_id, ad_id, reference...). */
    private function movementsOf(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM wallet_movements WHERE user_id = :me ORDER BY created_at DESC, id DESC LIMIT :limit');
        $stmt->bindValue('me', $userId, \PDO::PARAM_INT);
        $stmt->bindValue('limit', self::HISTORY, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array[] my orders that can be paid with the wallet: unpaid, not delivered, not cancelled. */
    private function payableOrders(int $me): array
    {
        $stmt = $this->db->prepare("SELECT o.id, o.total AS amount, o.status, o.placed_at, s.name AS shop_name
            FROM orders o JOIN shops s ON s.id = o.shop_id
            WHERE o.customer_id = :me AND o.payment_status = 'unpaid' AND o.status IN ('placed', 'preparing', 'ready')
            ORDER BY o.placed_at DESC");
        $stmt->execute(['me' => $me]);
        return $stmt->fetchAll();
    }

    /** @return array[] my cancelled orders paid with the wallet and not refunded yet (amount = what was paid). */
    private function refundableOrders(int $me): array
    {
        $stmt = $this->db->prepare("SELECT o.id, -m.amount AS amount
            FROM wallet_movements m JOIN orders o ON o.id = m.order_id
            WHERE m.user_id = :me AND m.kind = 'order_payment' AND o.status = 'cancelled'
              AND NOT EXISTS (SELECT 1 FROM wallet_movements r WHERE r.kind = 'order_refund' AND r.order_id = o.id)");
        $stmt->execute(['me' => $me]);
        return $stmt->fetchAll();
    }

<<<<<<< HEAD
    /** @return array[] the delivered orders of my shop paid online (wallet or card) and not received yet. */
    private function incomeOrders(int $me): array
    {
        $stmt = $this->db->prepare("SELECT o.id, o.total AS amount
            FROM orders o JOIN shops s ON s.id = o.shop_id
            WHERE s.owner_id = :me AND o.status = 'delivered' AND o.payment_status = 'paid'
              AND NOT EXISTS (SELECT 1 FROM wallet_movements r WHERE r.kind = 'order_income' AND r.order_id = o.id)");
        $stmt->execute(['me' => $me]);
        return $stmt->fetchAll();
    }

=======
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    /** @return array[] my approved ads not paid yet. */
    private function payableAds(int $me): array
    {
        if (!(new ProductController())->hasTable('ads')) {
            return [];
        }
        (new AdController())->refreshStatuses();
        $stmt = $this->db->prepare("SELECT id, title, total_price AS amount, starts_at, ends_at FROM ads
            WHERE advertiser_id = :me AND status = 'approved' AND payment_status = 'unpaid' ORDER BY starts_at");
        $stmt->execute(['me' => $me]);
        return $stmt->fetchAll();
    }

<<<<<<< HEAD
    /** Credits every order of the list in one transaction; the UNIQUE (kind, order_id) key stops a second credit. */
    private function addAll(int $me, string $kind, array $orders): float
=======
    /** Refunds cancelled orders in one transaction. UNIQUE (kind, order_id) prevents duplicate refunds. */
    private function refundOrders(int $me, array $orders): float
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    {
        $total = 0.0;
        $this->db->beginTransaction();
        try {
            foreach ($orders as $order) {
<<<<<<< HEAD
                $this->move($me, $kind, (float) $order['amount'], (int) $order['id'], null, null);
=======
                $this->move($me, 'order_refund', (float) $order['amount'], (int) $order['id'], null, null);
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
                $total += (float) $order['amount'];
            }
            $this->db->commit();
        } catch (\PDOException $ex) {
            $this->db->rollBack();
            if ($ex->getCode() !== '23000') { // 23000: already credited (another tab or a double click)
                throw $ex;
            }
            $this->fail('This money was already added to your wallet.');
        }
        return $total;
    }

    /**
     * Moves money in (+) or out (-) of a wallet and writes the history line; call it inside a transaction.
     * Returns the new balance, or null when it is refused: not enough money, or a top-up above MAX_BALANCE.
     * The check is inside the UPDATE itself, so two payments at the same time can never spend the same money.
     */
    private function move(int $userId, string $kind, float $amount, ?int $orderId, ?int $adId, ?string $ref): ?float
    {
        $this->db->prepare('INSERT IGNORE INTO wallets (user_id) VALUES (:me)')->execute(['me' => $userId]);
        if ($amount < 0) {
            $stmt = $this->db->prepare('UPDATE wallets SET balance = balance - :amount WHERE user_id = :me AND balance >= :needed');
            $stmt->execute(['amount' => -$amount, 'needed' => -$amount, 'me' => $userId]);
        } elseif ($kind === 'top_up') {
            $stmt = $this->db->prepare('UPDATE wallets SET balance = balance + :amount WHERE user_id = :me AND balance + :check <= :max');
            $stmt->execute(['amount' => $amount, 'check' => $amount, 'max' => self::MAX_BALANCE, 'me' => $userId]);
        } else {
            $stmt = $this->db->prepare('UPDATE wallets SET balance = balance + :amount WHERE user_id = :me');
            $stmt->execute(['amount' => $amount, 'me' => $userId]);
        }
        if ($stmt->rowCount() !== 1) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT balance FROM wallets WHERE user_id = :me');
        $stmt->execute(['me' => $userId]);
        $balance = (float) $stmt->fetchColumn();
        $stmt = $this->db->prepare('INSERT INTO wallet_movements (user_id, kind, amount, balance_after, order_id, ad_id, reference)
            VALUES (:me, :kind, :amount, :balance, :order_id, :ad_id, :ref)');
        $stmt->execute(['me' => $userId, 'kind' => $kind, 'amount' => $amount, 'balance' => $balance,
            'order_id' => $orderId, 'ad_id' => $adId, 'ref' => $ref]);
        return $balance;
    }

    /** Back to the wallet with the form errors and the typed values. */
    private function back(array $errors, array $old): never
    {
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = $old;
        $this->redirect(route('my-wallet'));
    }

    /** Back to the wallet with an error message. */
    private function fail(string $message): never
    {
        flash('error', $message);
        $this->redirect(route('my-wallet'));
    }
}
