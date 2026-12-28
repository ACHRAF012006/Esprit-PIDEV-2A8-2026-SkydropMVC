<?php

/**
 * S3 Islem - One category of products (table categories): private attributes, getters / setters and fromArray().
 * No SQL and no logic here: they are in AdminCategoryController and ProductController.
 * productCount is filled only by the admin list (COUNT of the products JOIN), 0 otherwise.
 */
final class CategoryModel
{
    private int $id = 0;
    private string $name = '';
    private ?string $description = null;
    private bool $isActive = true;
    private string $createdAt = '';
    private int $productCount = 0;

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getDescription(): ?string { return $this->description; }
    public function isActive(): bool { return $this->isActive; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getProductCount(): int { return $this->productCount; }

    public function setId(int $id): void { $this->id = $id; }
    public function setName(string $name): void { $this->name = $name; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setActive(bool $isActive): void { $this->isActive = $isActive; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setProductCount(int $productCount): void { $this->productCount = $productCount; }

    /** A row of the categories table (column names, plus product_count when the query counts them) -> CategoryModel. */
    public static function fromArray(array $row): self
    {
        $category = new self();
        $category->setId((int) ($row['id'] ?? 0));
        $category->setName((string) ($row['name'] ?? ''));
        $category->setDescription(isset($row['description']) ? (string) $row['description'] : null);
        $category->setActive((bool) ($row['is_active'] ?? true));
        $category->setCreatedAt((string) ($row['created_at'] ?? ''));
        $category->setProductCount((int) ($row['product_count'] ?? 0));
        return $category;
    }
}
