<?php
// S1 Achref - Controller: coupon types (back office, admin only).
// Part 1: the CRUD functions (SQL with PDO, prepare + execute).
// Part 2: the pages called by the router (config/routes.php): list, form, save, delete.

class AdminCouponTypeController extends Controller
{
    // ============ Part 1: CRUD ============

    // Read: every type, with the number of coupons that use it (LEFT JOIN keeps the types without coupons).
    public function listTypes()
    {
        $sql = 'SELECT t.*, COUNT(c.id) AS coupon_count
                FROM coupon_types t
                LEFT JOIN coupons c ON c.type_id = t.id
                GROUP BY t.id
                ORDER BY t.name';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Read: one type, or false if it does not exist.
    public function getType($id)
    {
        $sql = 'SELECT * FROM coupon_types WHERE id = :id';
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
    public function addType($type)
    {
        $sql = 'INSERT INTO coupon_types (key_name, name, description, needs_value, is_active)
                VALUES (:key_name, :name, :description, :needs_value, :is_active)';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'key_name' => $type->getKeyName(),
                'name' => $type->getName(),
                'description' => $type->getDescription(),
                'needs_value' => $type->getNeedsValue(),
                'is_active' => $type->getIsActive(),
            ]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Update (the kind never changes: the coupons of this type rely on it)
    public function updateType($type, $id)
    {
        $sql = 'UPDATE coupon_types SET name = :name, description = :description, is_active = :is_active WHERE id = :id';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $id,
                'name' => $type->getName(),
                'description' => $type->getDescription(),
                'is_active' => $type->getIsActive(),
            ]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // Delete
    public function deleteType($id)
    {
        $sql = 'DELETE FROM coupon_types WHERE id = :id';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // How many coupons use this type (a type in use cannot be deleted).
    public function countCoupons($id)
    {
        $sql = 'SELECT COUNT(*) FROM coupons WHERE type_id = :id';
        $db = Database::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return (int) $query->fetchColumn();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // The 3 kinds of coupon the code understands, with their label.
    public function kinds()
    {
        return [
            'percent' => 'Percentage off',
            'fixed' => 'Fixed amount off',
            'free_delivery' => 'Free delivery',
        ];
    }

    // The kinds that have no type yet (there is one type per kind).
    public function freeKinds()
    {
        $free = [];
        $types = $this->listTypes();
        foreach ($this->kinds() as $key => $label) {
            $used = false;
            foreach ($types as $t) {
                if ($t['key_name'] == $key) {
                    $used = true;
                }
            }
            if (!$used) {
                $free[$key] = $label;
            }
        }
        return $free;
    }

    // ============ Part 2: pages ============

    // GET admin-coupon-types: the list.
    public function index()
    {
        Auth::requireRole('admin');
        // The variables used by the view, then the view itself
        $title = 'Coupon types | SKYDROP Admin';
        $types = $this->listTypes();
        $kinds = $this->kinds();
        $canAdd = count($this->freeKinds()) > 0;
        require VIEW_PATH . '/admin/coupon-types.php';
    }

    // GET admin-coupon-type-form: empty form (add) or filled form (?id=5, edit).
    public function form()
    {
        Auth::requireRole('admin');
        $id = 0;
        $form = ['key_name' => '', 'name' => '', 'description' => '', 'is_active' => 1];
        if (isset($_GET['id'])) {
            $id = (int) $_GET['id'];
            $form = $this->getType($id);
            if (!$form) {
                abort(404);
            }
        }
        $this->showForm($id, $form, []);
    }

    // POST admin-coupon-type-form: check the form, then add or update.
    public function save()
    {
        Auth::requireRole('admin');
        Csrf::check();

        $id = (int) $_POST['id'];
        $form = [
            'key_name' => isset($_POST['key_name']) ? $_POST['key_name'] : '',
            'name' => trim($_POST['name']),
            'description' => trim($_POST['description']),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if ($id > 0) {
            $old = $this->getType($id);
            if (!$old) {
                abort(404);
            }
            $form['key_name'] = $old['key_name']; // the kind is never read from the form when editing
        }

        // Validation (the same messages as the JavaScript checks of the form)
        $errors = [];
        if ($id == 0) {
            $free = $this->freeKinds();
            if ($form['key_name'] == '') {
                $errors['key_name'] = 'This field is required.';
            } elseif (!isset($free[$form['key_name']])) {
                $errors['key_name'] = 'A coupon type of this kind already exists.';
            }
        }
        if ($form['name'] == '') {
            $errors['name'] = 'This field is required.';
        } elseif (strlen($form['name']) < 3) {
            $errors['name'] = 'At least 3 characters.';
        } elseif (strlen($form['name']) > 60) {
            $errors['name'] = 'At most 60 characters.';
        }
        if (strlen($form['description']) > 255) {
            $errors['description'] = 'At most 255 characters.';
        }

        if (count($errors) > 0) {
            $this->showForm($id, $form, $errors); // show the form again with the errors and the typed values
            return;
        }

        // Free delivery coupons have no value, the other kinds need one.
        $needsValue = 1;
        if ($form['key_name'] == 'free_delivery') {
            $needsValue = 0;
        }
        $type = new CouponTypeModel($form['key_name'], $form['name'], $form['description'], $needsValue, $form['is_active']);

        if ($id > 0) {
            $this->updateType($type, $id);
            flash('success', 'The coupon type ' . $form['name'] . ' is saved.');
        } else {
            $this->addType($type);
            flash('success', 'The coupon type ' . $form['name'] . ' is added.');
        }
        $this->redirect(route('admin-coupon-types'));
    }

    // POST admin-coupon-type-delete
    public function delete($id)
    {
        Auth::requireRole('admin');
        Csrf::check();
        $type = $this->getType($id);
        if (!$type) {
            abort(404);
        }
        if ($this->countCoupons($id) > 0) {
            flash('error', 'The type ' . $type['name'] . ' is used by coupons, so it cannot be deleted. Deactivate it instead.');
        } else {
            $this->deleteType($id);
            flash('success', 'The coupon type ' . $type['name'] . ' is deleted.');
        }
        $this->redirect(route('admin-coupon-types'));
    }

    private function showForm($id, $form, $errors)
    {
        // The variables used by the view, then the view itself
        $pageTitle = 'Add a coupon type';
        if ($id > 0) {
            $pageTitle = 'Edit ' . $form['name'];
        }
        $title = $pageTitle . ' | SKYDROP Admin';
        $kinds = $this->kinds();
        $freeKinds = $this->freeKinds();
        require VIEW_PATH . '/admin/coupon-type-form.php';
    }
}
