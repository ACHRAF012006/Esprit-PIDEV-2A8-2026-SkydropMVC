<?php

/**
 * S6 Hedi - One address of a customer (a row of addresses): private attributes, getters / setters, and fromArray().
 * No SQL and no business logic here: they are in the controllers.
 */
final class AddressModel
{
    private int $id = 0;
    private int $userId = 0;
    private string $label = '';
    private string $street = '';
    private string $city = '';
    private float $lat = 0.0;
    private float $lng = 0.0;
    private bool $isDefault = false;
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getLabel(): string { return $this->label; }
    public function getStreet(): string { return $this->street; }
    public function getCity(): string { return $this->city; }
    public function getLat(): float { return $this->lat; }
    public function getLng(): float { return $this->lng; }
    public function isDefault(): bool { return $this->isDefault; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function setId(int $id): void { $this->id = $id; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setLabel(string $label): void { $this->label = $label; }
    public function setStreet(string $street): void { $this->street = $street; }
    public function setCity(string $city): void { $this->city = $city; }
    public function setLat(float $lat): void { $this->lat = $lat; }
    public function setLng(float $lng): void { $this->lng = $lng; }
    public function setDefault(bool $isDefault): void { $this->isDefault = $isDefault; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    /** A row of the addresses table (column names) -> AddressModel. */
    public static function fromArray(array $row): self
    {
        $address = new self();
        $address->setId((int) ($row['id'] ?? 0));
        $address->setUserId((int) ($row['user_id'] ?? 0));
        $address->setLabel((string) ($row['label'] ?? ''));
        $address->setStreet((string) ($row['street'] ?? ''));
        $address->setCity((string) ($row['city'] ?? ''));
        $address->setLat((float) ($row['lat'] ?? 0));
        $address->setLng((float) ($row['lng'] ?? 0));
        $address->setDefault((bool) ($row['is_default'] ?? false));
        $address->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $address;
    }
}