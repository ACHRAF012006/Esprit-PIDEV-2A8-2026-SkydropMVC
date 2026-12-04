<?php

/**
 * S2 Mili - The hours of one open day of a shop (row of shop_hours): private attributes, getters / setters and fromArray().
 * A day without a row is a closed day. No SQL here: it is in ShopController::hoursOf() and OwnerShopController::save().
 */
final class ShopHourModel
{
    /** day number (1 = Monday ... 7 = Sunday, as WEEKDAY() + 1 in MySQL) => name of the day. */
    public const DAYS = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
    ];

    private int $shopId = 0;
    private int $day = 1;
    private string $opensAt = '';
    private string $closesAt = '';

    public function getShopId(): int { return $this->shopId; }
    public function getDay(): int { return $this->day; }
    public function getOpensAt(): string { return $this->opensAt; }
    public function getClosesAt(): string { return $this->closesAt; }

    /** The name of the day, for example "Monday". */
    public function getDayName(): string { return self::DAYS[$this->day] ?? ''; }

    public function setShopId(int $shopId): void { $this->shopId = $shopId; }
    public function setDay(int $day): void { $this->day = $day; }
    public function setOpensAt(string $opensAt): void { $this->opensAt = $opensAt; }
    public function setClosesAt(string $closesAt): void { $this->closesAt = $closesAt; }

    /** A row of shop_hours -> ShopHourModel. */
    public static function fromArray(array $row): self
    {
        $hour = new self();
        $hour->setShopId((int) ($row['shop_id'] ?? 0));
        $hour->setDay((int) ($row['day'] ?? 1));
        $hour->setOpensAt((string) ($row['opens_at'] ?? ''));
        $hour->setClosesAt((string) ($row['closes_at'] ?? ''));
        return $hour;
    }
}
