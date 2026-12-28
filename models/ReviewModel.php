<?php

/**
 * S3 Islem - One customer review of a product (table product_reviews): private attributes, getters / setters, fromArray().
 * No SQL here: it is in ProductReviewController. username is filled by the JOIN on users.
 * A review hidden by an administrator (is_hidden = 1) is shown to its author only.
 */
final class ReviewModel
{
    private int $id = 0;
    private int $productId = 0;
    private int $userId = 0;
    private int $rating = 0;
    private string $comment = '';
    private bool $isHidden = false;
    private string $createdAt = '';
    private string $username = '';

    public function getId(): int { return $this->id; }
    public function getProductId(): int { return $this->productId; }
    public function getUserId(): int { return $this->userId; }
    public function getRating(): int { return $this->rating; }
    public function getComment(): string { return $this->comment; }
    public function isHidden(): bool { return $this->isHidden; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUsername(): string { return $this->username; }

    public function setId(int $id): void { $this->id = $id; }
    public function setProductId(int $productId): void { $this->productId = $productId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setRating(int $rating): void { $this->rating = max(1, min(5, $rating)); }
    public function setComment(string $comment): void { $this->comment = $comment; }
    public function setHidden(bool $isHidden): void { $this->isHidden = $isHidden; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setUsername(string $username): void { $this->username = $username; }

    public static function fromArray(array $row): self
    {
        $review = new self();
        $review->setId((int) ($row['id'] ?? 0));
        $review->setProductId((int) ($row['product_id'] ?? 0));
        $review->setUserId((int) ($row['user_id'] ?? 0));
        $review->setRating((int) ($row['rating'] ?? 1));
        $review->setComment((string) ($row['comment'] ?? ''));
        $review->setHidden((bool) ($row['is_hidden'] ?? false));
        $review->setCreatedAt((string) ($row['created_at'] ?? ''));
        $review->setUsername((string) ($row['username'] ?? ''));
        return $review;
    }
}
