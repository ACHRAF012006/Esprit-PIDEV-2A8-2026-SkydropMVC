<?php
// S1 Achref - Controller: coupons (back office, admin only).
// Part 1: the CRUD functions (SQL with PDO, prepare + execute).
// Part 2: the pages called by the router (config/routes.php): list, form, save, activate/deactivate, delete.

class AdminCouponController extends Controller
{
    // ============ Part 1: CRUD ============

    // Read: the coupons with their type (JOIN coupon_types) and their number of uses (LEFT JOIN coupon_uses).
    // $code and $status are the filters of the list (empty = no filter).
    public function listCoupons($code, $status)
    {
        $sql = 'SELECT c.*, t.name AS type_name, t.key_name AS type_key, COUNT(u.id) AS uses_count
                FROM coupons c
                JOIN coupon_types t ON t.id = c.type_id
                LEFT JOIN coupon_uses u ON u.coupon_id = c.id
                WHERE 1 = 1';
        $params = [];
        if ($code != '') {
            $sql .= ' AND c.code LIKE :code';
            $params['code'] = '%' . $code . '%';
        }
        if ($status == 'running') {
            $sql .= ' AND c.is_active = 1 AND c.starts_at <= CURDATE() AND c.ends_at >= CURDATE()';
        } elseif ($status == 'scheduled') {
            $sql .= ' AND c.is_active = 1 AND c.starts_at > CURDATE()';
        } elseif ($status == 'expired') {
            $sql .= ' AND c.ends_at < CURDATE()';
        } elseif ($status == 'inactive') {
            $sql .= ' AND c.is_active = 0';
        }
        $sql .= ' GROUP BY c.id ORDER BY c.ends_at DESC, c.code';

        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Read: one coupon with its type and its number of uses, or false if it does not exist.
    public function getCoupon($id)
    {
        $sql = 'SELECT c.*, t.name AS type_name, t.key_name AS type_key, COUNT(u.id) AS uses_count
                FROM coupons c
                JOIN coupon_types t ON t.id = c.type_id
                LEFT JOIN coupon_uses u ON u.coupon_id = c.id
                WHERE c.id = :id
                GROUP BY c.id';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Create
    public function addCoupon($coupon)
    {
        $sql = 'INSERT INTO coupons (code, type_id, value, min_order, starts_at, ends_at, max_uses, per_user_limit, is_active, created_by)
                VALUES (:code, :type_id, :value, :min_order, :starts_at, :ends_at, :max_uses, :per_user_limit, :is_active, :created_by)';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'code' => $coupon->getCode(),
                'type_id' => $coupon->getTypeId(),
                'value' => $coupon->getValue(),
                'min_order' => $coupon->getMinOrder(),
                'starts_at' => $coupon->getStartsAt(),
                'ends_at' => $coupon->getEndsAt(),
                'max_uses' => $coupon->getMaxUses(),
                'per_user_limit' => $coupon->getPerUserLimit(),
                'is_active' => $coupon->getIsActive(),
                'created_by' => $coupon->getCreatedBy(),
            ]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Update
    public function updateCoupon($coupon, $id)
    {
        $sql = 'UPDATE coupons SET code = :code, type_id = :type_id, value = :value, min_order = :min_order,
                    starts_at = :starts_at, ends_at = :ends_at, max_uses = :max_uses,
                    per_user_limit = :per_user_limit, is_active = :is_active
                WHERE id = :id';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $id,
                'code' => $coupon->getCode(),
                'type_id' => $coupon->getTypeId(),
                'value' => $coupon->getValue(),
                'min_order' => $coupon->getMinOrder(),
                'starts_at' => $coupon->getStartsAt(),
                'ends_at' => $coupon->getEndsAt(),
                'max_uses' => $coupon->getMaxUses(),
                'per_user_limit' => $coupon->getPerUserLimit(),
                'is_active' => $coupon->getIsActive(),
            ]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Update only the status: 1 = active, 0 = deactivated.
    public function setActive($id, $active)
    {
        $sql = 'UPDATE coupons SET is_active = :is_active WHERE id = :id';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id, 'is_active' => $active]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Delete
    public function deleteCoupon($id)
    {
        $sql = 'DELETE FROM coupons WHERE id = :id';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Is this code already used by another coupon? ($id = the coupon being edited, 0 for a new one)
    public function codeExists($code, $id)
    {
        $sql = 'SELECT COUNT(*) FROM coupons WHERE code = :code AND id <> :id';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['code' => $code, 'id' => $id]);
            return $query->fetchColumn() > 0;
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // The status filters of the list.
    public function statuses()
    {
        return [
            'running' => 'Running now',
            'scheduled' => 'Not started',
            'expired' => 'Expired',
            'inactive' => 'Deactivated',
        ];
    }

    // ============ Part 2: pages ============

    // GET admin-coupons: the list, with the filters ?q=CODE&status=expired
    public function index()
    {
        Auth::requireRole('admin');
        $code = '';
        if (isset($_GET['q'])) {
            $code = strtoupper(trim($_GET['q']));
        }
        $status = '';
        if (isset($_GET['status'])) {
            $status = $_GET['status'];
        }
        // The variables used by the view, then the view itself
        $title = 'Coupons | SKYDROP Admin';
        $coupons = $this->listCoupons($code, $status);
        $statuses = $this->statuses();
        $today = date('Y-m-d');
        require VIEW_PATH . '/admin/coupons.php';
    }

    public function draft()
    {
        Auth::requireRole('admin');
        Csrf::check();
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        $description = $_POST['description'] ?? '';
        if (!is_string($description) || trim($description) === '' || strlen($description) > 4000 || !preg_match('/^.{1,1000}$/usD', $description)) {
            http_response_code(422);
            echo json_encode(['error' => 'Enter a coupon description of up to 1,000 characters.']);
            return;
        }
        try {
            $types = (new AdminCouponTypeController())->listTypes();
            echo json_encode(GeminiCouponDraft::generate(trim($description), $types));
        } catch (RuntimeException $e) {
            http_response_code($e instanceof UnexpectedValueException ? 422 : 502);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    // GET admin-coupon-form: empty form (add) or filled form (?id=5, edit).
    public function form()
    {
        Auth::requireRole('admin');
        $id = 0;
        $usesCount = 0;
        $form = [
            'code' => '', 'type_id' => '', 'value' => '', 'min_order' => '',
            'starts_at' => date('Y-m-d'), 'ends_at' => '', 'max_uses' => '', 'per_user_limit' => '1', 'is_active' => 1,
        ];
        if (isset($_GET['id'])) {
            $id = (int) $_GET['id'];
            $form = $this->getCoupon($id);
            if (!$form) {
                abort(404);
            }
            $usesCount = $form['uses_count'];
            // Show 10.000 as 10 in the form
            if ($form['value'] !== null) {
                $form['value'] = (float) $form['value'];
            }
            $form['min_order'] = (float) $form['min_order'];
        }
        $this->showForm($id, $form, [], $usesCount);
    }

    // POST admin-coupon-form: check the form, then add or update.
    public function save()
    {
        Auth::requireRole('admin');
        Csrf::check();

        $id = (int) $_POST['id'];
        $usesCount = 0;
        if ($id > 0) {
            $old = $this->getCoupon($id);
            if (!$old) {
                abort(404);
            }
            $usesCount = $old['uses_count'];
        }

        // The typed values (shown again in the form if there is an error)
        $form = [
            'code' => strtoupper(trim($_POST['code'])),
            'type_id' => $_POST['type_id'],
            'value' => isset($_POST['value']) ? trim($_POST['value']) : '',
            'min_order' => trim($_POST['min_order']),
            'starts_at' => $_POST['starts_at'],
            'ends_at' => $_POST['ends_at'],
            'max_uses' => trim($_POST['max_uses']),
            'per_user_limit' => trim($_POST['per_user_limit']),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];

        // ---- Validation (the same messages as the JavaScript checks of the form) ----
        $errors = [];

        // Code: 3 to 20 letters or digits, unique
        if ($form['code'] == '') {
            $errors['code'] = 'This field is required.';
        } elseif (strlen($form['code']) < 3 || strlen($form['code']) > 20 || !ctype_alnum($form['code'])) {
            $errors['code'] = 'Use 3 to 20 letters or digits, no spaces.';
        } elseif ($this->codeExists($form['code'], $id)) {
            $errors['code'] = 'Another coupon already uses this code.';
        }

        // Type: must exist. Its kind is read from the database, never from the form.
        $type = false;
        if ($form['type_id'] == '') {
            $errors['type_id'] = 'This field is required.';
        } else {
            $typeController = new AdminCouponTypeController();
            $type = $typeController->getType((int) $form['type_id']);
            if (!$type) {
                $errors['type_id'] = 'Invalid choice.';
            }
        }

        // Value: depends on the kind of the type
        $value = null;
        if ($type && $type['needs_value'] == 1) {
            if ($form['value'] == '') {
                $errors['value'] = 'This field is required.';
            } elseif (!is_numeric($form['value'])) {
                $errors['value'] = 'Must be a number.';
            } elseif ($type['key_name'] == 'percent' && ($form['value'] < 1 || $form['value'] > 100)) {
                $errors['value'] = 'Number out of range (1 to 100).';
            } elseif ($type['key_name'] == 'fixed' && $form['value'] <= 0) {
                $errors['value'] = 'Number out of range.';
            } else {
                $value = (float) $form['value'];
            }
        }

        // Minimum order: empty or a number >= 0
        $minOrder = 0;
        if ($form['min_order'] != '') {
            if (!is_numeric($form['min_order'])) {
                $errors['min_order'] = 'Must be a number.';
            } elseif ($form['min_order'] < 0) {
                $errors['min_order'] = 'Number out of range.';
            } else {
                $minOrder = (float) $form['min_order'];
            }
        }

        // Dates: required, real dates, the end on or after the start
        if ($form['starts_at'] == '') {
            $errors['starts_at'] = 'This field is required.';
        } elseif (!$this->isDate($form['starts_at'])) {
            $errors['starts_at'] = 'Write a date, for example 2026-12-01.';
        }
        if ($form['ends_at'] == '') {
            $errors['ends_at'] = 'This field is required.';
        } elseif (!$this->isDate($form['ends_at'])) {
            $errors['ends_at'] = 'Write a date, for example 2026-12-31.';
        } elseif (!isset($errors['starts_at']) && $form['ends_at'] < $form['starts_at']) {
            $errors['ends_at'] = 'The end must be on or after the start.';
        }

        // Limits: empty (no limit) or a whole number >= 1
        $maxUses = null;
        if ($form['max_uses'] != '') {
            if (!ctype_digit($form['max_uses'])) {
                $errors['max_uses'] = 'Must be a whole number.';
            } elseif ($form['max_uses'] < 1) {
                $errors['max_uses'] = 'Number out of range.';
            } elseif ($form['max_uses'] < $usesCount) {
                $errors['max_uses'] = 'This coupon was already used ' . $usesCount . ' times: the limit cannot be lower.';
            } else {
                $maxUses = (int) $form['max_uses'];
            }
        }
        $perUserLimit = null;
        if ($form['per_user_limit'] != '') {
            if (!ctype_digit($form['per_user_limit'])) {
                $errors['per_user_limit'] = 'Must be a whole number.';
            } elseif ($form['per_user_limit'] < 1) {
                $errors['per_user_limit'] = 'Number out of range.';
            } else {
                $perUserLimit = (int) $form['per_user_limit'];
            }
        }

        if (count($errors) > 0) {
            $this->showForm($id, $form, $errors, $usesCount); // show the form again with the errors and the typed values
            return;
        }

        // ---- Save ----
        $coupon = new CouponModel($form['code'], $type['id'], $value, $minOrder, $form['starts_at'], $form['ends_at'],
            $maxUses, $perUserLimit, $form['is_active']);
        if ($id > 0) {
            $this->updateCoupon($coupon, $id);
            flash('success', 'The coupon ' . $form['code'] . ' is saved.');
        } else {
            $coupon->setCreatedBy(Auth::id());
            $this->addCoupon($coupon);
            flash('success', 'The coupon ' . $form['code'] . ' is added.');
        }
        $this->redirect(route('admin-coupons'));
    }

    // POST admin-coupon-toggle: activate or deactivate (a deactivated coupon is refused at checkout).
    public function toggle($id)
    {
        Auth::requireRole('admin');
        Csrf::check();
        $coupon = $this->getCoupon($id);
        if (!$coupon) {
            abort(404);
        }
        if ($coupon['is_active'] == 1) {
            $this->setActive($id, 0);
            flash('success', 'The coupon ' . $coupon['code'] . ' is deactivated.');
        } else {
            $this->setActive($id, 1);
            flash('success', 'The coupon ' . $coupon['code'] . ' is activated.');
        }
        $this->redirect(route('admin-coupons'));
    }

    // POST admin-coupon-delete: a coupon already used cannot be deleted (its uses are the history of the orders).
    public function delete($id)
    {
        Auth::requireRole('admin');
        Csrf::check();
        $coupon = $this->getCoupon($id);
        if (!$coupon) {
            abort(404);
        }
        if ($coupon['uses_count'] > 0) {
            flash('error', 'The coupon ' . $coupon['code'] . ' was already used, so it cannot be deleted. Deactivate it instead.');
        } else {
            $this->deleteCoupon($id);
            flash('success', 'The coupon ' . $coupon['code'] . ' is deleted.');
        }
        $this->redirect(route('admin-coupons'));
    }

    // A real date written as YYYY-MM-DD (what the date field of the form sends).
    private function isDate($date)
    {
        return strlen($date) == 10 && date('Y-m-d', strtotime($date)) == $date;
    }

    private function showForm($id, $form, $errors, $usesCount)
    {
        // The variables used by the view, then the view itself
        $pageTitle = 'Add a coupon';
        if ($id > 0) {
            $pageTitle = 'Edit ' . $form['code'];
        }
        $title = $pageTitle . ' | SKYDROP Admin';
        $typeController = new AdminCouponTypeController();
        $types = $typeController->listTypes();
        $pageScripts = ['js/coupons.js'];
        require VIEW_PATH . '/admin/coupon-form.php';
    }
}
