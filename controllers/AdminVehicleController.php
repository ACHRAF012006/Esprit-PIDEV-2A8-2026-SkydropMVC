<?php

/**
 * S6 Hedi - Administrator: vehicles (list with a JOIN on delivery_types and filters, add, edit, status change, delete).
 * Auth::requireRole('admin') is the first line of every action; every query is a prepared statement.
 * Rules: code like D-01 and unique; battery 0 to 100; a busy vehicle cannot be deleted or sent to maintenance;
 * a vehicle of an inactive delivery type cannot be set idle.
 */
final class AdminVehicleController extends Controller
{
    protected string $layout = 'admin';
    private \PDO $db;

    /** The vehicle code: one capital letter, a dash, two digits (D-01, C-12). Same pattern in the form (JavaScript). */
    public const CODE_PATTERN = '^[A-Z]-[0-9]{2}$';
    public const CODE_MESSAGE = 'Use a capital letter, a dash and 2 digits, for example D-01.';

    /** The SELECT of the list: each vehicle with the name and kind of its delivery type (the JOIN). */
    private const SELECT = 'SELECT v.*, t.name AS type_name, t.kind
        FROM vehicles v JOIN delivery_types t ON t.id = v.type_id';

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // =================================================================================================
    // PAGES
    // =================================================================================================

    /** The list of the vehicles (JOIN delivery_types), filtered by type and by status. */
    public function index(): void
    {
        Auth::requireRole('admin');
        $types = (new AdminDeliveryTypeController())->all();
        // Each filter is checked against a fixed list: never the browser's text inside the SQL.
        $typeIds = array_map(static fn (DeliveryTypeModel $t): int => $t->getId(), $types);
        $typeId = (int) ($_GET['type'] ?? 0);
        $status = (string) ($_GET['status'] ?? '');
        $filters = [
            'type' => in_array($typeId, $typeIds, true) ? $typeId : 0,
            'status' => isset(VehicleModel::STATUSES[$status]) ? $status : '',
        ];

        $sql = self::SELECT . ' WHERE 1 = 1';
        $args = [];
        if ($filters['type'] > 0) {
            $sql .= ' AND v.type_id = :type';
            $args['type'] = $filters['type'];
        }
        if ($filters['status'] !== '') {
            $sql .= ' AND v.status = :status';
            $args['status'] = $filters['status'];
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY v.code');
        $stmt->execute($args);

        $this->render('admin/vehicles', [
            'title' => 'Vehicles | SKYDROP Admin',
            'vehicles' => array_map([VehicleModel::class, 'fromArray'], $stmt->fetchAll()),
            'types' => $types,
            'statuses' => VehicleModel::STATUSES,
            'filters' => $filters,
        ]);
    }

    /** The form: empty to add a vehicle, filled to edit one (?id=). */
    public function form(): void
    {
        Auth::requireRole('admin');
        $vehicle = null;
        if (isset($_GET['id'])) {
            $vehicle = $this->find((int) $_GET['id']) ?? abort(404);
        }
        $this->render('admin/vehicle-form', [
            'title' => ($vehicle ? 'Edit ' . $vehicle->getCode() : 'Add a vehicle') . ' | SKYDROP Admin',
            'vehicle' => $vehicle,
            'types' => (new AdminDeliveryTypeController())->all(),
            'pageStyles' => ['css/delivery.css'],
            'pageScripts' => ['js/delivery-maps.js'],
        ] + $this->formState());
    }

    // =================================================================================================
    // ACTIONS (POST)
    // =================================================================================================

    /** Checks the form, then adds (no id, status idle) or updates (id) the vehicle. */
    public function save(): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $id = (int) ($_POST['id'] ?? 0);
        $existing = $id > 0 ? ($this->find($id) ?? abort(404)) : null;
        $back = $existing ? route('admin-vehicle-form', ['id' => $id]) : route('admin-vehicle-form');

        // 1. The same checks as the JavaScript of the form (assets/js/forms.js), with the same messages.
        $v = (new Validator($_POST))
            ->required('type_id')
            ->required('code')
            ->required('battery_percent')->int('battery_percent')
            ->required('base_name')->minLen('base_name', 3)->maxLen('base_name', 60)
            ->required('base_lat')->decimal('base_lat')
            ->required('base_lng')->decimal('base_lng');
        $errors = $v->errors();
        $code = $v->get('code');
        if (!isset($errors['code']) && !preg_match('/' . self::CODE_PATTERN . '/', $code)) {
            $errors['code'] = self::CODE_MESSAGE;
        }
        // 2. Rule: battery 0 to 100; a position on the map.
        $this->range($errors, 'battery_percent', 0, 100);
        $this->range($errors, 'base_lat', -90, 90);
        $this->range($errors, 'base_lng', -180, 180);
        // 3. Rule: the code is unique.
        if (!isset($errors['code']) && $this->codeTaken($code, $id)) {
            $errors['code'] = 'Another vehicle already uses this code.';
        }
        // 4. The type must exist. Rule: a vehicle of an inactive type cannot be idle.
        $type = (new AdminDeliveryTypeController())->find((int) $v->get('type_id'));
        $status = $existing ? $existing->getStatus() : 'idle';
        if (!isset($errors['type_id']) && $type === null) {
            $errors['type_id'] = 'Invalid choice.';
        } elseif (!isset($errors['type_id']) && !$type->isActive() && $status === 'idle') {
            $errors['type_id'] = 'This delivery type is inactive: an idle vehicle needs an active type.';
        }
        if ($errors) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old'] = array_intersect_key($_POST, array_flip(['type_id', 'code', 'battery_percent', 'base_name', 'base_lat', 'base_lng']));
            $this->redirect($back);
        }

