<?php

/**
 * S6 Hedi - Customer: my delivery addresses (list, add, edit, make default, delete).
 * Auth::requireAuth() is the first line of every action; every query is a prepared statement.
 * A user only sees and changes HIS addresses: every SELECT, UPDATE and DELETE has "AND user_id = :me".
 * Rules: at most 5 addresses; exactly one default (the first address is the default; deleting the default
 * makes the newest other address the default); two of my addresses cannot have the same label; the position is in Tunisia.
 */
final class AddressController extends Controller
{
    private \PDO $db;

    /** At most this many addresses per user. */
    public const MAX_ADDRESSES = 5;

    /** The position must be in Tunisia (simulation: a simple box around the country). Same limits in the form (JavaScript). */
    public const LAT_MIN = 30;
    public const LAT_MAX = 38;
    public const LNG_MIN = 7;
    public const LNG_MAX = 12;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // =================================================================================================
    // PAGES
    // =================================================================================================

    /** The list of my addresses, the default one first. */
    public function index(): void
    {
        Auth::requireAuth();
        $addresses = $this->allOf((int) Auth::id());
        $this->render('front/my-addresses', [
            'title' => 'My addresses | SKYDROP',
            'activeMenu' => 'profile', // My addresses is a panel of My profile now
            'addresses' => $addresses,
            'max' => self::MAX_ADDRESSES,
            'pageStyles' => ['css/delivery.css'],
        ]);
    }

    /** The form: empty to add an address, filled to edit one of mine (?id=). */
    public function form(): void
    {
        Auth::requireAuth();
        $address = null;
        if (isset($_GET['id'])) {
            $address = $this->findMine((int) $_GET['id']) ?? abort(404);
        } elseif ($this->countOf((int) Auth::id()) >= self::MAX_ADDRESSES) {
            // Rule: at most 5 addresses (the button is hidden too, but hiding a link is never a protection).
            flash('error', $this->limitMessage());
            $this->redirect(route('my-addresses'));
        }
        $this->render('front/my-address-form', [
            'title' => ($address ? 'Edit ' . $address->getLabel() : 'Add an address') . ' | SKYDROP',
            'address' => $address,
            'activeMenu' => 'profile',
            'pageStyles' => ['css/delivery.css'],
            'pageScripts' => ['js/delivery-maps.js'],
        ] + $this->formState());
    }

    // =================================================================================================
    // ACTIONS (POST)
    // =================================================================================================

    /** Checks the form, then adds (no id) or updates (id, one of MY addresses) the address. */
    public function save(): void
    {
        Auth::requireAuth();
        Csrf::check();
        $me = (int) Auth::id();
        $id = (int) ($_POST['id'] ?? 0);
        $existing = $id > 0 ? ($this->findMine($id) ?? abort(404)) : null;
        $back = $existing ? route('my-address-form', ['id' => $id]) : route('my-address-form');

        // Rule: at most 5 addresses (checked again here: the form could be sent twice).
        if (!$existing && $this->countOf($me) >= self::MAX_ADDRESSES) {
            flash('error', $this->limitMessage());
            $this->redirect(route('my-addresses'));
        }

        // 1. The same checks as the JavaScript of the form (assets/js/forms.js), with the same messages.
        $v = (new Validator($_POST))
            ->required('label')->minLen('label', 2)->maxLen('label', 40)
            ->required('street')->minLen('street', 5)->maxLen('street', 120)
            ->required('city')->minLen('city', 2)->maxLen('city', 60)
            ->required('lat')->decimal('lat')
            ->required('lng')->decimal('lng');
        $errors = $v->errors();
        // 2. Rule: the position is in Tunisia.
        $this->range($errors, 'lat', self::LAT_MIN, self::LAT_MAX);
        $this->range($errors, 'lng', self::LNG_MIN, self::LNG_MAX);
        // 3. Rule: two of my addresses cannot have the same label.
        if (!isset($errors['label']) && $this->labelTaken($me, $v->get('label'), $id)) {
            $errors['label'] = 'Another of your addresses already uses this label.';
        }
        if ($errors) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old'] = array_intersect_key($_POST, array_flip(['label', 'street', 'city', 'lat', 'lng']));
            $this->redirect($back);
        }

