<?php

/**
 * S5 Karim - One ad (a row of ads). It also holds values that come from the JOINs of the controllers:
 * placementName (ad_placements.name) and advertiserName (users.full_name), and the click-through rate computed by
 * the SQL (ctr = clicks / views x 100). The lists of statuses, areas, durations and payment methods are constants
 * here so that the controllers (checks) and the views (labels) use the same values.
 * Only private attributes, getters / setters and fromArray(). No SQL and no logic: they are in the controllers.
 */
final class AdModel
{
    /** Status keys stored in ads.status, with their labels. */
    public const STATUSES = [
        'pending'   => 'Pending',
        'approved'  => 'Approved',
        'active'    => 'Active',
        'rejected'  => 'Rejected',
        'expired'   => 'Expired',
        'suspended' => 'Suspended',
    ];

    /** What each status means, shown under the status tag. */
    public const STATUS_HELP = [
        'pending'   => 'Waiting for an administrator.',
        'approved'  => 'Accepted, not shown yet.',
        'active'    => 'Shown on the site now.',
        'rejected'  => 'Refused by an administrator.',
        'expired'   => 'Its last day is over.',
        'suspended' => 'Stopped by an administrator.',
    ];

    /** The durations an advertiser can choose, in days. */
    public const DURATIONS = [7, 15, 30];

    /** Geographical areas: the whole country or one of the 24 governorates. */
    public const AREAS = [
        'All Tunisia', 'Ariana', 'Beja', 'Ben Arous', 'Bizerte', 'Gabes', 'Gafsa', 'Jendouba', 'Kairouan', 'Kasserine',
        'Kebili', 'Kef', 'Mahdia', 'Manouba', 'Medenine', 'Monastir', 'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana',
        'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan',
    ];

    /** Simulated payment methods (no card number is ever asked). */
    public const PAYMENT_METHODS = [
        'card'     => 'Bank card',
        'd17'      => 'D17 mobile wallet',
        'transfer' => 'Bank transfer',
    ];

    /** Labels of every payment_method that can be stored: the methods above, and 'wallet' (paid from My wallet, Mili). */
    public const PAYMENT_LABELS = self::PAYMENT_METHODS + ['wallet' => 'SKYDROP wallet'];

    private int $id = 0;
    private int $advertiserId = 0;
    private int $placementId = 0;
    private string $title = '';
    private string $description = '';
    private ?string $image = null;
    private ?string $link = null;
    private string $area = 'All Tunisia';
    private int $durationDays = 0;
    private string $startsAt = '';
    private string $endsAt = '';
    private float $totalPrice = 0.0;
    private string $status = 'pending';
    private ?string $reviewNote = null;
    private string $paymentStatus = 'unpaid';
    private ?string $paymentMethod = null;
    private ?string $paymentRef = null;
    private ?string $paidAt = null;
    private int $views = 0;
    private int $clicks = 0;
    private string $createdAt = '';
    private string $placementName = '';
    private string $advertiserName = '';
    private float $ctr = 0.0;

