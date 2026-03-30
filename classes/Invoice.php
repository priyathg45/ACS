<?php

class Invoice
{
    private $invoiceID;
    private $userID;
    private $week;
    private $amount;
    private $status;
    private $linkedPhotoObject;

    public function __construct($invoiceID, $userID, $week, $amount, $status, $linkedPhotoObject)
    {
        $this->invoiceID = $invoiceID;
        $this->userID = $userID;
        $this->week = $week;
        $this->amount = $amount;
        $this->status = $status;
        $this->linkedPhotoObject = $linkedPhotoObject;
    }

    public function getInvoiceID() {
        return $this->invoiceID;
    }

    public function setInvoiceID($invoiceID) {
        $this->invoiceID = $invoiceID;
    }

    public function getUserID() {
        return $this->userID;
    }

    public function setUserID($userID) {
        $this->userID = $userID;
    }

    public function getWeek() {
        return $this->week;
    }

    public function setWeek($week) {
        $this->week = $week;
    }

    public function getAmount() {
        return $this->amount;
    }

    public function setAmount($amount) {
        $this->amount = $amount;
    }

    public function getStatus() {
        return $this->status;
    }

    public function setStatus($status) {
        $this->status = $status;
    }

    public function getLinkedPhotoObject() {
        return $this->linkedPhotoObject;
    }

    public function setLinkedPhotoObject($linkedPhotoObject) {
        $this->linkedPhotoObject = $linkedPhotoObject;
    }
}