        $args = [
            'label' => $v->get('label'),
            'street' => $v->get('street'),
            'city' => $v->get('city'),
            'lat' => round((float) $v->get('lat'), 6),
            'lng' => round((float) $v->get('lng'), 6),
            'me' => $me,
        ];
        if ($existing) {
            $stmt = $this->db->prepare('UPDATE addresses SET label = :label, street = :street, city = :city, lat = :lat, lng = :lng
                WHERE id = :id AND user_id = :me');
            $stmt->execute($args + ['id' => $id]);
            flash('success', $args['label'] . ' is saved.');
        } else {
            // Rule: my first address is my default address.
            $isFirst = $this->countOf($me) === 0;
            $stmt = $this->db->prepare('INSERT INTO addresses (user_id, label, street, city, lat, lng, is_default)
                VALUES (:me, :label, :street, :city, :lat, :lng, :is_default)');
            $stmt->execute($args + ['is_default' => $isFirst ? 1 : 0]);
            flash('success', $args['label'] . ' is added' . ($isFirst ? ' as your default address.' : '.'));
        }
        $this->redirect(route('my-addresses'));
    }

    /** Rule: exactly one default address. The old default loses its flag in the same transaction. */
    public function makeDefault(string $id): void
    {
        Auth::requireAuth();
        Csrf::check();
        $me = (int) Auth::id();
        $address = $this->findMine((int) $id) ?? abort(404);
        $this->db->beginTransaction();
        $stmt = $this->db->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = :me');
        $stmt->execute(['me' => $me]);
        $stmt = $this->db->prepare('UPDATE addresses SET is_default = 1 WHERE id = :id AND user_id = :me');
        $stmt->execute(['id' => $address->getId(), 'me' => $me]);
        $this->db->commit();
        flash('success', $address->getLabel() . ' is now your default address.');
        $this->redirect(route('my-addresses'));
    }

    /** Deletes one of MY addresses. Rule: when it was the default, the newest other address becomes the default. */
    public function delete(string $id): void
    {
        Auth::requireAuth();
        Csrf::check();
        $me = (int) Auth::id();
        $address = $this->findMine((int) $id) ?? abort(404);
        $this->db->beginTransaction();
        $stmt = $this->db->prepare('DELETE FROM addresses WHERE id = :id AND user_id = :me');
        $stmt->execute(['id' => $address->getId(), 'me' => $me]);
        $message = $address->getLabel() . ' is deleted.';
        if ($address->isDefault()) {
            $newest = $this->allOf($me)[0] ?? null; // the list is sorted: default first, then the newest
            if ($newest !== null) {
                $stmt = $this->db->prepare('UPDATE addresses SET is_default = 1 WHERE id = :id AND user_id = :me');
                $stmt->execute(['id' => $newest->getId(), 'me' => $me]);
                $message .= ' ' . $newest->getLabel() . ' is now your default address.';
            }
        }
        $this->db->commit();
        flash('success', $message);
        $this->redirect(route('my-addresses'));
    }

    // =================================================================================================
    // DATA ACCESS (also used by DeliveryController and by the profile block)
    // =================================================================================================

    /** @return AddressModel[] the addresses of a user: the default one first, then the newest. */
    public function allOf(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM addresses WHERE user_id = :me ORDER BY is_default DESC, created_at DESC, id DESC');
        $stmt->execute(['me' => $userId]);
        return array_map([AddressModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** One of the addresses of the signed-in user, or null (also when the address belongs to someone else). */
    public function findMine(int $id): ?AddressModel
    {
        $stmt = $this->db->prepare('SELECT * FROM addresses WHERE id = :id AND user_id = :me');
        $stmt->execute(['id' => $id, 'me' => (int) Auth::id()]);
        $row = $stmt->fetch();
        return $row ? AddressModel::fromArray($row) : null;
    }

    /** The default address of a user, or null when they have none. */
    public function defaultOf(int $userId): ?AddressModel
    {
        $stmt = $this->db->prepare('SELECT * FROM addresses WHERE user_id = :me AND is_default = 1 LIMIT 1');
        $stmt->execute(['me' => $userId]);
        $row = $stmt->fetch();
        return $row ? AddressModel::fromArray($row) : null;
    }

    private function countOf(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM addresses WHERE user_id = :me');
        $stmt->execute(['me' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    private function labelTaken(int $userId, string $label, int $exceptId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM addresses WHERE user_id = :me AND label = :label AND id <> :id LIMIT 1');
        $stmt->execute(['me' => $userId, 'label' => $label, 'id' => $exceptId]);
        return (bool) $stmt->fetch();
    }

    private function limitMessage(): string
    {
        return 'You already have ' . self::MAX_ADDRESSES . ' addresses. Delete one before adding another.';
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
