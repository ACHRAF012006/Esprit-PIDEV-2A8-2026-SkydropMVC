<?php

/**
 * S3 Islem - Administrator: product categories (list, add, edit, delete).
 * Auth::requireRole('admin') is the first line of every action; every POST checks the CSRF token first.
 * The list uses a LEFT JOIN products to count the products of each category.
 * Rule: a category that still has products cannot be deleted (the message gives the number of products).
 */
final class AdminCategoryController extends Controller
{
    protected string $layout = 'admin';
    private \PDO $db;

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    /** GET /admin/categories: every category with its number of products. */
    public function index(): void
    {
        Auth::requireRole('admin');
        $stmt = $this->db->prepare('SELECT c.*, COUNT(p.id) AS product_count
            FROM categories c LEFT JOIN products p ON p.category_id = c.id
            GROUP BY c.id ORDER BY c.name');
        $stmt->execute();
        $this->render('admin/categories', [
            'title' => 'Categories | SKYDROP Admin',
            'categories' => array_map([CategoryModel::class, 'fromArray'], $stmt->fetchAll()),
        ]);
    }

    /** GET /admin/categories/form: add (no id) or edit (?id=) a category. */
    public function form(): void
    {
        Auth::requireRole('admin');
        $category = null;
        if (isset($_GET['id'])) {
            $category = $this->find((int) $_GET['id']) ?? abort(404);
        }
        $this->render('admin/category-form', [
            'title' => ($category ? 'Edit ' . $category->getName() : 'Add a category') . ' | SKYDROP Admin',
            'category' => $category,
        ] + $this->formState());
    }

    /** POST /admin/categories/form: validation (same messages as forms.js), unique name, then INSERT or UPDATE. */
    public function save(): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $id = (int) ($_POST['id'] ?? 0);
        $existing = $id > 0 ? ($this->find($id) ?? abort(404)) : null;

        $v = (new Validator($_POST))
            ->required('name')->minLen('name', 3)->maxLen('name', 60)
            ->maxLen('description', 255);
        $errors = $v->errors();
        if (!isset($errors['name']) && $this->nameTaken($v->get('name'), $id)) {
            $errors['name'] = 'Another category already has this name.';
        }
        if ($errors) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old'] = array_intersect_key($_POST, array_flip(['name', 'description', 'is_active']));
            $this->redirect($existing ? route('admin-category-form', ['id' => $id]) : route('admin-category-form'));
        }

        $args = [
            'name' => $v->get('name'),
            'description' => $v->get('description') !== '' ? $v->get('description') : null,
            'active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if ($existing) {
            $stmt = $this->db->prepare('UPDATE categories SET name = :name, description = :description, is_active = :active WHERE id = :id');
            $stmt->execute($args + ['id' => $id]);
            flash('success', 'The category ' . $args['name'] . ' is saved.');
        } else {
            $stmt = $this->db->prepare('INSERT INTO categories (name, description, is_active) VALUES (:name, :description, :active)');
            $stmt->execute($args);
            flash('success', 'The category ' . $args['name'] . ' is added.');
        }
        $this->redirect(route('admin-categories'));
    }

    /** POST /admin/categories/{id}/delete: refused while the category still has products. */
    public function delete(string $id): void
    {
        Auth::requireRole('admin');
        Csrf::check();
        $category = $this->find((int) $id) ?? abort(404);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
        $stmt->execute(['id' => $category->getId()]);
        $count = (int) $stmt->fetchColumn();
        if ($count > 0) {
            flash('error', 'The category ' . $category->getName() . ' still has ' . $count . ' product' . ($count === 1 ? '' : 's')
                . ': move ' . ($count === 1 ? 'it' : 'them') . ' to another category or delete ' . ($count === 1 ? 'it' : 'them') . ' first.');
            $this->redirect(route('admin-categories'));
        }
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute(['id' => $category->getId()]);
        flash('success', 'The category ' . $category->getName() . ' is deleted.');
        $this->redirect(route('admin-categories'));
    }

    // =================================================================================================
    // HELPERS
    // =================================================================================================

    private function find(int $id): ?CategoryModel
    {
        $stmt = $this->db->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? CategoryModel::fromArray($row) : null;
    }

    private function nameTaken(string $name, int $exceptId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM categories WHERE name = :name AND id <> :id LIMIT 1');
        $stmt->execute(['name' => $name, 'id' => $exceptId]);
        return (bool) $stmt->fetch();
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
