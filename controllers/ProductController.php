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

    /** Folder of the product photos, next to index.php. Its files are never committed (uploads/products/.gitignore). */
    public const IMAGE_DIR = 'uploads/products';

    /** Most photos a product can have; the first one (position 0) is the main photo. */
    public const MAX_IMAGES = 5;

    /** Number of products in each row of suggestions at the bottom of a product page. */
    public const SUGGESTIONS = 8;

    /** Sort keys of the search page => ORDER BY (fixed strings, never the browser's text inside the SQL). */
    private const SORTS = [
        'newest' => 'p.created_at DESC, p.id DESC',
        'price_asc' => 'sale_price ASC, p.name ASC',
        'price_desc' => 'sale_price DESC, p.name ASC',
        'name' => 'p.name ASC, p.id ASC',
        'rating' => 'avg_rating DESC, review_count DESC, p.id DESC',
    ];

    public const SORT_LABELS = [
        'newest' => 'Nouveautés',
        'rating' => 'Meilleures notes',
        'price_asc' => 'Prix croissant',
        'price_desc' => 'Prix décroissant',
        'name' => 'Nom de A à Z',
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
        [$reviewSelect, $reviewJoin] = $this->extraSql();

        $count = $this->db->prepare('SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id ' . $shopJoin . $reviewJoin . $where);
        $count->execute($args);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($_GET['p'] ?? 1)), $pages);

        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name, ' . $shopSelect . ', ' . $reviewSelect . '
            FROM products p JOIN categories c ON c.id = p.category_id ' . $shopJoin . $reviewJoin . $where
            . ' ORDER BY ' . self::SORTS[$filters['sort']] . ' LIMIT :limit OFFSET :offset');
        foreach ($args as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * self::PER_PAGE, \PDO::PARAM_INT);
        $stmt->execute();

        $products = array_map([ProductModel::class, 'fromArray'], $stmt->fetchAll());
        $leader = null;
        $picks = [];
        $flashOffers = [];
        if ($page === 1 && !$filters['category'] && $filters['q'] === '' && $filters['max_price'] === '' && !$errors && $filters['sort'] === 'newest') {
            $promotions = new PromotionModel();
            $leader = $promotions->bestSellers()[0] ?? null;
            $flashOffers = array_slice($promotions->offers(), 0, 3);
            if ($leader) {
                // Same category as the bestseller, excluding the bestseller itself.
                $picks = $this->listing(' AND p.category_id = :cat AND p.id <> :leader',
                    ['cat' => $leader['category_id'], 'leader' => $leader['id']],
                    'avg_rating DESC, review_count DESC, p.created_at DESC, p.id DESC', 2);
            }
            foreach ($products as $candidate) {
                if (count($picks) === 2) break;
                if ($candidate->getId() !== (int) ($leader['id'] ?? 0) && !in_array($candidate, $picks)) {
                    $picks[] = $candidate;
                }
            }
        }

        $this->render('front/search', [
            'title' => 'Products | SKYDROP',
            'pageStyles' => ['css/products.css', 'css/catalogue.css', 'css/promotions.css'],
            'pageScripts' => ['js/products.js', 'js/promotions.js'],
            'products' => $products,
            'leader' => $leader,
            'picks' => $picks,
            'flashOffers' => $flashOffers,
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
        $reviews = new ProductReviewController();
        // Errors and typed values of a refused review form (kept in the session for one page).
        $reviewErrors = $_SESSION['review_errors'] ?? [];
        $reviewOld = $_SESSION['review_old'] ?? [];
        unset($_SESSION['review_errors'], $_SESSION['review_old']);
        $this->render('front/product', [
            'title' => $product->getName() . ' | SKYDROP',
            'pageStyles' => ['css/products.css'],
            'product' => $product,
            // Customer reviews: the list, the 5-to-1 star counts, the signed-in customer's own review (form state).
            'reviewsReady' => $this->hasTable('product_reviews'),
            'reviews' => $reviews->forProduct($product->getId()),
            'starCounts' => $reviews->starCounts($product->getId()),
            'myReview' => Auth::isAuthenticated() ? $reviews->ofUser($product->getId(), (int) Auth::id()) : null,
            'canReview' => Auth::hasRole('customer'),
            'isAdmin' => Auth::hasRole('admin'),
            'editing' => isset($_GET['edit']) || $reviewErrors !== [],
            'reviewErrors' => $reviewErrors,
            'reviewOld' => $reviewOld,
            'inStock' => $product->getStock() > 0,
            // The cart is Zamel's part: the button appears once it is merged, for customers only (the cart checks again).
            'canOrder' => has_route('cart-add') && Auth::hasRole('customer'),
            'cartReady' => has_route('cart-add'),
            'isGuest' => !Auth::isAuthenticated(),
            'shopLink' => has_route('shop'),
            // Photos (thumbnails + main photo), the "Message the shop" link, and the two rows of suggestions.
            'images' => $this->images($product->getId()),
            'canMessage' => has_route('message-new') && !Auth::hasRole('shop_owner', 'admin', 'advertiser'),
            'fromShop' => $this->moreFromShop($product),
            'similar' => $this->similar($product),
            'pageScripts' => ['js/products.js'],
        ]);
    }

    // =================================================================================================
    // FOR THE OTHER PARTS (keep these signatures)
    // =================================================================================================

    /** Any product by id, with its category name and shop name, whatever its status; null when it does not exist. */
    public function find(int $id): ?ProductModel
    {
        [$shopSelect, $shopJoin] = $this->shopSql();
        [$reviewSelect, $reviewJoin] = $this->extraSql();
        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name, ' . $shopSelect . ', ' . $reviewSelect . '
            FROM products p JOIN categories c ON c.id = p.category_id ' . $shopJoin . $reviewJoin . ' WHERE p.id = :id LIMIT 1');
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
        [$reviewSelect, $reviewJoin] = $this->extraSql();
        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name, ' . $shopSelect . ', ' . $reviewSelect . '
            FROM products p JOIN categories c ON c.id = p.category_id ' . $shopJoin . $reviewJoin . $where
            . ' ORDER BY p.created_at DESC, p.id DESC LIMIT :limit');
        foreach ($args as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([ProductModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** @return ProductImageModel[] the photos of a product, main photo first; empty when it has none. */
    public function images(int $productId): array
    {
        if (!$this->hasTable('product_images')) {
            return [];
        }
        $stmt = $this->db->prepare('SELECT * FROM product_images WHERE product_id = :product ORDER BY position ASC, id ASC');
        $stmt->execute(['product' => $productId]);
        return array_map([ProductImageModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** @return ProductModel[] other products in stock of the same shop ("More from this shop"), best rated first. */
    public function moreFromShop(ProductModel $product, int $limit = self::SUGGESTIONS): array
    {
        return $this->listing(' AND p.shop_id = :shop AND p.id <> :id',
            ['shop' => $product->getShopId(), 'id' => $product->getId()],
            'avg_rating DESC, p.created_at DESC, p.id DESC', $limit);
    }

    /** @return ProductModel[] products in stock of the same category in OTHER shops ("Products related to this item"). */
    public function similar(ProductModel $product, int $limit = self::SUGGESTIONS): array
    {
        return $this->listing(' AND p.category_id = :category AND p.shop_id <> :shop',
            ['category' => $product->getCategoryId(), 'shop' => $product->getShopId()],
            'avg_rating DESC, review_count DESC, p.created_at DESC', $limit);
    }

    /**
     * @return ProductModel[] every shown product of one shop (its shop page), out of stock included, by category then
     *                        name, with the rating and the main photo of the cards.
     */
    public function ofShop(int $shopId): array
    {
        [$shopSelect, $shopJoin] = $this->shopSql();
        [$extraSelect, $extraJoin] = $this->extraSql();
        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name, ' . $shopSelect . ', ' . $extraSelect . '
            FROM products p JOIN categories c ON c.id = p.category_id ' . $shopJoin . $extraJoin . '
            WHERE p.shop_id = :shop AND p.is_active = 1 ORDER BY c.name ASC, p.name ASC');
        $stmt->execute(['shop' => $shopId]);
        return array_map([ProductModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** @return array{avg: float, count: int} average and number of the visible reviews of all the products of a shop. */
    public function shopRating(int $shopId): array
    {
        if (!$this->hasTable('product_reviews')) {
            return ['avg' => 0.0, 'count' => 0];
        }
        $stmt = $this->db->prepare('SELECT COALESCE(AVG(r.rating), 0) AS avg_rating, COUNT(r.id) AS n
            FROM product_reviews r JOIN products p ON p.id = r.product_id
            WHERE p.shop_id = :shop AND p.is_active = 1 AND r.is_hidden = 0');
        $stmt->execute(['shop' => $shopId]);
        $row = $stmt->fetch();
        return ['avg' => (float) $row['avg_rating'], 'count' => (int) $row['n']];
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

    /**
     * The rating part of a product query: average and number of the VISIBLE reviews (LEFT JOIN, so a product without
     * review gets 0 and 0). Before the product_reviews table exists: 0 AS ..., so the "rating" sort still works.
     */
    public function reviewSql(): array
    {
        return $this->hasTable('product_reviews')
            ? ['COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.review_count, 0) AS review_count',
               ' LEFT JOIN (SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
                   FROM product_reviews WHERE is_hidden = 0 GROUP BY product_id) r ON r.product_id = p.id']
            : ['0 AS avg_rating, 0 AS review_count', ''];
    }

    /**
     * What a product card needs on top of the product: the rating (reviewSql) and the file of the main photo
     * (position 0, or the first one), NULL when the product has no photo or the photos table is not installed yet.
     */
    public function extraSql(): array
    {
        [$select, $join] = $this->reviewSql();
        $select .= $this->hasTable('product_images')
            ? ', (SELECT pi.file FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.position, pi.id LIMIT 1) AS main_image'
            : ', NULL AS main_image';
        if ($this->hasTable('product_promotions')) {
            $select .= ', ' . PromotionModel::PRICE . ' AS sale_price';
            $join .= PromotionModel::ACTIVE;
        } else {
            $select .= ', p.price AS sale_price';
        }
        return [$select, $join];
    }

    /** Products in stock of approved shops, with a fixed extra condition ($and, from this class only) and order. */
    private function listing(string $and, array $args, string $order, int $limit): array
    {
        [$where, $whereArgs] = $this->publicWhere(['q' => '', 'category' => '', 'max_price' => '']);
        [$shopSelect, $shopJoin] = $this->shopSql();
        [$extraSelect, $extraJoin] = $this->extraSql();
        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name, ' . $shopSelect . ', ' . $extraSelect . '
            FROM products p JOIN categories c ON c.id = p.category_id ' . $shopJoin . $extraJoin . $where . $and
            . ' ORDER BY ' . $order . ' LIMIT :limit');
        foreach ($whereArgs + $args as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([ProductModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** Category name -> Bootstrap icon, shown in the picture box of a product that has no photo. */
    public static function icon(string $category): string
    {
        $map = [
            'dair' => 'bi-cup-straw', 'milk' => 'bi-cup-straw', 'egg' => 'bi-egg', 'bak' => 'bi-basket2', 'bread' => 'bi-basket2',
            'drink' => 'bi-cup', 'water' => 'bi-droplet', 'fruit' => 'bi-basket3', 'veg' => 'bi-basket3', 'health' => 'bi-heart-pulse',
            'pharma' => 'bi-capsule', 'hygien' => 'bi-droplet-half', 'baby' => 'bi-balloon-heart', 'grocer' => 'bi-basket',
            'book' => 'bi-book', 'flower' => 'bi-flower1', 'tech' => 'bi-cpu',
        ];
        $name = strtolower($category);
        foreach ($map as $needle => $icon) {
            if (str_contains($name, $needle)) {
                return $icon;
            }
        }
        return 'bi-box-seam';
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
            $price = $this->hasTable('product_promotions') ? PromotionModel::PRICE : 'p.price';
            $sql .= " AND $price <= :max_price";
            $args['max_price'] = (string) $f['max_price'];
        }
        return [$sql, $args];
    }
}
