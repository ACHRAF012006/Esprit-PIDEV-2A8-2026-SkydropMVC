<?php

/**
 * S3 Islem - Products in the front office: the search page and one product's page.
 * All the SQL of the front pages is here, in prepared statements with named parameters; ProductModel only holds the
 * data; the views only display. Other parts read a product with (new ProductController())->find($id) and change its
 * stock with ->changeStock($id, $delta) (the orders part takes the stock at checkout and gives it back on cancel).
 *
 * Front-office rule: a product is listed only when it is active, has stock and belongs to an APPROVED shop.
 * The shops table is Mili's part: until it is merged, shopSql() gives "Shop #id" and no shop condition.
 */
final class ProductController extends Controller
{
    private \PDO $db;

    public const PER_PAGE = 12;

    /** A stock at or under this number is "low" in the owner's list. */
    public const LOW_STOCK = 5;

    /** Sort keys of the search page => ORDER BY (fixed strings, never the browser's text inside the SQL). */
    private const SORTS = [
        'newest' => 'p.created_at DESC, p.id DESC',
        'price_asc' => 'p.price ASC, p.name ASC',
        'price_desc' => 'p.price DESC, p.name ASC',
        'name' => 'p.name ASC, p.id ASC',
    ];

    public const SORT_LABELS = [
        'newest' => 'Newest first',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'name' => 'Name: A to Z',
    ];

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    // =================================================================================================
    // PAGES
    // =================================================================================================

