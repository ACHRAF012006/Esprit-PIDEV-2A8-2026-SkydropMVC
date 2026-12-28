<?php

/** S3 Islem - One photo of a product (table product_images). position 0 = the main photo. No SQL here. */
final class ProductImageModel
{
    private int $id = 0;
    private int $productId = 0;
    private string $file = '';
    private int $position = 0;

    public function getId(): int { return $this->id; }
    public function getProductId(): int { return $this->productId; }
    public function getFile(): string { return $this->file; }
    public function getPosition(): int { return $this->position; }
    /** URL of the file, for <img src>. */
    public function getUrl(): string { return url(ProductController::IMAGE_DIR . '/' . $this->file); }

    public function setId(int $id): void { $this->id = $id; }
    public function setProductId(int $productId): void { $this->productId = $productId; }
    public function setFile(string $file): void { $this->file = $file; }
    public function setPosition(int $position): void { $this->position = $position; }

    public static function fromArray(array $row): self
    {
        $image = new self();
        $image->setId((int) ($row['id'] ?? 0));
        $image->setProductId((int) ($row['product_id'] ?? 0));
        $image->setFile((string) ($row['file'] ?? ''));
        $image->setPosition((int) ($row['position'] ?? 0));
        return $image;
    }
}