    public function getId(): int { return $this->id; }
    public function getAdvertiserId(): int { return $this->advertiserId; }
    public function getPlacementId(): int { return $this->placementId; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getImage(): ?string { return $this->image; }
    public function getLink(): ?string { return $this->link; }
    public function getArea(): string { return $this->area; }
    public function getDurationDays(): int { return $this->durationDays; }
    public function getStartsAt(): string { return $this->startsAt; }
    public function getEndsAt(): string { return $this->endsAt; }
    public function getTotalPrice(): float { return $this->totalPrice; }
    public function getStatus(): string { return $this->status; }
    public function getReviewNote(): ?string { return $this->reviewNote; }
    public function getPaymentStatus(): string { return $this->paymentStatus; }
    public function getPaymentMethod(): ?string { return $this->paymentMethod; }
    public function getPaymentRef(): ?string { return $this->paymentRef; }
    public function getPaidAt(): ?string { return $this->paidAt; }
    public function getViews(): int { return $this->views; }
    public function getClicks(): int { return $this->clicks; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getPlacementName(): string { return $this->placementName; }
    public function getAdvertiserName(): string { return $this->advertiserName; }
    public function getCtr(): float { return $this->ctr; }

    public function isPaid(): bool { return $this->paymentStatus === 'paid'; }
    /** The label of the status, for example "Pending". */
    public function getStatusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function getStatusHelp(): string { return self::STATUS_HELP[$this->status] ?? ''; }
    public function getPaymentMethodLabel(): string { return self::PAYMENT_LABELS[$this->paymentMethod ?? ''] ?? ''; }

    public function setId(int $id): void { $this->id = $id; }
    public function setAdvertiserId(int $advertiserId): void { $this->advertiserId = $advertiserId; }
    public function setPlacementId(int $placementId): void { $this->placementId = $placementId; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setImage(?string $image): void { $this->image = $image; }
    public function setLink(?string $link): void { $this->link = $link; }
    public function setArea(string $area): void { $this->area = $area; }
    public function setDurationDays(int $durationDays): void { $this->durationDays = $durationDays; }
    public function setStartsAt(string $startsAt): void { $this->startsAt = $startsAt; }
    public function setEndsAt(string $endsAt): void { $this->endsAt = $endsAt; }
    public function setTotalPrice(float $totalPrice): void { $this->totalPrice = $totalPrice; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setReviewNote(?string $reviewNote): void { $this->reviewNote = $reviewNote; }
    public function setPaymentStatus(string $paymentStatus): void { $this->paymentStatus = $paymentStatus; }
    public function setPaymentMethod(?string $paymentMethod): void { $this->paymentMethod = $paymentMethod; }
    public function setPaymentRef(?string $paymentRef): void { $this->paymentRef = $paymentRef; }
    public function setPaidAt(?string $paidAt): void { $this->paidAt = $paidAt; }
    public function setViews(int $views): void { $this->views = $views; }
    public function setClicks(int $clicks): void { $this->clicks = $clicks; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setPlacementName(string $placementName): void { $this->placementName = $placementName; }
    public function setAdvertiserName(string $advertiserName): void { $this->advertiserName = $advertiserName; }
    public function setCtr(float $ctr): void { $this->ctr = $ctr; }

    /** A row of ads, with the optional JOIN columns placement_name, advertiser_name and the computed ctr -> AdModel. */
    public static function fromArray(array $row): self
    {
        $ad = new self();
        $ad->setId((int) ($row['id'] ?? 0));
        $ad->setAdvertiserId((int) ($row['advertiser_id'] ?? 0));
        $ad->setPlacementId((int) ($row['placement_id'] ?? 0));
        $ad->setTitle((string) ($row['title'] ?? ''));
        $ad->setDescription((string) ($row['description'] ?? ''));
        $ad->setImage(isset($row['image']) && $row['image'] !== '' ? (string) $row['image'] : null);
        $ad->setLink(isset($row['link']) && $row['link'] !== '' ? (string) $row['link'] : null);
        $ad->setArea((string) ($row['area'] ?? 'All Tunisia'));
        $ad->setDurationDays((int) ($row['duration_days'] ?? 0));
        $ad->setStartsAt((string) ($row['starts_at'] ?? ''));
        $ad->setEndsAt((string) ($row['ends_at'] ?? ''));
        $ad->setTotalPrice((float) ($row['total_price'] ?? 0));
        $ad->setStatus((string) ($row['status'] ?? 'pending'));
        $ad->setReviewNote(isset($row['review_note']) && $row['review_note'] !== '' ? (string) $row['review_note'] : null);
        $ad->setPaymentStatus((string) ($row['payment_status'] ?? 'unpaid'));
        $ad->setPaymentMethod(isset($row['payment_method']) ? (string) $row['payment_method'] : null);
        $ad->setPaymentRef(isset($row['payment_ref']) ? (string) $row['payment_ref'] : null);
        $ad->setPaidAt(isset($row['paid_at']) ? (string) $row['paid_at'] : null);
        $ad->setViews((int) ($row['views'] ?? 0));
        $ad->setClicks((int) ($row['clicks'] ?? 0));
        $ad->setCreatedAt((string) ($row['created_at'] ?? ''));
        $ad->setPlacementName((string) ($row['placement_name'] ?? ''));
        $ad->setAdvertiserName((string) ($row['advertiser_name'] ?? ''));
        $ad->setCtr((float) ($row['ctr'] ?? 0));
        return $ad;
    }
}
