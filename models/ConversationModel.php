<?php

/**
 * S3 Islem - A conversation between one customer and one shop (table conversations), with what the lists show:
 * the shop's name and logo, the customer's name, the last message and the number of messages the viewer has not read.
 * No SQL here: it is in MessageController.
 */
final class ConversationModel
{
    private int $id = 0;
    private int $shopId = 0;
    private int $customerId = 0;
    private string $lastMessageAt = '';
    private string $shopName = '';
    private ?string $shopLogo = null;
    private int $shopOwnerId = 0;
    private string $customerName = '';
    private string $lastBody = '';
    private int $unread = 0;

    public function getId(): int { return $this->id; }
    public function getShopId(): int { return $this->shopId; }
    public function getCustomerId(): int { return $this->customerId; }
    public function getLastMessageAt(): string { return $this->lastMessageAt; }
    public function getShopName(): string { return $this->shopName; }
    public function getShopLogo(): ?string { return $this->shopLogo; }
    public function getShopOwnerId(): int { return $this->shopOwnerId; }
    public function getCustomerName(): string { return $this->customerName; }
    public function getLastBody(): string { return $this->lastBody; }
    public function getUnread(): int { return $this->unread; }

    public function setId(int $id): void { $this->id = $id; }
    public function setShopId(int $shopId): void { $this->shopId = $shopId; }
    public function setCustomerId(int $customerId): void { $this->customerId = $customerId; }
    public function setLastMessageAt(string $at): void { $this->lastMessageAt = $at; }
    public function setShopName(string $name): void { $this->shopName = $name; }
    public function setShopLogo(?string $logo): void { $this->shopLogo = $logo; }
    public function setShopOwnerId(int $id): void { $this->shopOwnerId = $id; }
    public function setCustomerName(string $name): void { $this->customerName = $name; }
    public function setLastBody(string $body): void { $this->lastBody = $body; }
    public function setUnread(int $unread): void { $this->unread = $unread; }

    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->setId((int) ($row['id'] ?? 0));
        $c->setShopId((int) ($row['shop_id'] ?? 0));
        $c->setCustomerId((int) ($row['customer_id'] ?? 0));
        $c->setLastMessageAt((string) ($row['last_message_at'] ?? ''));
        $c->setShopName((string) ($row['shop_name'] ?? ''));
        $c->setShopLogo(isset($row['shop_logo']) && $row['shop_logo'] !== '' ? (string) $row['shop_logo'] : null);
        $c->setShopOwnerId((int) ($row['shop_owner_id'] ?? 0));
        $c->setCustomerName((string) ($row['customer_name'] ?? ''));
        $c->setLastBody((string) ($row['last_body'] ?? ''));
        $c->setUnread((int) ($row['unread'] ?? 0));
        return $c;
    }
}
