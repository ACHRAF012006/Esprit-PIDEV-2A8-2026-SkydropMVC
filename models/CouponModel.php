<?php
// S1 Achref - Model: one coupon (one row of the table coupons).
// Only the data: private attributes, a constructor, getters and setters. No SQL here.

class CouponModel
{
    private $id;
    private $code;
    private $typeId;       // link to coupon_types.id (the foreign key)
    private $value;        // a percentage or an amount in TND, null for free delivery
    private $minOrder;
    private $startsAt;
    private $endsAt;
    private $maxUses;      // null = no limit
    private $perUserLimit; // null = no limit
    private $isActive;
    private $createdBy;    // id of the admin who created it

    public function __construct($code, $typeId, $value, $minOrder, $startsAt, $endsAt, $maxUses, $perUserLimit, $isActive)
    {
        $this->code = $code;
        $this->typeId = $typeId;
        $this->value = $value;
        $this->minOrder = $minOrder;
        $this->startsAt = $startsAt;
        $this->endsAt = $endsAt;
        $this->maxUses = $maxUses;
        $this->perUserLimit = $perUserLimit;
        $this->isActive = $isActive;
    }

    public function getId() { return $this->id; }
    public function getCode() { return $this->code; }
    public function getTypeId() { return $this->typeId; }
    public function getValue() { return $this->value; }
    public function getMinOrder() { return $this->minOrder; }
    public function getStartsAt() { return $this->startsAt; }
    public function getEndsAt() { return $this->endsAt; }
    public function getMaxUses() { return $this->maxUses; }
    public function getPerUserLimit() { return $this->perUserLimit; }
    public function getIsActive() { return $this->isActive; }
    public function getCreatedBy() { return $this->createdBy; }

    public function setId($id) { $this->id = $id; }
    public function setCode($code) { $this->code = $code; }
    public function setTypeId($typeId) { $this->typeId = $typeId; }
    public function setValue($value) { $this->value = $value; }
    public function setMinOrder($minOrder) { $this->minOrder = $minOrder; }
    public function setStartsAt($startsAt) { $this->startsAt = $startsAt; }
    public function setEndsAt($endsAt) { $this->endsAt = $endsAt; }
    public function setMaxUses($maxUses) { $this->maxUses = $maxUses; }
    public function setPerUserLimit($perUserLimit) { $this->perUserLimit = $perUserLimit; }
    public function setIsActive($isActive) { $this->isActive = $isActive; }
    public function setCreatedBy($createdBy) { $this->createdBy = $createdBy; }
}
