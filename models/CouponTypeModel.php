<?php
// S1 Achref - Model: one coupon type (one row of the table coupon_types).
// Only the data: private attributes, a constructor, getters and setters. No SQL here.

class CouponTypeModel
{
    private $id;
    private $keyName;     // percent, fixed or free_delivery
    private $name;
    private $description;
    private $needsValue;  // 1 = the coupons of this type need a value, 0 = no value (free delivery)
    private $isActive;

    public function __construct($keyName, $name, $description, $needsValue, $isActive)
    {
        $this->keyName = $keyName;
        $this->name = $name;
        $this->description = $description;
        $this->needsValue = $needsValue;
        $this->isActive = $isActive;
    }

    public function getId() { return $this->id; }
    public function getKeyName() { return $this->keyName; }
    public function getName() { return $this->name; }
    public function getDescription() { return $this->description; }
    public function getNeedsValue() { return $this->needsValue; }
    public function getIsActive() { return $this->isActive; }

    public function setId($id) { $this->id = $id; }
    public function setKeyName($keyName) { $this->keyName = $keyName; }
    public function setName($name) { $this->name = $name; }
    public function setDescription($description) { $this->description = $description; }
    public function setNeedsValue($needsValue) { $this->needsValue = $needsValue; }
    public function setIsActive($isActive) { $this->isActive = $isActive; }
}
