<?php

final class ProductModel
{
    private int $id = 0;
    private int $shopId = 0;
    private int $categoryId = 0;
    private string $name = '';
    private ?string $description = null;
    private float $price = 0.0;
    private int $stock = 0;
    private int $weightGrams = 0;
    private bool $isActive = true;
    private string $createdAt = '';
    private string $categoryName = '';
    private string $shopName = '';
    private string $shopStatus = '';
    private float $avgRating = 0.0;
    private int $reviewCount = 0;
    private ?string $mainImage = null;

    public function getId(): int { return $this->id; }
    public function getShopId(): int { return $this->shopId; }
    public function getCategoryId(): int { return $this->categoryId; }
    public function getName(): string { return $this->name; }
    public function getDescription(): ?string { return $this->description; }
    public function getPrice(): float { return $this->price; }
    public function getStock(): int { return $this->stock; }
    public function getWeightGrams(): int { return $this->weightGrams; }
    public function isActive(): bool { return $this->isActive; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getCategoryName(): string { return $this->categoryName; }
    public function getShopName(): string { return $this->shopName; }
    public function getShopStatus(): string { return $this->shopStatus; }
    /** Average of the visible reviews (0 when there is none) and their number. */
    public function getAvgRating(): float { return $this->avgRating; }
    public function getReviewCount(): int { return $this->reviewCount; }
    /** File name of the main photo in uploads/products/, or null when the product has no photo. */
    public function getMainImage(): ?string { return $this->mainImage; }
    public function getMainImageUrl(): ?string { return $this->mainImage !== null ? url(ProductController::IMAGE_DIR . '/' . $this->mainImage) : null; }

    public function setId(int $id): void { $this->id = $id; }
    public function setShopId(int $shopId): void { $this->shopId = $shopId; }
    public function setCategoryId(int $categoryId): void { $this->categoryId = $categoryId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setPrice(float $price): void { $this->price = $price; }
    public function setStock(int $stock): void { $this->stock = $stock; }
    public function setWeightGrams(int $weightGrams): void { $this->weightGrams = $weightGrams; }
    public function setActive(bool $isActive): void { $this->isActive = $isActive; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setCategoryName(string $categoryName): void { $this->categoryName = $categoryName; }
    public function setShopName(string $shopName): void { $this->shopName = $shopName; }
    public function setShopStatus(string $shopStatus): void { $this->shopStatus = $shopStatus; }
    public function setAvgRating(float $avgRating): void { $this->avgRating = $avgRating; }
    public function setReviewCount(int $reviewCount): void { $this->reviewCount = $reviewCount; }
    public function setMainImage(?string $mainImage): void { $this->mainImage = $mainImage; }

    /** A row of the products table, with category_name, shop_name and shop_status from the JOINs -> ProductModel. */
    public static function fromArray(array $row): self
    {
        $product = new self();
        $product->setId((int) ($row['id'] ?? 0));
        $product->setShopId((int) ($row['shop_id'] ?? 0));
        $product->setCategoryId((int) ($row['category_id'] ?? 0));
        $product->setName((string) ($row['name'] ?? ''));
        $product->setDescription(isset($row['description']) ? (string) $row['description'] : null);
        $product->setPrice((float) ($row['sale_price'] ?? $row['price'] ?? 0));
        $product->setStock((int) ($row['stock'] ?? 0));
        $product->setWeightGrams((int) ($row['weight_grams'] ?? 0));
        $product->setActive((bool) ($row['is_active'] ?? true));
        $product->setCreatedAt((string) ($row['created_at'] ?? ''));
        $product->setCategoryName((string) ($row['category_name'] ?? ''));
        $product->setShopName((string) ($row['shop_name'] ?? ''));
        $product->setShopStatus((string) ($row['shop_status'] ?? ''));
        $product->setAvgRating((float) ($row['avg_rating'] ?? 0));
        $product->setReviewCount((int) ($row['review_count'] ?? 0));
        $product->setMainImage(isset($row['main_image']) && $row['main_image'] !== '' ? (string) $row['main_image'] : null);
        return $product;
    }
}
