<?php

/**
 * S6 Hedi - One delivery type (a row of delivery_types): private attributes, getters / setters, and fromArray().
 * No SQL and no business logic here: they are in the controllers.
 */
final class DeliveryTypeModel
{
    /** Kinds stored in delivery_types.kind, with their labels. */
    public const KINDS = [
        'drone'        => 'Drone',
        'electric_car' => 'Electric car',
    ];

    private int $id = 0;
    private string $name = '';
    private string $kind = 'drone';
    private int $maxWeightGrams = 0;
    private float $maxDistanceKm = 0.0;
    private float $baseFee = 0.0;
    private float $feePerKm = 0.0;
    private bool $isActive = true;
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getKind(): string { return $this->kind; }
    public function getMaxWeightGrams(): int { return $this->maxWeightGrams; }
    public function getMaxDistanceKm(): float { return $this->maxDistanceKm; }
    public function getBaseFee(): float { return $this->baseFee; }
    public function getFeePerKm(): float { return $this->feePerKm; }
    public function isActive(): bool { return $this->isActive; }
    public function getCreatedAt(): string { return $this->createdAt; }

    /** The label of the kind, for example "Electric car". */
    public function getKindLabel(): string { return self::KINDS[$this->kind] ?? $this->kind; }

    public function setId(int $id): void { $this->id = $id; }
    public function setName(string $name): void { $this->name = $name; }
    public function setKind(string $kind): void { $this->kind = $kind; }
    public function setMaxWeightGrams(int $grams): void { $this->maxWeightGrams = $grams; }
    public function setMaxDistanceKm(float $km): void { $this->maxDistanceKm = $km; }
    public function setBaseFee(float $fee): void { $this->baseFee = $fee; }
    public function setFeePerKm(float $fee): void { $this->feePerKm = $fee; }
    public function setActive(bool $isActive): void { $this->isActive = $isActive; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    /** A row of the delivery_types table (column names) -> DeliveryTypeModel. */
    public static function fromArray(array $row): self
    {
        $type = new self();
        $type->setId((int) ($row['id'] ?? 0));
        $type->setName((string) ($row['name'] ?? ''));
        $type->setKind((string) ($row['kind'] ?? 'drone'));
        $type->setMaxWeightGrams((int) ($row['max_weight_grams'] ?? 0));
        $type->setMaxDistanceKm((float) ($row['max_distance_km'] ?? 0));
        $type->setBaseFee((float) ($row['base_fee'] ?? 0));
        $type->setFeePerKm((float) ($row['fee_per_km'] ?? 0));
        $type->setActive((bool) ($row['is_active'] ?? true));
        $type->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $type;
    }
}