<?php

/**
 * S2 Mili - Shops in the front office: the list of approved shops (best plan first, or the nearest first) and one
 * shop's page with its hours of the week and its products (Islem's products table).
 * The SQL is here, in prepared statements; ShopModel only holds the data; the views only display.
 * Other parts read a shop with (new ShopController())->findApproved($id) or ->ofOwner($userId).
 */
final class ShopController extends Controller
{
    private \PDO $db;

    /** Folder of the shop logos (S2 Mili), next to index.php. Its files are never committed (uploads/shops/.gitignore). */
    public const LOGO_DIR = 'uploads/shops';

    /**
     * Columns of a shop with its plan (JOIN shop_plans) and today's hours (LEFT JOIN shop_hours on today's day:
     * no row = closed today). "Open now" is computed by MySQL; closes_at is always after opens_at (owner form rule
     * and CHECK of the table), so a simple comparison is enough. WEEKDAY() + 1: 1 = Monday ... 7 = Sunday.
     */
    private const COLUMNS = 'SELECT s.*, p.name AS plan_name, p.rank_weight,
            WEEKDAY(CURDATE()) + 1 AS today, t.opens_at AS today_opens, t.closes_at AS today_closes,
            (t.shop_id IS NOT NULL AND CURTIME() >= t.opens_at AND CURTIME() < t.closes_at) AS open_now';
    private const FROM = '
        FROM shops s
        JOIN shop_plans p ON p.id = s.plan_id
        LEFT JOIN shop_hours t ON t.shop_id = s.id AND t.day = WEEKDAY(CURDATE()) + 1';
    public const SELECT = self::COLUMNS . self::FROM;

