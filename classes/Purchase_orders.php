<?php

class PurchaseOrder
{
    private $orderID;
    private $jobID;
    private $subcontractorID;
    private $amount;

    public function __construct($orderID, $jobID, $subcontractorID, $amount)
    {
        $this->orderID = $orderID;
        $this->jobID = $jobID;
        $this->subcontractorID = $subcontractorID;
        $this->amount = $amount;
    }

    public function getOrderID() {
        return $this->orderID;
    }

    public function setOrderID($orderID) {
        $this->orderID = $orderID;
    }

    public function getJobID() {
        return $this->jobID;
    }

    public function setJobID($jobID) {
        $this->jobID = $jobID;
    }

    public function getSubcontractorID() {
        return $this->subcontractorID;
    }

    public function setSubcontractorID($subcontractorID) {
        $this->subcontractorID = $subcontractorID;
    }

    public function getAmount() {
        return $this->amount;
    }

    public function setAmount($amount) {
        $this->amount = $amount;
    }
}
