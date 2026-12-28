<?php

/**
 * S2 Mili - One shop (row of shops): private attributes, getters / setters and fromArray().
 * No SQL and no logic here: they are in ShopController, OwnerShopController and AdminShopController.
 * Filled from the JOINs of those controllers: planName and rankWeight (shop_plans), ownerUsername (users),
<<<<<<< HEAD
 * today / todayOpensAt / todayClosesAt and openNow (LEFT JOIN shop_hours on today's row), distanceKm (computed by
 * the SQL from the customer's position, on the "near me" list only). The hours of the whole week: ShopHourModel.
=======
 * today / todayOpensAt / todayClosesAt, openNow and closingSoon (LEFT JOIN shop_hours on today's row), distanceKm from the
 * sorting origin and homeDistanceKm from the saved address. The hours of the whole week: ShopHourModel.
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
 */
final class ShopModel
{
    /** Status keys stored in shops.status, with their labels. */
    public const STATUSES = [
        'pending'  => 'Waiting for approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];

    private int $id = 0;
    private int $ownerId = 0;
    private int $planId = 0;
    private string $name = '';
    private ?string $description = null;
    private ?string $address = null;
    private ?string $phone = null;
    private ?string $logo = null;
    private ?string $cover = null;
    private ?float $lat = null;
    private ?float $lng = null;
    private string $status = 'pending';
    private ?string $reviewNote = null;
    private string $createdAt = '';
    private string $planName = '';
    private int $rankWeight = 0;
    private string $ownerUsername = '';
    private bool $openNow = false;
<<<<<<< HEAD
=======
    private bool $closingSoon = false;
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    private int $today = 1;
    private ?string $todayOpensAt = null;
    private ?string $todayClosesAt = null;
    private ?float $distanceKm = null;
<<<<<<< HEAD
=======
    private ?float $homeDistanceKm = null;
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed

    public function getId(): int { return $this->id; }
    public function getOwnerId(): int { return $this->ownerId; }
    public function getPlanId(): int { return $this->planId; }
    public function getName(): string { return $this->name; }
    public function getDescription(): ?string { return $this->description; }
    public function getAddress(): ?string { return $this->address; }
    public function getPhone(): ?string { return $this->phone; }
    /** File name of the logo in uploads/shops/ (ShopController::LOGO_DIR), or null when there is none. */
    public function getLogo(): ?string { return $this->logo; }
    /** Wide cover photo of the shop page (S3 Islem), in uploads/shops/ like the logo; null when there is none. */
    public function getCover(): ?string { return $this->cover; }
    public function getLat(): ?float { return $this->lat; }
    public function getLng(): ?float { return $this->lng; }
    public function getStatus(): string { return $this->status; }
    public function getReviewNote(): ?string { return $this->reviewNote; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getPlanName(): string { return $this->planName; }
    public function getRankWeight(): int { return $this->rankWeight; }
    public function getOwnerUsername(): string { return $this->ownerUsername; }
    public function isOpenNow(): bool { return $this->openNow; }
<<<<<<< HEAD
=======
    public function isClosingSoon(): bool { return $this->closingSoon; }
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    /** Today's day number (1 = Monday ... 7 = Sunday), from MySQL, like the hours. */
    public function getToday(): int { return $this->today; }
    /** Today's opening time, or null when the shop is closed today. */
    public function getTodayOpensAt(): ?string { return $this->todayOpensAt; }
    public function getTodayClosesAt(): ?string { return $this->todayClosesAt; }
    /** Distance in km from the customer's position, or null (no position given, or the shop has none). */
    public function getDistanceKm(): ?float { return $this->distanceKm; }
<<<<<<< HEAD
=======
    public function getHomeDistanceKm(): ?float { return $this->homeDistanceKm; }
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed

    /** The label of the status, for example "Waiting for approval". */
    public function getStatusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }

    public function setId(int $id): void { $this->id = $id; }
    public function setOwnerId(int $ownerId): void { $this->ownerId = $ownerId; }
    public function setPlanId(int $planId): void { $this->planId = $planId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setAddress(?string $address): void { $this->address = $address; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }
    public function setLogo(?string $logo): void { $this->logo = $logo; }
    public function setCover(?string $cover): void { $this->cover = $cover; }
    public function setLat(?float $lat): void { $this->lat = $lat; }
    public function setLng(?float $lng): void { $this->lng = $lng; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setReviewNote(?string $reviewNote): void { $this->reviewNote = $reviewNote; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setPlanName(string $planName): void { $this->planName = $planName; }
    public function setRankWeight(int $rankWeight): void { $this->rankWeight = $rankWeight; }
    public function setOwnerUsername(string $ownerUsername): void { $this->ownerUsername = $ownerUsername; }
    public function setOpenNow(bool $openNow): void { $this->openNow = $openNow; }
<<<<<<< HEAD
=======
    public function setClosingSoon(bool $closingSoon): void { $this->closingSoon = $closingSoon; }
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    public function setToday(int $today): void { $this->today = $today; }
    public function setTodayOpensAt(?string $todayOpensAt): void { $this->todayOpensAt = $todayOpensAt; }
    public function setTodayClosesAt(?string $todayClosesAt): void { $this->todayClosesAt = $todayClosesAt; }
    public function setDistanceKm(?float $distanceKm): void { $this->distanceKm = $distanceKm; }
<<<<<<< HEAD
=======
    public function setHomeDistanceKm(?float $km): void { $this->homeDistanceKm = $km; }
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed

    /**
     * A row of shops, with the joined columns plan_name, rank_weight, owner_username, today, today_opens, today_closes,
     * open_now and distance_km -> ShopModel.
     */
    public static function fromArray(array $row): self
    {
        $shop = new self();
        $shop->setId((int) ($row['id'] ?? 0));
        $shop->setOwnerId((int) ($row['owner_id'] ?? 0));
        $shop->setPlanId((int) ($row['plan_id'] ?? 0));
        $shop->setName((string) ($row['name'] ?? ''));
        $shop->setDescription(isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null);
        $shop->setAddress(isset($row['address']) && $row['address'] !== '' ? (string) $row['address'] : null);
        $shop->setPhone(isset($row['phone']) && $row['phone'] !== '' ? (string) $row['phone'] : null);
        $shop->setLogo(isset($row['logo']) && $row['logo'] !== '' ? (string) $row['logo'] : null);
        $shop->setCover(isset($row['cover']) && $row['cover'] !== '' ? (string) $row['cover'] : null);
        $shop->setLat(isset($row['lat']) ? (float) $row['lat'] : null);
        $shop->setLng(isset($row['lng']) ? (float) $row['lng'] : null);
        $shop->setStatus((string) ($row['status'] ?? 'pending'));
        $shop->setReviewNote(isset($row['review_note']) && $row['review_note'] !== '' ? (string) $row['review_note'] : null);
        $shop->setCreatedAt((string) ($row['created_at'] ?? ''));
        $shop->setPlanName((string) ($row['plan_name'] ?? ''));
        $shop->setRankWeight((int) ($row['rank_weight'] ?? 0));
        $shop->setOwnerUsername((string) ($row['owner_username'] ?? ''));
        $shop->setOpenNow((bool) ($row['open_now'] ?? false));
<<<<<<< HEAD
=======
        $shop->setClosingSoon((bool) ($row['closing_soon'] ?? false));
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
        $shop->setToday((int) ($row['today'] ?? 1));
        $shop->setTodayOpensAt(isset($row['today_opens']) ? (string) $row['today_opens'] : null);
        $shop->setTodayClosesAt(isset($row['today_closes']) ? (string) $row['today_closes'] : null);
        $shop->setDistanceKm(isset($row['distance_km']) ? (float) $row['distance_km'] : null);
<<<<<<< HEAD
=======
        $shop->setHomeDistanceKm(isset($row['home_distance_km']) ? (float) $row['home_distance_km'] : null);
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
        return $shop;
    }
}
