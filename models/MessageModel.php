<?php

/** S3 Islem - One message of a conversation (table messages), with the sender's name and the product it is about. */
final class MessageModel
{
    private int $id = 0;
    private int $conversationId = 0;
    private int $senderId = 0;
    private ?int $productId = null;
    private string $body = '';
    private bool $isRead = false;
    private string $createdAt = '';
    private string $senderName = '';
    private string $productName = '';

    public function getId(): int { return $this->id; }
    public function getConversationId(): int { return $this->conversationId; }
    public function getSenderId(): int { return $this->senderId; }
    public function getProductId(): ?int { return $this->productId; }
    public function getBody(): string { return $this->body; }
    public function isRead(): bool { return $this->isRead; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getSenderName(): string { return $this->senderName; }
    public function getProductName(): string { return $this->productName; }

    public function setId(int $id): void { $this->id = $id; }
    public function setConversationId(int $id): void { $this->conversationId = $id; }
    public function setSenderId(int $id): void { $this->senderId = $id; }
    public function setProductId(?int $id): void { $this->productId = $id; }
    public function setBody(string $body): void { $this->body = $body; }
    public function setRead(bool $isRead): void { $this->isRead = $isRead; }
    public function setCreatedAt(string $at): void { $this->createdAt = $at; }
    public function setSenderName(string $name): void { $this->senderName = $name; }
    public function setProductName(string $name): void { $this->productName = $name; }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->setId((int) ($row['id'] ?? 0));
        $m->setConversationId((int) ($row['conversation_id'] ?? 0));
        $m->setSenderId((int) ($row['sender_id'] ?? 0));
        $m->setProductId(isset($row['product_id']) ? (int) $row['product_id'] : null);
        $m->setBody((string) ($row['body'] ?? ''));
        $m->setRead((bool) ($row['is_read'] ?? false));
        $m->setCreatedAt((string) ($row['created_at'] ?? ''));
        $m->setSenderName((string) ($row['sender_name'] ?? ''));
        $m->setProductName((string) ($row['product_name'] ?? ''));
        return $m;
    }
}
