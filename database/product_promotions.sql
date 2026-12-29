-- S3 Islem. Import once after skydrop.sql. No changes to catalogue prices.
CREATE TABLE IF NOT EXISTS product_promotions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    discount_percent TINYINT UNSIGNED NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    CONSTRAINT fk_promotion_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT chk_discount CHECK (discount_percent BETWEEN 1 AND 99),
    CONSTRAINT chk_promotion_dates CHECK (ends_at > starts_at),
    INDEX idx_promotion_dates (starts_at, ends_at),
    INDEX idx_promotion_product (product_id, starts_at, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