    /**
     * Distance in km between the customer (:lat1 = :lat2, :lng1) and the shop, along the Earth (haversine, radius
     * 6371 km). NULL when the shop has no position. Real prepared statements: each placeholder is used once.
     */
    private const DISTANCE = 'ROUND(6371 * 2 * ASIN(SQRT(
            POWER(SIN(RADIANS(s.lat - :lat1) / 2), 2)
            + COS(RADIANS(:lat2)) * COS(RADIANS(s.lat)) * POWER(SIN(RADIANS(s.lng - :lng1) / 2), 2)
        )), 1) AS distance_km';

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    // =================================================================================================
    // PAGES
    // =================================================================================================

    /**
     * GET /shops: approved shops, higher plan weight first, then by name; optional search by name (?q=, at most 80).
     * "Shops near me" (assets/js/shops.js) adds the browser's position (?lat=&lng=): the list then shows the distance
     * of each shop and the nearest first. The position is checked here again: both numbers, in range, or none.
     */
    public function index(): void
    {
        $input = [];
        foreach (['q', 'lat', 'lng'] as $key) {
            $input[$key] = is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
        }
        $v = (new Validator($input))->maxLen('q', 80)->decimal('lat', -90, 90)->decimal('lng', -180, 180);
        $errors = $v->errors();
        $q = $v->get('q');
        $near = null;
        if (isset($errors['lat']) || isset($errors['lng']) || ($v->get('lat') === '') !== ($v->get('lng') === '')) {
            unset($errors['lat'], $errors['lng']);
            $errors['position'] = 'Your position could not be read. Try "Shops near me" again.';
        } elseif ($v->get('lat') !== '') {
            $near = ['lat' => (float) $v->get('lat'), 'lng' => (float) $v->get('lng')];
        }
        // A customer can also start from the position of their default address (S6 Hedi, AddressController), for
        // when the browser does not share its position.
        $home = null;
        if (Auth::hasRole('customer') && class_exists('AddressController')) {
            $home = (new AddressController())->defaultOf((int) Auth::id());
        }
        $this->render('front/shops', [
            'title' => 'Shops | SKYDROP',
            'shops' => $this->findApprovedList(isset($errors['q']) ? '' : $q, $near),
            'q' => $q,
            'near' => $near,
            'home' => $home,
            'errors' => $errors,
            'pageStyles' => ['css/shops.css'],
            'pageScripts' => ['js/shops.js'],
        ]);
    }

    /** GET /shops/{id}: one approved shop, 404 for a pending, rejected or unknown shop. */
    public function show(string $id): void
    {
        $shop = $this->findApproved((int) $id) ?? abort(404, 'This shop does not exist or is not open on SKYDROP yet.');
        // S3 Islem: the products come with their rating and main photo (product cards); the shop's own rating is the
        // average of the visible reviews of its products; customers (and visitors, sent to log in) can message it.
        $products = new ProductController();
        $this->render('front/shop', [
            'title' => $shop->getName() . ' | SKYDROP',
            'shop' => $shop,
            'hours' => $this->hoursOf($shop->getId()),
            'products' => $products->ofShop($shop->getId()),
            'shopRating' => $products->shopRating($shop->getId()),
            'canMessage' => has_route('message-new') && !Auth::hasRole('shop_owner', 'admin', 'advertiser'),
            'lowStock' => ProductController::LOW_STOCK,
            'activeMenu' => 'shops',
            'pageStyles' => ['css/shops.css', 'css/products.css'],
            'pageScripts' => ['js/shops.js'],
        ]);
    }

    // =================================================================================================
    // DATA ACCESS (also used by the other parts: keep these signatures)
    // =================================================================================================

    /** One approved shop with its plan, or null. */
    public function findApproved(int $id): ?ShopModel
    {
        $stmt = $this->db->prepare(self::SELECT . " WHERE s.id = :id AND s.status = 'approved' LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? ShopModel::fromArray($row) : null;
    }

    /** The shop of a shop owner, whatever its status, or null when they have none. */
    public function ofOwner(int $userId): ?ShopModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE s.owner_id = :owner LIMIT 1');
        $stmt->execute(['owner' => $userId]);
        $row = $stmt->fetch();
        return $row ? ShopModel::fromArray($row) : null;
    }

    /** @return array<int, ShopHourModel> the open days of a shop, keyed by day number (1 = Monday); a missing day is closed. */
    public function hoursOf(int $shopId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM shop_hours WHERE shop_id = :shop ORDER BY day');
        $stmt->execute(['shop' => $shopId]);
        $hours = [];
        foreach ($stmt->fetchAll() as $row) {
            $hour = ShopHourModel::fromArray($row);
            $hours[$hour->getDay()] = $hour;
        }
        return $hours;
    }

    /**
     * @return ProductModel[] the active products of a shop, by category then name, out of stock included (with a tag).
     * Reads Islem's products and categories tables (JOIN), fills her ProductModel; an empty list while that part
     * is not installed.
     */
    public function productsOf(int $shopId): array
    {
        if (!(new ProductController())->hasTable('products')) {
            return [];
        }
        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name, s.name AS shop_name, s.status AS shop_status
            FROM products p
            JOIN categories c ON c.id = p.category_id
            JOIN shops s ON s.id = p.shop_id
            WHERE p.shop_id = :shop AND p.is_active = :active
            ORDER BY c.name ASC, p.name ASC');
        $stmt->execute(['shop' => $shopId, 'active' => 1]);
        return array_map([ProductModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** Removes a logo file from uploads/shops/ (after a new logo or a deleted shop). basename(): never leaves the folder. */
    public static function deleteLogo(?string $logo): void
    {
        $file = ROOT_PATH . '/' . self::LOGO_DIR . '/' . basename((string) $logo);
        if ($logo !== null && $logo !== '' && is_file($file)) {
            unlink($file);
        }
    }

    /**
     * @param array{lat: float, lng: float}|null $near the customer's position, or null
     * @return ShopModel[] approved shops: by plan weight (higher first) then name; with a position, the nearest first
     *                     (shops without a position at the end).
     */
    private function findApprovedList(string $search, ?array $near = null): array
    {
        $args = [];
        if ($near === null) {
            $sql = self::SELECT;
            $order = ' ORDER BY p.rank_weight DESC, s.name ASC';
        } else {
            $sql = self::COLUMNS . ', ' . self::DISTANCE . self::FROM;
            $order = ' ORDER BY distance_km IS NULL, distance_km ASC, p.rank_weight DESC, s.name ASC';
            $args += ['lat1' => $near['lat'], 'lat2' => $near['lat'], 'lng1' => $near['lng']];
        }
        $sql .= " WHERE s.status = 'approved'";
        if ($search !== '') {
            $sql .= ' AND s.name LIKE :q';
            $args['q'] = '%' . $search . '%';
        }
        $stmt = $this->db->prepare($sql . $order);
        $stmt->execute($args);
        return array_map([ShopModel::class, 'fromArray'], $stmt->fetchAll());
    }
}
