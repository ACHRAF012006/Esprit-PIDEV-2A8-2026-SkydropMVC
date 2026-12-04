<?php

/**
 * S3 Islem - Administrator: every product of every shop (JOIN categories and shops), with filters, hide / show and
 * delete. Auth::requireRole('admin') is the first line of every action; every POST checks the CSRF token first.
 */
final class AdminProductController extends Controller
{
    protected string $layout = 'admin';
    private \PDO $db;

    public const PER_PAGE = 20;

    /** Status filter => SQL condition (fixed strings, never the browser's text inside the SQL). */
    private const STATUSES = [
        'active' => 'p.is_active = 1',
        'hidden' => 'p.is_active = 0',
        'out' => 'p.stock = 0',
    ];

    public const STATUS_LABELS = ['active' => 'Shown', 'hidden' => 'Hidden', 'out' => 'Out of stock'];

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    /** GET /admin/products: filters q (name), category (allow-list), status (allow-list), 20 per page. */
    public function index(): void
    {
        Auth::requireRole('admin');
        $categories = $this->allCategories();
        $categoryIds = array_map(static fn (CategoryModel $c): string => (string) $c->getId(), $categories);
        $category = (string) ($_GET['category'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        $f = [
            'q' => trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 80)),
            'category' => in_array($category, $categoryIds, true) ? $category : '',
            'status' => isset(self::STATUSES[$status]) ? $status : '',
        ];

        $sql = ' WHERE 1 = 1';
        $args = [];
        if ($f['q'] !== '') {
            $sql .= ' AND p.name LIKE :q';
            $args['q'] = '%' . $f['q'] . '%';
        }
        if ($f['category'] !== '') {
            $sql .= ' AND p.category_id = :category';
            $args['category'] = (int) $f['category'];
        }
        if ($f['status'] !== '') {
            $sql .= ' AND ' . self::STATUSES[$f['status']];
        }
        $products = new ProductController();
        [$shopSelect, $shopJoin] = $products->shopSql();
        $from = ' FROM products p JOIN categories c ON c.id = p.category_id ' . $shopJoin . $sql;

        $count = $this->db->prepare('SELECT COUNT(*)' . $from);
        $count->execute($args);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($_GET['p'] ?? 1)), $pages);

        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name, ' . $shopSelect . $from
            . ' ORDER BY p.created_at DESC, p.id DESC LIMIT :limit OFFSET :offset');
        foreach ($args as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->execute();

        $this->render('admin/products', [
            'title' => 'Products | SKYDROP Admin',
            'pageStyles' => ['css/products.css'],
            'products' => array_map([ProductModel::class, 'fromArray'], $stmt->fetchAll()),
            'categories' => $categories,
            'statuses' => self::STATUS_LABELS,
            'filters' => $f,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    /** POST /admin/products/{id}/toggle: hide a product from the front office, or show it again. */
    public function toggle(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $product = (new ProductController())->find((int) $id) ?? abort(404);
        $stmt = $this->db->prepare('UPDATE products SET is_active = :active WHERE id = :id');
        $stmt->execute(['active' => $product->isActive() ? 0 : 1, 'id' => $product->getId()]);
        flash('success', $product->getName() . ($product->isActive() ? ' is hidden from the front office.' : ' is shown again in the front office.'));
        $this->redirect($this->backToList());
    }

    /** POST /admin/products/{id}/delete: a product already ordered is kept for the order history (hide it instead). */
    public function delete(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $product = (new ProductController())->find((int) $id) ?? abort(404);
        try {
            $stmt = $this->db->prepare('DELETE FROM products WHERE id = :id');
            $stmt->execute(['id' => $product->getId()]);
            flash('success', $product->getName() . ' is deleted.');
        } catch (\PDOException $ex) {
            if ($ex->getCode() !== '23000') { // 23000 = a foreign key still points to this product (order lines)
                throw $ex;
            }
            flash('error', $product->getName() . ' is in orders, so it cannot be deleted. Hide it instead.');
        }
        $this->redirect($this->backToList());
    }

    /** @return CategoryModel[] every category, active or not (filter of the list). */
    private function allCategories(): array
    {
        $stmt = $this->db->prepare('SELECT * FROM categories ORDER BY name');
        $stmt->execute();
        return array_map([CategoryModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** Back to the list with the same filters (only our own page, never an address sent by the browser). */
    private function backToList(): string
    {
        $keep = array_intersect_key($_POST, array_flip(['q', 'category', 'status', 'p']));
        $keep = array_filter(array_map(static fn ($v): string => is_string($v) ? mb_substr($v, 0, 80) : '', $keep), static fn ($v) => $v !== '');
        return route('admin-products', $keep);
    }
}
