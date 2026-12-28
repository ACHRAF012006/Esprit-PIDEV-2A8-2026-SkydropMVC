<?php
// S1 Achref - Model: one use of a coupon by a customer (one row of the table coupon_uses).
// Only the data: private attributes, a constructor, getters and setters. No SQL here.

class CouponUseModel
{
    private $id;
    private $couponId;
    private $userId;
    private $orderId;
    private $discount;

    public function __construct($couponId, $userId, $orderId, $discount)
    {
        $this->couponId = $couponId;
        $this->userId = $userId;
        $this->orderId = $orderId;
        $this->discount = $discount;
    }

    public function getId() { return $this->id; }
    public function getCouponId() { return $this->couponId; }
    public function getUserId() { return $this->userId; }
    public function getOrderId() { return $this->orderId; }
    public function getDiscount() { return $this->discount; }

    public function setId($id) { $this->id = $id; }
    public function setCouponId($couponId) { $this->couponId = $couponId; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setOrderId($orderId) { $this->orderId = $orderId; }
    public function setDiscount($discount) { $this->discount = $discount; }
}
