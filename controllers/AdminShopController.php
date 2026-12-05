<?php

/**
 * S2 Mili - Administrator: the shops. List with a status filter (JOIN shop_plans and users), one shop in detail,
 * approve, reject (a review note is required: the owner reads it on his page) and delete (refused while the shop
 * still has products or other records pointing to it).
 * requireRole('admin') is the first line of every action; every POST checks the CSRF token first.
 */
final class AdminShopController extends Controller
{
    protected string $layout = 'admin';
    private \PDO $db;

    /** A shop with its plan (JOIN shop_plans) and the username of its owner (JOIN users). */
    private const SELECT = 'SELECT s.*, p.name AS plan_name, p.rank_weight, u.username AS owner_username
        FROM shops s
        JOIN shop_plans p ON p.id = s.plan_id
        JOIN users u ON u.id = s.owner_id';

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    // =================================================================================================
    // PAGES
    // =================================================================================================

    /** GET /admin/shops: every shop, optionally one status (?status=pending|approved|rejected), newest first. */
    public function index(): void
    {
        Auth::requireRole('admin');
        $status = (string) ($_GET['status'] ?? '');
        $status = isset(ShopModel::STATUSES[$status]) ? $status : '';
        $sql = self::SELECT;
        $args = [];
        if ($status !== '') {
            $sql .= ' WHERE s.status = :status';
            $args['status'] = $status;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY s.created_at DESC, s.id DESC');
        $stmt->execute($args);
        $this->render('admin/shops', [
            'title' => 'Shops | SKYDROP Admin',
            'shops' => array_map([ShopModel::class, 'fromArray'], $stmt->fetchAll()),
            'status' => $status,
            'statuses' => ShopModel::STATUSES,
        ]);
    }

    /** GET /admin/shops/{id}: one shop, its owner and plan, and the approve / reject / delete forms. */
    public function show(string $id): void
    {
        Auth::requireRole('admin');
        $shop = $this->find((int) $id) ?? abort(404);
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['errors'], $_SESSION['old']);
        $this->render('admin/shop', [
            'title' => $shop->getName() . ' | SKYDROP Admin',
            'pageStyles' => ['css/products.css'], // cover photo preview (S3 Islem)
            'shop' => $shop,
            'hours' => (new ShopController())->hoursOf($shop->getId()),
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    // =================================================================================================
    // ACTIONS
    // =================================================================================================

    public function approve(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $shop = $this->find((int) $id) ?? abort(404);
        $stmt = $this->db->prepare("UPDATE shops SET status = 'approved', review_note = NULL WHERE id = :id");
        $stmt->execute(['id' => $shop->getId()]);
        flash('success', $shop->getName() . ' is approved: it appears in the shop list now.');
        $this->redirect(route('admin-shop', ['id' => $shop->getId()]));
    }

    /** Rejecting needs a review note (at most 255 characters, the column size), shown to the owner on his shop page. */
    public function reject(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $shop = $this->find((int) $id) ?? abort(404);
        $v = (new Validator($_POST))->required('review_note')->maxLen('review_note', 255);
        if ($v->fails()) {
            $_SESSION['errors'] = $v->errors();
            $_SESSION['old'] = ['review_note' => (string) ($_POST['review_note'] ?? '')];
            $this->redirect(route('admin-shop', ['id' => $shop->getId()]));
        }
        $stmt = $this->db->prepare("UPDATE shops SET status = 'rejected', review_note = :note WHERE id = :id");
        $stmt->execute(['note' => $v->get('review_note'), 'id' => $shop->getId()]);
        flash('success', $shop->getName() . ' is rejected. Its owner sees your note on his shop page.');
        $this->redirect(route('admin-shop', ['id' => $shop->getId()]));
    }

    public function delete(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $shop = $this->find((int) $id) ?? abort(404);
        $back = route('admin-shop', ['id' => $shop->getId()]);
        // A shop that still sells products is not deleted (products.shop_id points to it): reject it instead.
        $products = $this->countProducts($shop->getId());
        if ($products > 0) {
            flash('error', $shop->getName() . ' still has ' . $products . ' product' . ($products === 1 ? '' : 's')
                . ', so it cannot be deleted. Reject it instead: it is then hidden from customers.');
            $this->redirect($back);
        }
        try {
            $stmt = $this->db->prepare('DELETE FROM shops WHERE id = :id');
            $stmt->execute(['id' => $shop->getId()]);
        } catch (\PDOException $ex) {
            // 23000: another table still points to this shop (for example the orders, once they are merged).
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            flash('error', $shop->getName() . ' is still used by other records (orders...), so it cannot be deleted. Reject it instead.');
            $this->redirect($back);
        }
        ShopController::deleteLogo($shop->getLogo());
        ImageUpload::delete($shop->getCover(), ShopController::LOGO_DIR); // the cover photo (S3 Islem) goes with it
        flash('success', $shop->getName() . ' is deleted.');
        $this->redirect(route('admin-shops'));
    }

    // =================================================================================================
    // DATA ACCESS (also used by the admin overview tile views/admin/shop-approvals.php)
    // =================================================================================================

    /** Number of shops waiting for approval. */
    public function countPending(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM shops WHERE status = :status');
        $stmt->execute(['status' => 'pending']);
        return (int) $stmt->fetchColumn();
    }

    /** Number of products of a shop (Islem's products table; 0 while that part is not installed). */
    private function countProducts(int $shopId): int
    {
        if (!(new ProductController())->hasTable('products')) {
            return 0;
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE shop_id = :shop');
        $stmt->execute(['shop' => $shopId]);
        return (int) $stmt->fetchColumn();
    }

    private function find(int $id): ?ShopModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE s.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? ShopModel::fromArray($row) : null;
    }
}
