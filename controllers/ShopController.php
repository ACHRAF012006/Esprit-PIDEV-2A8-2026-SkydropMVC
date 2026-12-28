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

<<<<<<< HEAD
    /**
     * Columns of a shop with its plan (JOIN shop_plans) and today's hours (LEFT JOIN shop_hours on today's day:
     * no row = closed today). "Open now" is computed by MySQL; closes_at is always after opens_at (owner form rule
     * and CHECK of the table), so a simple comparison is enough. WEEKDAY() + 1: 1 = Monday ... 7 = Sunday.
     */
    private const COLUMNS = 'SELECT s.*, p.name AS plan_name, p.rank_weight,
            WEEKDAY(CURDATE()) + 1 AS today, t.opens_at AS today_opens, t.closes_at AS today_closes,
            (t.shop_id IS NOT NULL AND CURTIME() >= t.opens_at AND CURTIME() < t.closes_at) AS open_now';
=======
    private const DEMO_ART = [
        'Bio Market La Marsa' => 'organic',
        'Epicerie Lac' => 'grocery',
        'Librairie du Lac' => 'books',
        'Pharmacie Carthage' => 'pharmacy',
        'Boulangerie Ennasr' => 'bakery',
        'Boulangerie Nour' => 'bakery',
        'Fleurs du Bardo' => 'flowers',
    ];

    /**
     * Columns of a shop with its plan (JOIN shop_plans) and today's hours (LEFT JOIN shop_hours on today's day:
     * no row = closed today). "Open now" is computed by MySQL; closes_at is always after opens_at (owner form rule
     * and CHECK of the table). The last 30 minutes before closing count as closing soon.
     * WEEKDAY() + 1: 1 = Monday ... 7 = Sunday.
     */
    private const COLUMNS = 'SELECT s.*, p.name AS plan_name, p.rank_weight,
            WEEKDAY(CURDATE()) + 1 AS today, t.opens_at AS today_opens, t.closes_at AS today_closes,
            (t.shop_id IS NOT NULL AND CURTIME() >= t.opens_at AND CURTIME() < t.closes_at) AS open_now,
            (CURTIME() >= t.opens_at AND TIME_TO_SEC(TIMEDIFF(t.closes_at, CURTIME())) BETWEEN 1 AND 1800) AS closing_soon';
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    private const FROM = '
        FROM shops s
        JOIN shop_plans p ON p.id = s.plan_id
        LEFT JOIN shop_hours t ON t.shop_id = s.id AND t.day = WEEKDAY(CURDATE()) + 1';
    public const SELECT = self::COLUMNS . self::FROM;

<<<<<<< HEAD
    /**
     * Distance in km between the customer (:lat1 = :lat2, :lng1) and the shop, along the Earth (haversine, radius
     * 6371 km). NULL when the shop has no position. Real prepared statements: each placeholder is used once.
     */
    private const DISTANCE = 'ROUND(6371 * 2 * ASIN(SQRT(
            POWER(SIN(RADIANS(s.lat - :lat1) / 2), 2)
            + COS(RADIANS(:lat2)) * COS(RADIANS(s.lat)) * POWER(SIN(RADIANS(s.lng - :lng1) / 2), 2)
        )), 1) AS distance_km';

=======
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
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
<<<<<<< HEAD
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

