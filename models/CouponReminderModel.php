<?php
// S1 Achref - Model: one email reminder (one row of the table coupon_reminders).
// Only the data: private attributes, a constructor, getters and setters. No SQL here.

class CouponReminderModel
{
    private $id;
    private $couponId;
    private $userId;
    private $email;
    private $subject;
    private $message;
    private $status; // sent, simulated or failed
    private $error;

    public function __construct($couponId, $userId, $email, $subject, $message, $status, $error)
    {
        $this->couponId = $couponId;
        $this->userId = $userId;
        $this->email = $email;
        $this->subject = $subject;
        $this->message = $message;
        $this->status = $status;
        $this->error = $error;
    }

    public function getId() { return $this->id; }
    public function getCouponId() { return $this->couponId; }
    public function getUserId() { return $this->userId; }
    public function getEmail() { return $this->email; }
    public function getSubject() { return $this->subject; }
    public function getMessage() { return $this->message; }
    public function getStatus() { return $this->status; }
    public function getError() { return $this->error; }

    public function setId($id) { $this->id = $id; }
    public function setCouponId($couponId) { $this->couponId = $couponId; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setEmail($email) { $this->email = $email; }
    public function setSubject($subject) { $this->subject = $subject; }
    public function setMessage($message) { $this->message = $message; }
    public function setStatus($status) { $this->status = $status; }
    public function setError($error) { $this->error = $error; }
}
