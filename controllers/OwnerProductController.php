<?php

/**
 * S3 Islem - Shop owner: the products of MY shop (list, add, edit, delete).
 * Auth::requireRole('shop_owner') is the first line of every action; every POST checks the CSRF token first.
 * The shop always comes from the server (ShopController::ofOwner(Auth::id()), Mili's part), never from the form,
 * and every UPDATE / DELETE joins shops and has "AND s.owner_id = :me": an owner can only change his own products.
 * Rules: only an APPROVED shop can have products; a shop cannot have more products than its plan's max_products.
 */
final class OwnerProductController extends Controller
{
    protected string $layout = 'owner';
    private \PDO $db;

    /** Upper bounds of the form (the database column limits), with the same messages as forms.js. */
    public const MAX_PRICE = 100000;
    public const MAX_STOCK = 100000;
    public const MIN_WEIGHT = 1;
    public const MAX_WEIGHT = 30000;

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    // =================================================================================================
    // PAGES
    // =================================================================================================

    /** GET /owner/products: my products with their category (JOIN categories), low stock highlighted. */
    public function index(): void
    {
        Auth::requireRole('shop_owner');
        $shop = $this->myShop();
        $products = [];
        $max = null;
        if ($shop !== null && $shop->getStatus() === 'approved') {
            $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name
                FROM products p JOIN categories c ON c.id = p.category_id
                WHERE p.shop_id = :shop ORDER BY p.name');
            $stmt->execute(['shop' => $shop->getId()]);
            $products = array_map([ProductModel::class, 'fromArray'], $stmt->fetchAll());
            $max = $this->maxProducts($shop->getId());
        }
        $this->render('owner/products', [
            'title' => 'My products | SKYDROP',
            'pageStyles' => ['css/products.css'],
            'state' => $this->shopState($shop),
            'shop' => $shop,
            'products' => $products,
            'maxProducts' => $max,
            'lowStock' => ProductController::LOW_STOCK,
            'shopPageReady' => has_route('owner-shop'),
        ]);
    }

    /** GET /owner/products/form: add (no id) or edit (?id=, only one of MY products) a product. */
    public function form(): void
    {
        Auth::requireRole('shop_owner');
        $shop = $this->approvedShopOrBack();
        $product = null;
        if (isset($_GET['id'])) {
            $product = $this->findMine((int) $_GET['id']) ?? abort(404);
        } else {
            $this->checkPlanLimit($shop->getId());
        }
        $this->render('owner/product-form', [
            'title' => ($product ? 'Edit ' . $product->getName() : 'Add a product') . ' | SKYDROP',
            'pageStyles' => ['css/products.css'],
            'product' => $product,
            'images' => $product ? (new ProductController())->images($product->getId()) : [],
            'maxImages' => ProductController::MAX_IMAGES,
            'imageTypes' => array_keys(ImageUpload::TYPES),
            'categories' => (new ProductController())->activeCategories(),
            'limits' => ['price' => self::MAX_PRICE, 'stock' => self::MAX_STOCK, 'weight_min' => self::MIN_WEIGHT, 'weight_max' => self::MAX_WEIGHT],
        ] + $this->formState());
    }

