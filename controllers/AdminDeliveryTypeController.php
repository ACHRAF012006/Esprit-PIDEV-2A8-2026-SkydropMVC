<?php

/**
 * S6 Hedi - Administrator: delivery types (list, add, edit, delete).
 * Auth::requireRole('admin') is the first line of every action; every query is a prepared statement.
 * Rule: a type still used by a vehicle cannot be deleted (the admin deactivates it instead).
 */
final class AdminDeliveryTypeController extends Controller
{
    protected string $layout = 'admin';
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // =================================================================================================
    // PAGES
    // =================================================================================================

    /** The list of the delivery types, with the number of vehicles of each type. */
    public function index(): void
    {
        Auth::requireRole('admin');
        $stmt = $this->db->prepare('SELECT t.*, COUNT(v.id) AS vehicles FROM delivery_types t
            LEFT JOIN vehicles v ON v.type_id = t.id GROUP BY t.id ORDER BY t.name');
        $stmt->execute();
        $types = [];
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $type = DeliveryTypeModel::fromArray($row);
            $types[] = $type;
            $counts[$type->getId()] = (int) $row['vehicles'];
        }
        $this->render('admin/delivery-types', [
            'title' => 'Delivery types | SKYDROP Admin',
            'types' => $types,
            'counts' => $counts,
        ]);
    }

    /** The form: empty to add a type, filled to edit one (?id=). */
    public function form(): void
    {
        Auth::requireRole('admin');
        $type = null;
        if (isset($_GET['id'])) {
            $type = $this->find((int) $_GET['id']) ?? abort(404);
        }
        $this->render('admin/delivery-type-form', [
            'title' => ($type ? 'Edit ' . $type->getName() : 'Add a delivery type') . ' | SKYDROP Admin',
            'type' => $type,
            'kinds' => DeliveryTypeModel::KINDS,
        ] + $this->formState());
    }

    // =================================================================================================
    // ACTIONS (POST)
    // =================================================================================================

    /** Checks the form, then adds (no id) or updates (id) the type. */
    public function save(): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->find($id) ?? abort(404);
        }
        $back = $id > 0 ? route('admin-delivery-type-form', ['id' => $id]) : route('admin-delivery-type-form');

        // 1. The same checks as the JavaScript of the form (assets/js/forms.js), with the same messages.
        $v = (new Validator($_POST))
            ->required('name')->minLen('name', 3)->maxLen('name', 60)
            ->required('kind')->in('kind', array_keys(DeliveryTypeModel::KINDS))
            ->required('max_weight_grams')->int('max_weight_grams')
            ->required('max_distance_km')->decimal('max_distance_km')
            ->required('base_fee')->decimal('base_fee')
            ->required('fee_per_km')->decimal('fee_per_km');
        $errors = $v->errors();
        // 2. Rule: weights, distances and fees > 0.
        $this->range($errors, 'max_weight_grams', 1, 100000);
        $this->range($errors, 'max_distance_km', 0.01, 999);
        $this->range($errors, 'base_fee', 0.001, 999);
        $this->range($errors, 'fee_per_km', 0.001, 999);
        // 3. Rule: the name is unique.
        if (!isset($errors['name']) && $this->nameTaken($v->get('name'), $id)) {
            $errors['name'] = 'Another delivery type already uses this name.';
        }
        if ($errors) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old'] = array_intersect_key($_POST, array_flip(['name', 'kind', 'max_weight_grams', 'max_distance_km', 'base_fee', 'fee_per_km', 'is_active']));
            $this->redirect($back);
        }

        $args = [
            'name' => $v->get('name'),
            'kind' => $v->get('kind'),
            'weight' => (int) $v->get('max_weight_grams'),
            'distance' => (float) $v->get('max_distance_km'),
            'base_fee' => (float) $v->get('base_fee'),
            'fee_per_km' => (float) $v->get('fee_per_km'),
            'active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if ($id > 0) {
            $stmt = $this->db->prepare('UPDATE delivery_types SET name = :name, kind = :kind, max_weight_grams = :weight,
                max_distance_km = :distance, base_fee = :base_fee, fee_per_km = :fee_per_km, is_active = :active WHERE id = :id');
            $stmt->execute($args + ['id' => $id]);
            flash('success', $args['name'] . ' is saved.');
        } else {
            $stmt = $this->db->prepare('INSERT INTO delivery_types (name, kind, max_weight_grams, max_distance_km, base_fee, fee_per_km, is_active)
                VALUES (:name, :kind, :weight, :distance, :base_fee, :fee_per_km, :active)');
            $stmt->execute($args);
            flash('success', $args['name'] . ' is added.');
        }
        $this->redirect(route('admin-delivery-types'));
    }

    /** Rule: a type still used by a vehicle cannot be deleted. */
    public function delete(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $type = $this->find((int) $id) ?? abort(404);
        $used = $this->countVehicles($type->getId());
        if ($used > 0) {
            flash('error', $type->getName() . ' is used by ' . $used . ' vehicle(s), so it cannot be deleted. Deactivate it instead.');
        } else {
            $stmt = $this->db->prepare('DELETE FROM delivery_types WHERE id = :id');
            $stmt->execute(['id' => $type->getId()]);
            flash('success', $type->getName() . ' is deleted.');
        }
        $this->redirect(route('admin-delivery-types'));
    }

    // =================================================================================================
    // DATA ACCESS (also used by AdminVehicleController and DeliveryController)
    // =================================================================================================

    public function find(int $id): ?DeliveryTypeModel
    {
        $stmt = $this->db->prepare('SELECT * FROM delivery_types WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? DeliveryTypeModel::fromArray($row) : null;
    }

    /** @return DeliveryTypeModel[] every type, or only the active ones, by name. */
    public function all(bool $onlyActive = false): array
    {
        $stmt = $this->db->prepare('SELECT * FROM delivery_types' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY name');
        $stmt->execute();
        return array_map([DeliveryTypeModel::class, 'fromArray'], $stmt->fetchAll());
    }

    private function countVehicles(int $typeId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM vehicles WHERE type_id = :id');
        $stmt->execute(['id' => $typeId]);
        return (int) $stmt->fetchColumn();
    }

    private function nameTaken(string $name, int $exceptId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM delivery_types WHERE name = :name AND id <> :id LIMIT 1');
        $stmt->execute(['name' => $name, 'id' => $exceptId]);
        return (bool) $stmt->fetch();
    }

    /** A number between $min and $max, with the message of forms.js for data-min + data-max. */
    private function range(array &$errors, string $field, float $min, float $max): void
    {
        $value = (float) ($_POST[$field] ?? 0);
        if (!isset($errors[$field]) && ($value < $min || $value > $max)) {
            $errors[$field] = "Number out of range ($min to $max).";
        }
    }

    /** The errors and typed values of the last failed POST (shown once). */
    private function formState(): array
    {
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['errors'], $_SESSION['old']);
        return ['errors' => $errors, 'old' => $old];
    }
}