=======
        // Keep the saved address separate from the location used to sort the directory.
        $home = $default = null;
        if (Auth::hasRole('customer') && class_exists('AddressController')) {
            foreach ((new AddressController())->allOf((int) Auth::id()) as $address) {
                if ($address->isDefault()) {
                    $default = $address;
                }
                if (strcasecmp(trim($address->getLabel()), 'Home') === 0) {
                    $home = $address;
                }
            }
            $home ??= $default;
        }
        $nearDefault = $default !== null && ($_GET['near'] ?? '') === 'address';
        if ($nearDefault) {
            $near = ['lat' => $default->getLat(), 'lng' => $default->getLng()];
        }
        $shops = $this->findApprovedList(isset($errors['q']) ? '' : $q, $near, $home);
        $sort = ($_GET['sort'] ?? '') === 'smart' ? 'smart' : ($near ? 'nearest' : 'plan');
        $details = $this->directoryDetails($shops);
        if ($sort === 'smart') {
            usort($shops, static fn (ShopModel $a, ShopModel $b): int =>
                $details[$b->getId()]['score'] <=> $details[$a->getId()]['score']
                ?: strcasecmp($a->getName(), $b->getName()));
        }
        $parameters = ['q' => isset($errors['q']) ? '' : $q];
        if ($nearDefault) {
            $parameters['near'] = 'address';
        } elseif ($near) {
            $parameters += $near;
        }
        $images = [];
        foreach ($shops as $shop) {
            $images[$shop->getId()] = self::cardImages($shop);
        }
        $this->render('front/shops', [
            'title' => 'Shops | SKYDROP',
            'shops' => $shops,
            'images' => $images,
            'details' => $details,
            'sort' => $sort,
            'sortUrl' => route('shops', $parameters + ['sort' => $sort === 'smart' ? 'standard' : 'smart']),
            'q' => $q,
            'near' => $near,
            'nearDefault' => $nearDefault,
            'default' => $default,
            'home' => $home,
            'errors' => $errors,
            'pageStyles' => ['css/shops.css'],
            'pageScripts' => ['js/shops.js', 'lib/qrcode-generator-1.4.4.min.js', 'js/shop-tools.js'],
        ]);
    }

    /** Fetch each data set once. Joining reviews to orders would multiply the sales counts. */
    private function directoryDetails(array $shops): array
    {
        if (!$shops) {
            return [];
        }
        $args = [];
        foreach ($shops as $index => $shop) {
            $args['shop' . $index] = $shop->getId();
        }
        $ids = ':' . implode(', :', array_keys($args));
        $products = $ratings = $sales = [];
        $tables = new ProductController();
        if ($tables->hasTable('products')) {
            $stmt = $this->db->prepare("SELECT shop_id, name, price FROM products
                WHERE shop_id IN ($ids) AND is_active = 1 AND stock > 0 ORDER BY name");
            $stmt->execute($args);
            foreach ($stmt as $row) {
                $products[$row['shop_id']][] = $row;
            }
            if ($tables->hasTable('product_reviews')) {
                $stmt = $this->db->prepare("SELECT p.shop_id, AVG(r.rating) AS rating, COUNT(*) AS reviews
                    FROM product_reviews r JOIN products p ON p.id = r.product_id
                    WHERE p.shop_id IN ($ids) AND p.is_active = 1 AND r.is_hidden = 0 GROUP BY p.shop_id");
                $stmt->execute($args);
                foreach ($stmt as $row) {
                    $ratings[$row['shop_id']] = $row;
                }
            }
        }
        if ($tables->hasTable('orders')) {
            $stmt = $this->db->prepare("SELECT shop_id, COUNT(*) AS sales FROM orders
                WHERE shop_id IN ($ids) AND status = 'delivered' AND placed_at BETWEEN NOW() - INTERVAL 90 DAY AND NOW()
                GROUP BY shop_id");
            $stmt->execute($args);
            $sales = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        $details = [];
        foreach ($shops as $shop) {
            $id = $shop->getId();
            $km = $shop->getDistanceKm() ?? $shop->getHomeDistanceKm();
            $count = (int) ($sales[$id] ?? 0);
            $weight = max(0, $shop->getRankWeight());
            // Diminishing returns keep one high-volume shop or plan from dominating.
            $score = ($shop->isOpenNow() ? 25 : 0) + 25 * $weight / ($weight + 2)
                + 20 * $count / ($count + 5) + ($km === null ? 0 : 30 / (1 + $km / 5));
            $details[$id] = [
                'score' => $score,
                'products' => $products[$id] ?? [],
                'rating' => isset($ratings[$id]) ? number_format((float) $ratings[$id]['rating'], 1)
                    . ' / 5 (' . $ratings[$id]['reviews'] . ')' : 'No reviews yet',
                'distance' => $km === null ? 'No distance available' : number_format($km, 1) . ' km',
            ];
        }
        return $details;
    }

    /** The directory, public shop page and owner's preview share the same artwork. */
    public static function cardImages(?ShopModel $shop): array
    {
        $art = $shop ? (self::DEMO_ART[$shop->getName()] ?? null) : null;
        return [
            'cover' => self::cardImage($shop?->getCover(), $art, 'webp'),
            'logo' => self::cardImage($shop?->getLogo(), $art, 'svg'),
            'fallbackCover' => $art ? asset("img/shops/$art.webp") : null,
        ];
    }

    /** Use owner uploads when available, otherwise fall back to the demo shop's artwork. */
    private static function cardImage(?string $upload, ?string $art, string $extension): ?string
    {
        if ($upload) {
            $path = self::LOGO_DIR . '/' . basename($upload);
            if (is_file(ROOT_PATH . '/' . $path)) {
                return url($path);
            }
        }
        return $art ? asset("img/shops/$art.$extension") : null;
    }

>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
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
<<<<<<< HEAD
=======
            'images' => self::cardImages($shop),
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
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

<<<<<<< HEAD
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
=======
    // Haversine distance in km. Each origin needs distinct PDO placeholders, even for repeated latitudes.
    private static function distanceColumn(string $prefix, float $lat, float $lng, array &$args): string
    {
        $args[$prefix . 'lat1'] = $args[$prefix . 'lat2'] = $lat;
        $args[$prefix . 'lng'] = $lng;
        return ", ROUND(6371 * 2 * ASIN(SQRT(
            POWER(SIN(RADIANS(s.lat - :{$prefix}lat1) / 2), 2)
            + COS(RADIANS(:{$prefix}lat2)) * COS(RADIANS(s.lat)) * POWER(SIN(RADIANS(s.lng - :{$prefix}lng) / 2), 2)
        )), 1) AS {$prefix}distance_km";
    }

    /**
     * @param array{lat: float, lng: float}|null $near the position to sort from, or null to sort by plan
     * @return ShopModel[] approved shops: by plan weight (higher first) then name; with a position, the nearest first
     *                     (shops without a position at the end).
     */
    private function findApprovedList(string $search, ?array $near, ?AddressModel $home): array
    {
        $args = [];
        $sql = self::COLUMNS;
        $order = ' ORDER BY p.rank_weight DESC, s.name ASC';
        if ($home !== null) {
            $sql .= self::distanceColumn('home_', $home->getLat(), $home->getLng(), $args);
        }
        if ($near !== null) {
            $sql .= self::distanceColumn('', $near['lat'], $near['lng'], $args);
            $order = ' ORDER BY distance_km IS NULL, distance_km ASC, p.rank_weight DESC, s.name ASC';
        }
        $sql .= self::FROM . " WHERE s.status = 'approved'";
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
        if ($search !== '') {
            $sql .= ' AND s.name LIKE :q';
            $args['q'] = '%' . $search . '%';
        }
        $stmt = $this->db->prepare($sql . $order);
        $stmt->execute($args);
        return array_map([ShopModel::class, 'fromArray'], $stmt->fetchAll());
    }
}