    /** POST /owner/products/form: validation (same messages as forms.js), the rules, then INSERT or UPDATE. */
    public function save(): void
    {
        Auth::requireRole('shop_owner');
        Csrf::check();
        $shop = $this->approvedShopOrBack();
        $id = (int) ($_POST['id'] ?? 0);
        $existing = $id > 0 ? ($this->findMine($id) ?? abort(404)) : null;
        if (!$existing) {
            $this->checkPlanLimit($shop->getId());
        }

        $v = (new Validator($_POST))
            ->required('name')->minLen('name', 3)->maxLen('name', 120)
            ->maxLen('description', 1000)
            ->required('category_id')
            ->required('price')->decimal('price')
            ->required('stock')->int('stock')
            ->required('weight_grams')->int('weight_grams');
        $errors = $v->errors();

        // Extra checks, in the same order and with the same sentences as forms.js (number, range, then pattern).
        if (!isset($errors['price']) && !preg_match('/^-?\d+(\.\d+)?$/', $v->get('price'))) {
            $errors['price'] = 'Must be a number.';
        }
        if (!isset($errors['price']) && ((float) $v->get('price') < 0.001 || (float) $v->get('price') > self::MAX_PRICE)) {
            $errors['price'] = 'Number out of range (0.001 to ' . self::MAX_PRICE . ').';
        }
        if (!isset($errors['price']) && !preg_match('/^\d+(\.\d{1,3})?$/', $v->get('price'))) {
            $errors['price'] = 'Write a price like 1.350 (at most 3 decimals).';
        }
        if (!isset($errors['stock']) && ((int) $v->get('stock') < 0 || (int) $v->get('stock') > self::MAX_STOCK)) {
            $errors['stock'] = 'Number out of range (0 to ' . self::MAX_STOCK . ').';
        }
        $weight = (int) $v->get('weight_grams');
        if (!isset($errors['weight_grams']) && ($weight < self::MIN_WEIGHT || $weight > self::MAX_WEIGHT)) {
            $errors['weight_grams'] = 'Number out of range (' . self::MIN_WEIGHT . ' to ' . self::MAX_WEIGHT . ').';
        }
        // The category must be one of the ACTIVE categories (allow-list read from the database).
        $activeIds = array_map(static fn (CategoryModel $c): string => (string) $c->getId(), (new ProductController())->activeCategories());
        if (!isset($errors['category_id']) && !in_array($v->get('category_id'), $activeIds, true)) {
            $errors['category_id'] = 'Choose an active category from the list.';
        }
        // Photos: every new file is checked (type from the content, size); at most MAX_IMAGES after the removals.
        // Only ids of THIS product's photos are kept from the form (allow-list), never another product's.
        $current = $existing ? (new ProductController())->images($existing->getId()) : [];
        $currentIds = array_map(static fn (ProductImageModel $i): int => $i->getId(), $current);
        $remove = array_values(array_intersect($currentIds, array_map('intval', (array) ($_POST['remove_photos'] ?? []))));
        $main = in_array((int) ($_POST['main_photo'] ?? 0), $currentIds, true) ? (int) $_POST['main_photo'] : 0;
        $newFiles = ImageUpload::many($_FILES['photos'] ?? null);
        foreach ($newFiles as $file) {
            if (($photoError = ImageUpload::error($file)) !== null) {
                $errors['photos'] = $photoError;
                break;
            }
        }
        if (!isset($errors['photos']) && count($current) - count($remove) + count($newFiles) > ProductController::MAX_IMAGES) {
            $errors['photos'] = 'A product has at most ' . ProductController::MAX_IMAGES . ' photos: remove some before adding others.';
        }
        if ($errors) {
            if (!isset($errors['photos']) && $newFiles) {
                $errors['photos'] = 'Choose your new photos again (the browser does not keep them after an error).';
            }
            $_SESSION['errors'] = $errors;
            $_SESSION['old'] = array_intersect_key($_POST, array_flip(['name', 'description', 'category_id', 'price', 'stock', 'weight_grams', 'is_active']));
            $this->redirect($existing ? route('owner-product-form', ['id' => $id]) : route('owner-product-form'));
        }

        $args = [
            'category' => (int) $v->get('category_id'),
            'name' => $v->get('name'),
            'description' => $v->get('description') !== '' ? $v->get('description') : null,
            'price' => $v->get('price'),
            'stock' => (int) $v->get('stock'),
            'weight' => $weight,
            'active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if ($existing) {
            // "AND s.owner_id = :me": the row is changed only if its shop is mine.
            $stmt = $this->db->prepare('UPDATE products p JOIN shops s ON s.id = p.shop_id
                SET p.category_id = :category, p.name = :name, p.description = :description, p.price = :price,
                    p.stock = :stock, p.weight_grams = :weight, p.is_active = :active
                WHERE p.id = :id AND s.owner_id = :me');
            $stmt->execute($args + ['id' => $id, 'me' => Auth::id()]);
            $this->savePhotos($id, $remove, $newFiles, $main);
            flash('success', $args['name'] . ' is saved.');
        } else {
            // shop_id comes from the server (my shop), never from the form.
            $stmt = $this->db->prepare('INSERT INTO products (shop_id, category_id, name, description, price, stock, weight_grams, is_active)
                VALUES (:shop, :category, :name, :description, :price, :stock, :weight, :active)');
            $stmt->execute($args + ['shop' => $shop->getId()]);
            $this->savePhotos((int) $this->db->lastInsertId(), [], $newFiles, 0);
            flash('success', $args['name'] . ' is added to your shop.');
        }
        $this->redirect(route('owner-products'));
    }

    /** POST /owner/products/{id}/delete: only one of MY products; a product already ordered is kept (hide it instead). */
    public function delete(string $id): void
    {
        Auth::requireRole('shop_owner');
        Csrf::check();
        $product = $this->findMine((int) $id) ?? abort(404);
        $images = (new ProductController())->images($product->getId());
        try {
            $stmt = $this->db->prepare('DELETE p FROM products p JOIN shops s ON s.id = p.shop_id WHERE p.id = :id AND s.owner_id = :me');
            $stmt->execute(['id' => $product->getId(), 'me' => Auth::id()]);
            // The photo rows went with the product (ON DELETE CASCADE): their files are not used any more.
            foreach ($images as $image) {
                ImageUpload::delete($image->getFile(), ProductController::IMAGE_DIR);
            }
            flash('success', $product->getName() . ' is deleted.');
        } catch (\PDOException $ex) {
            if ($ex->getCode() !== '23000') { // 23000 = a foreign key still points to this product (order lines)
                throw $ex;
            }
            flash('error', $product->getName() . ' is in orders, so it cannot be deleted. Untick "Shown in the shop" to hide it instead.');
        }
        $this->redirect(route('owner-products'));
    }

    // =================================================================================================
    // HELPERS
    // =================================================================================================

    /** My shop (Mili's part), whatever its status; null when I have none or the shops part is not merged yet. */
    private function myShop(): ?ShopModel
    {
        if (!class_exists('ShopController')) {
            return null;
        }
        return (new ShopController())->ofOwner((int) Auth::id());
    }

    /** What the list page says: missing-part | no-shop | pending | rejected | approved. */
    private function shopState(?ShopModel $shop): string
    {
        if (!class_exists('ShopController')) {
            return 'missing-part';
        }
        if ($shop === null) {
            return 'no-shop';
        }
        return in_array($shop->getStatus(), ['approved', 'pending', 'rejected'], true) ? $shop->getStatus() : 'pending';
    }

    /** My approved shop, or back to my products page with the reason (no form without an approved shop). */
    private function approvedShopOrBack(): ShopModel
    {
        $shop = $this->myShop();
        if ($shop === null || $shop->getStatus() !== 'approved') {
            flash('error', 'You need an approved shop to add or change products.');
            $this->redirect(route('owner-products'));
        }
        return $shop;
    }

    /** One product of MY shop (JOIN shops, AND s.owner_id = :me), with its category; null otherwise. */
    private function findMine(int $id): ?ProductModel
    {
        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name, s.name AS shop_name, s.status AS shop_status
            FROM products p
            JOIN categories c ON c.id = p.category_id
            JOIN shops s ON s.id = p.shop_id
            WHERE p.id = :id AND s.owner_id = :me LIMIT 1');
        $stmt->execute(['id' => $id, 'me' => Auth::id()]);
        $row = $stmt->fetch();
        return $row ? ProductModel::fromArray($row) : null;
    }

    /** max_products of my shop's plan (JOIN shops / shop_plans), or null when the plans are not installed. */
    private function maxProducts(int $shopId): ?int
    {
        if (!(new ProductController())->hasTable('shop_plans')) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT pl.max_products FROM shops s JOIN shop_plans pl ON pl.id = s.plan_id WHERE s.id = :shop');
        $stmt->execute(['shop' => $shopId]);
        $max = $stmt->fetchColumn();
        return $max === false ? null : (int) $max;
    }

    /** Rule: a shop cannot have more products than its plan allows. Back to the list with the reason when it is full. */
    private function checkPlanLimit(int $shopId): void
    {
        $max = $this->maxProducts($shopId);
        if ($max === null) {
            return;
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE shop_id = :shop');
        $stmt->execute(['shop' => $shopId]);
        $count = (int) $stmt->fetchColumn();
        if ($count >= $max) {
            flash('error', 'Your plan allows ' . $max . ' products and your shop already has ' . $count
                . '. Delete a product or choose a higher plan to add another one.');
            $this->redirect(route('owner-products'));
        }
    }

    /**
     * Photos of one of MY products (the caller checked it is mine): removes the ticked ones (rows and files), saves the
     * new CHECKED files after the others, then numbers them again 0, 1, 2... with the chosen main photo first.
     */
    private function savePhotos(int $productId, array $remove, array $newFiles, int $main): void
    {
        if (!(new ProductController())->hasTable('product_images')) {
            return;
        }
        $find = $this->db->prepare('SELECT file FROM product_images WHERE id = :id AND product_id = :product');
        $delete = $this->db->prepare('DELETE FROM product_images WHERE id = :id AND product_id = :product');
        foreach ($remove as $imageId) {
            $find->execute(['id' => $imageId, 'product' => $productId]);
            $file = $find->fetchColumn();
            $delete->execute(['id' => $imageId, 'product' => $productId]);
            if (is_string($file)) {
                ImageUpload::delete($file, ProductController::IMAGE_DIR);
            }
        }
        $insert = $this->db->prepare('INSERT INTO product_images (product_id, file, position) VALUES (:product, :file, 99)');
        foreach ($newFiles as $file) {
            $insert->execute(['product' => $productId, 'file' => ImageUpload::store($file, ProductController::IMAGE_DIR)]);
        }
        // New order: the chosen main photo, then the others in their current order (new ones last).
        $ids = array_map(static fn (ProductImageModel $i): int => $i->getId(), (new ProductController())->images($productId));
        if ($main > 0 && in_array($main, $ids, true)) {
            $ids = array_merge([$main], array_values(array_diff($ids, [$main])));
        }
        $order = $this->db->prepare('UPDATE product_images SET position = :position WHERE id = :id AND product_id = :product');
        foreach ($ids as $position => $imageId) {
            $order->execute(['position' => $position, 'id' => $imageId, 'product' => $productId]);
        }
    }

    /** Errors and typed values of the last failed POST (kept in the session for one page). */
    private function formState(): array
    {
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['errors'], $_SESSION['old']);
        return ['errors' => $errors, 'old' => $old];
    }
}
