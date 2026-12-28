<?php

/**
 * S6 Hedi - One vehicle (a row of vehicles): private attributes, getters / setters, and fromArray().
 * typeName and kind come from the JOIN with delivery_types (they are not columns of vehicles).
 * No SQL and no business logic here: they are in the controllers.
 */
final class VehicleModel
{
    /** Statuses stored in vehicles.status, with their labels. */
    public const STATUSES = [
        'idle'        => 'Idle',
        'busy'        => 'Busy',
        'maintenance' => 'In maintenance',
    ];

    private int $id = 0;
    private int $typeId = 0;
    private string $code = '';
    private string $status = 'idle';
    private int $batteryPercent = 100;
    private string $baseName = '';
    private float $baseLat = 0.0;
    private float $baseLng = 0.0;
    private string $createdAt = '';
    // From the JOIN with delivery_types.
    private string $typeName = '';
    private string $kind = '';

    public function getId(): int { return $this->id; }
    public function getTypeId(): int { return $this->typeId; }
    public function getCode(): string { return $this->code; }
    public function getStatus(): string { return $this->status; }
    public function getBatteryPercent(): int { return $this->batteryPercent; }
    public function getBaseName(): string { return $this->baseName; }
    public function getBaseLat(): float { return $this->baseLat; }
    public function getBaseLng(): float { return $this->baseLng; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getTypeName(): string { return $this->typeName; }
    public function getKind(): string { return $this->kind; }

    /** The label of the status, for example "In maintenance". */
    public function getStatusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }

    public function setId(int $id): void { $this->id = $id; }
    public function setTypeId(int $typeId): void { $this->typeId = $typeId; }
    public function setCode(string $code): void { $this->code = $code; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setBatteryPercent(int $percent): void { $this->batteryPercent = $percent; }
    public function setBaseName(string $baseName): void { $this->baseName = $baseName; }
    public function setBaseLat(float $lat): void { $this->baseLat = $lat; }
    public function setBaseLng(float $lng): void { $this->baseLng = $lng; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setTypeName(string $typeName): void { $this->typeName = $typeName; }
    public function setKind(string $kind): void { $this->kind = $kind; }

    /** A row of vehicles JOIN delivery_types (columns + type_name, kind) -> VehicleModel. */
    public static function fromArray(array $row): self
    {
        $vehicle = new self();
        $vehicle->setId((int) ($row['id'] ?? 0));
        $vehicle->setTypeId((int) ($row['type_id'] ?? 0));
        $vehicle->setCode((string) ($row['code'] ?? ''));
        $vehicle->setStatus((string) ($row['status'] ?? 'idle'));
        $vehicle->setBatteryPercent((int) ($row['battery_percent'] ?? 100));
        $vehicle->setBaseName((string) ($row['base_name'] ?? ''));
        $vehicle->setBaseLat((float) ($row['base_lat'] ?? 0));
        $vehicle->setBaseLng((float) ($row['base_lng'] ?? 0));
        $vehicle->setCreatedAt((string) ($row['created_at'] ?? ''));
        $vehicle->setTypeName((string) ($row['type_name'] ?? ''));
        $vehicle->setKind((string) ($row['kind'] ?? ''));
        return $vehicle;
    }
}