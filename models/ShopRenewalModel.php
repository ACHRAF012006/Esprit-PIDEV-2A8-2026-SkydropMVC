<?php

/** S2 Mili. One owner's agreed renewal schedule from shop_renewals. */
final class ShopRenewalModel
{
    private int $shopId;
    private int $planId;
    private float $agreedPrice;
    private int $billingDay;
    private string $nextDue;

    public function getShopId(): int { return $this->shopId; }
    public function getPlanId(): int { return $this->planId; }
    public function getAgreedPrice(): float { return $this->agreedPrice; }
    public function getBillingDay(): int { return $this->billingDay; }
    public function getNextDue(): string { return $this->nextDue; }

    public function setShopId(int $id): void { $this->shopId = $id; }
    public function setPlanId(int $id): void { $this->planId = $id; }
    public function setAgreedPrice(float $price): void { $this->agreedPrice = $price; }
    public function setBillingDay(int $day): void { $this->billingDay = $day; }
    public function setNextDue(string $date): void { $this->nextDue = $date; }

    public static function fromArray(array $row): self
    {
        $schedule = new self();
        $schedule->setShopId((int) $row['shop_id']);
        $schedule->setPlanId((int) $row['plan_id']);
        $schedule->setAgreedPrice((float) $row['agreed_price']);
        $schedule->setBillingDay((int) $row['billing_day']);
        $schedule->setNextDue($row['next_due']);
        return $schedule;
    }
}