        $args = [
            'type_id' => $type->getId(),
            'code' => $code,
            'battery' => (int) $v->get('battery_percent'),
            'base_name' => $v->get('base_name'),
            'lat' => round((float) $v->get('base_lat'), 6),
            'lng' => round((float) $v->get('base_lng'), 6),
        ];
        if ($existing) {
            $stmt = $this->db->prepare('UPDATE vehicles SET type_id = :type_id, code = :code, battery_percent = :battery,
                base_name = :base_name, base_lat = :lat, base_lng = :lng WHERE id = :id');
            $stmt->execute($args + ['id' => $id]);
            flash('success', $code . ' is saved.');
        } else {
            $stmt = $this->db->prepare('INSERT INTO vehicles (type_id, code, status, battery_percent, base_name, base_lat, base_lng)
                VALUES (:type_id, :code, \'idle\', :battery, :base_name, :lat, :lng)');
            $stmt->execute($args);
            flash('success', $code . ' is added.');
        }
        $this->redirect(route('admin-vehicles'));
    }

    /** Quick action of the list: idle / busy / maintenance, with the two status rules. */
    public function changeStatus(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $vehicle = $this->find((int) $id) ?? abort(404);
        $status = (string) ($_POST['status'] ?? '');
        if (!isset(VehicleModel::STATUSES[$status])) {
            flash('error', 'Choose a status from the list.');
        } elseif ($status === 'maintenance' && $vehicle->getStatus() === 'busy') {
            flash('error', $vehicle->getCode() . ' is busy with a delivery, so it cannot be sent to maintenance.');
        } elseif ($status === 'idle' && !$this->typeIsActive($vehicle->getTypeId())) {
            flash('error', $vehicle->getCode() . ' cannot be set idle: its delivery type ' . $vehicle->getTypeName() . ' is inactive.');
        } else {
            $stmt = $this->db->prepare('UPDATE vehicles SET status = :status WHERE id = :id');
            $stmt->execute(['status' => $status, 'id' => $vehicle->getId()]);
            flash('success', $vehicle->getCode() . ' is now: ' . VehicleModel::STATUSES[$status] . '.');
        }
        $this->redirect(route('admin-vehicles'));
    }

    /** Rule: a busy vehicle cannot be deleted. */
    public function delete(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $vehicle = $this->find((int) $id) ?? abort(404);
        if ($vehicle->getStatus() === 'busy') {
            flash('error', $vehicle->getCode() . ' is busy with a delivery, so it cannot be deleted.');
        } else {
            $stmt = $this->db->prepare('DELETE FROM vehicles WHERE id = :id');
            $stmt->execute(['id' => $vehicle->getId()]);
            flash('success', $vehicle->getCode() . ' is deleted.');
        }
        $this->redirect(route('admin-vehicles'));
    }

    // =================================================================================================
    // DATA ACCESS (also used by the admin dashboard tile)
    // =================================================================================================

    /** One vehicle with its type (JOIN). */
    public function find(int $id): ?VehicleModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE v.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? VehicleModel::fromArray($row) : null;
    }

    /** status => number of vehicles (every status, 0 when none). */
    public function countByStatus(): array
    {
        $out = array_fill_keys(array_keys(VehicleModel::STATUSES), 0);
        $stmt = $this->db->prepare('SELECT status, COUNT(*) AS n FROM vehicles GROUP BY status');
        $stmt->execute();
        foreach ($stmt->fetchAll() as $row) {
            $out[$row['status']] = (int) $row['n'];
        }
        return $out;
    }

    private function typeIsActive(int $typeId): bool
    {
        $type = (new AdminDeliveryTypeController())->find($typeId);
        return $type !== null && $type->isActive();
    }

    private function codeTaken(string $code, int $exceptId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM vehicles WHERE code = :code AND id <> :id LIMIT 1');
        $stmt->execute(['code' => $code, 'id' => $exceptId]);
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