    /** GET /search: active products with stock of approved shops, filters q, category, max price, sort, 12 per page. */
    public function search(): void
    {
        // The search form is a GET form: it is validated like any other form, with the same messages as forms.js.
        $v = (new Validator($_GET))->maxLen('q', 80)->decimal('max_price', 0.001);
        $errors = $v->errors();
        $categories = $this->activeCategories();
        $categoryIds = array_map(static fn (CategoryModel $c): string => (string) $c->getId(), $categories);
        $v->in('category', $categoryIds); // allow-list: only the id of an active category
        $errors += $v->errors();
        $sort = (string) ($_GET['sort'] ?? 'newest');

        $filters = [
            'q' => isset($errors['q']) ? '' : $v->get('q'),
            'category' => isset($errors['category']) ? '' : $v->get('category'),
            'max_price' => isset($errors['max_price']) ? '' : $v->get('max_price'),
            'sort' => isset(self::SORTS[$sort]) ? $sort : 'newest',
        ];
        [$where, $args] = $this->publicWhere($filters);
        [$shopSelect, $shopJoin] = $this->shopSql();

        $count = $this->db->prepare('SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id ' . $shopJoin . $where);
        $count->execute($args);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($_GET['p'] ?? 1)), $pages);

        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name, ' . $shopSelect . '
            FROM products p JOIN categories c ON c.id = p.category_id ' . $shopJoin . $where
            . ' ORDER BY ' . self::SORTS[$filters['sort']] . ' LIMIT :limit OFFSET :offset');
        foreach ($args as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->execute();

        $this->render('front/search', [
            'title' => 'Products | SKYDROP',
            'pageStyles' => ['css/products.css'],
            'products' => array_map([ProductModel::class, 'fromArray'], $stmt->fetchAll()),
            'categories' => $categories,
            'sorts' => self::SORT_LABELS,
            'filters' => $filters,
            'typed' => ['q' => $v->get('q'), 'max_price' => $v->get('max_price')],
            'errors' => $errors,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    /** GET /products/{id}: one product with its category and shop. 404 when it is hidden or its shop is not approved. */
    public function product(string $id): void
    {
        $product = $this->find((int) $id);
        if ($product === null || !$product->isActive() || ($this->hasTable('shops') && $product->getShopStatus() !== 'approved')) {
            abort(404, 'This product does not exist or is not offered at the moment.');
        }
        $this->render('front/product', [
            'title' => $product->getName() . ' | SKYDROP',
            'pageStyles' => ['css/products.css'],
            'product' => $product,
            'inStock' => $product->getStock() > 0,
            // The cart is Zamel's part: the button appears once it is merged, for customers only (the cart checks again).
            'canOrder' => has_route('cart-add') && Auth::hasRole('customer'),
            'cartReady' => has_route('cart-add'),
            'isGuest' => !Auth::isAuthenticated(),
            'shopLink' => has_route('shop'),
        ]);
    }

    // =================================================================================================
    // FOR THE OTHER PARTS (keep these signatures)
    // =================================================================================================

    /** Any product by id, with its category name and shop name, whatever its status; null when it does not exist. */
    public function find(int $id): ?ProductModel
    {
        [$shopSelect, $shopJoin] = $this->shopSql();
        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name, ' . $shopSelect . '
            FROM products p JOIN categories c ON c.id = p.category_id ' . $shopJoin . ' WHERE p.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? ProductModel::fromArray($row) : null;
    }

    /**
     * Adds $delta to the stock (negative = taken out). Returns false, and changes nothing, when the product does not
     * exist or the stock would go below 0. The check is inside the UPDATE itself, so two orders at the same time
     * can never take the same last unit.
     */
    public function changeStock(int $productId, int $delta): bool
    {
        if ($delta === 0) {
            return $this->find($productId) !== null;
        }
        $stmt = $this->db->prepare('UPDATE products SET stock = stock + :delta WHERE id = :id AND stock + :check >= 0');
        $stmt->execute(['delta' => $delta, 'check' => $delta, 'id' => $productId]);
        return $stmt->rowCount() === 1;
    }

    /** @return ProductModel[] the newest products shown in the front office (home page block). */
    public function newest(int $limit = 6): array
    {
        [$where, $args] = $this->publicWhere(['q' => '', 'category' => '', 'max_price' => '']);
        [$shopSelect, $shopJoin] = $this->shopSql();
        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name, ' . $shopSelect . '
            FROM products p JOIN categories c ON c.id = p.category_id ' . $shopJoin . $where
            . ' ORDER BY p.created_at DESC, p.id DESC LIMIT :limit');
        foreach ($args as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([ProductModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** @return CategoryModel[] the active categories, by name (search filter and product form). */
    public function activeCategories(): array
    {
        $stmt = $this->db->prepare('SELECT * FROM categories WHERE is_active = :active ORDER BY name');
        $stmt->execute(['active' => 1]);
        return array_map([CategoryModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /**
     * The shop part of a product query: a JOIN on Mili's shops table once it exists, otherwise "Shop #id".
     * Returns [select columns, join clause]. Fixed strings only, never text from the browser.
     */
    public function shopSql(): array
    {
        return $this->hasTable('shops')
            ? ['s.name AS shop_name, s.status AS shop_status', 'JOIN shops s ON s.id = p.shop_id']
            : ["CONCAT('Shop #', p.shop_id) AS shop_name, '' AS shop_status", ''];
    }

    /** True when the table exists in the database (the tables of parts that are not merged yet are missing). */
    public function hasTable(string $table): bool
    {
        static $known = [];
        if (!isset($known[$table])) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t');
            $stmt->execute(['t' => $table]);
            $known[$table] = (int) $stmt->fetchColumn() > 0;
        }
        return $known[$table];
    }

    /** A price in TND with 3 decimals; money() of config/helpers.php once it is in main. */
    public static function price(float $amount): string
    {
        return function_exists('money') ? money($amount) : number_format($amount, 3, '.', ' ') . ' TND';
    }

    // =================================================================================================
    // HELPERS
    // =================================================================================================

    /** WHERE part of the front-office lists: active, in stock, approved shop, plus the filters. */
    private function publicWhere(array $f): array
    {
        $sql = ' WHERE p.is_active = 1 AND p.stock > 0';
        $args = [];
        if ($this->hasTable('shops')) {
            $sql .= ' AND s.status = :approved';
            $args['approved'] = 'approved';
        }
        if ($f['q'] !== '') {
            $sql .= ' AND (p.name LIKE :q1 OR p.description LIKE :q2)';
            $args['q1'] = $args['q2'] = '%' . $f['q'] . '%';
        }
        if ($f['category'] !== '') {
            $sql .= ' AND p.category_id = :category';
            $args['category'] = (int) $f['category'];
        }
        if ($f['max_price'] !== '') {
            $sql .= ' AND p.price <= :max_price';
            $args['max_price'] = (string) $f['max_price'];
        }
        return [$sql, $args];
    }
}
