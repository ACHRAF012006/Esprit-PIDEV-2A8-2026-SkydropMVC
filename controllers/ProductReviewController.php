<?php

/**
 * S3 Islem - Customer reviews of a product (table product_reviews): write, change and delete.
 *
 * Rules:
 *  - only a signed-in CUSTOMER writes a review, one per product (UNIQUE product_id + user_id): sending the form again
 *    changes the existing review instead of adding a second one;
 *  - a customer changes or deletes only their OWN review; an administrator can delete any review (moderation);
 *  - a review hidden by an administrator (is_hidden = 1) is left out of the list and of the average, but its author
 *    still sees it, with a note;
 *  - every POST checks the CSRF token first; the form has the same checks in PHP and in forms.js.
 * The product page (ProductController::product) reads the list with forProduct(), starCounts() and ofUser().
 */
final class ProductReviewController extends Controller
{
    private \PDO $db;

    public const COMMENT_MIN = 3;
    public const COMMENT_MAX = 600;

    public function __construct()
    {
        $this->db = \Database::getConnexion();
    }

    // =================================================================================================
    // ACTIONS
    // =================================================================================================

    /** POST /products/{id}/reviews: adds the customer's review, or changes it when they already wrote one. */
    public function save(string $id): void
    {
        Auth::requireRole('customer');
        Csrf::check();
        $product = (new ProductController())->find((int) $id);
        if ($product === null || !$product->isActive()) {
            abort(404, 'This product does not exist or is not offered at the moment.');
        }
        $back = route('product', ['id' => $product->getId()]);

        $v = (new Validator($_POST))
            ->required('rating')->int('rating', 1, 5)
            ->required('comment')->minLen('comment', self::COMMENT_MIN)->maxLen('comment', self::COMMENT_MAX);
        if ($v->fails()) {
            $errors = $v->errors();
            if (isset($errors['rating'])) {
                $errors['rating'] = 'Choose from 1 to 5 stars.';
            }
            $_SESSION['review_errors'] = $errors;
            $_SESSION['review_old'] = ['rating' => $v->get('rating'), 'comment' => $v->get('comment')];
            $this->redirect($back . '#review-form');
        }

        $args = [
            'product' => $product->getId(),
            'user' => (int) Auth::id(),
            'rating' => (int) $v->get('rating'),
            'comment' => $v->get('comment'),
        ];
        $mine = $this->ofUser($product->getId(), (int) Auth::id());
        if ($mine !== null) {
            // A changed review goes back to visible only if an administrator had not hidden it.
            $stmt = $this->db->prepare('UPDATE product_reviews SET rating = :rating, comment = :comment
                WHERE product_id = :product AND user_id = :user');
            $stmt->execute($args);
            flash('success', 'Your review is updated.');
        } else {
            $stmt = $this->db->prepare('INSERT INTO product_reviews (product_id, user_id, rating, comment)
                VALUES (:product, :user, :rating, :comment)');
            $stmt->execute($args);
            flash('success', 'Thank you, your review is published.');
        }
        $this->redirect($back . '#reviews');
    }

    /** POST /products/reviews/{id}/delete: the author deletes their review; an administrator deletes any review. */
    public function delete(string $id): void
    {
        Auth::requireAuth();
        Csrf::check();
        $review = $this->find((int) $id) ?? abort(404, 'This review does not exist any more.');
        $isAuthor = $review->getUserId() === (int) Auth::id();
        if (!$isAuthor && !Auth::hasRole('admin')) {
            abort(403, 'Access denied: you can delete only your own review.');
        }
        $stmt = $this->db->prepare('DELETE FROM product_reviews WHERE id = :id');
        $stmt->execute(['id' => $review->getId()]);
        flash('success', $isAuthor ? 'Your review is deleted.' : 'The review of ' . $review->getUsername() . ' is deleted.');
        $this->redirect(route('product', ['id' => $review->getProductId()]) . '#reviews');
    }

    // =================================================================================================
    // FOR THE PRODUCT PAGE
    // =================================================================================================

    /**
     * @return ReviewModel[] the visible reviews of a product, newest first, plus the signed-in user's own review even
     *                       when an administrator hid it (only they see it).
     */
    public function forProduct(int $productId): array
    {
        if (!$this->ready()) {
            return [];
        }
        $stmt = $this->db->prepare('SELECT r.*, u.username FROM product_reviews r JOIN users u ON u.id = r.user_id
            WHERE r.product_id = :product AND (r.is_hidden = 0 OR r.user_id = :me)
            ORDER BY r.created_at DESC, r.id DESC');
        $stmt->execute(['product' => $productId, 'me' => (int) (Auth::id() ?? 0)]);
        return array_map([ReviewModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** @return array<int,int> [5 => n, 4 => n, 3 => n, 2 => n, 1 => n]: the visible reviews by number of stars. */
    public function starCounts(int $productId): array
    {
        $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        if (!$this->ready()) {
            return $counts;
        }
        $stmt = $this->db->prepare('SELECT rating, COUNT(*) AS n FROM product_reviews
            WHERE product_id = :product AND is_hidden = 0 GROUP BY rating');
        $stmt->execute(['product' => $productId]);
        foreach ($stmt->fetchAll() as $row) {
            $counts[(int) $row['rating']] = (int) $row['n'];
        }
        return $counts;
    }

    /** The review a user wrote on a product, hidden or not; null when they did not write one. */
    public function ofUser(int $productId, int $userId): ?ReviewModel
    {
        if (!$this->ready()) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT r.*, u.username FROM product_reviews r JOIN users u ON u.id = r.user_id
            WHERE r.product_id = :product AND r.user_id = :user LIMIT 1');
        $stmt->execute(['product' => $productId, 'user' => $userId]);
        $row = $stmt->fetch();
        return $row ? ReviewModel::fromArray($row) : null;
    }

    // =================================================================================================
    // HELPERS
    // =================================================================================================

    private function find(int $id): ?ReviewModel
    {
        $stmt = $this->db->prepare('SELECT r.*, u.username FROM product_reviews r JOIN users u ON u.id = r.user_id WHERE r.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? ReviewModel::fromArray($row) : null;
    }

    private function ready(): bool
    {
        return (new ProductController())->hasTable('product_reviews');
    }
}
