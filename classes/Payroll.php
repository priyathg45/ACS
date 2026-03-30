<?php

class Payroll
{
    private $payrollID;
    private $userID;
    private $payPeriod;
    private $regularPay;
    private $overtimePay;
    private $totalPay;

    public function __construct($payrollID, $userID, $payPeriod, $regularPay, $overtimePay, $totalPay)
    {
        $this->payrollID = $payrollID;
        $this->userID = $userID;
        $this->payPeriod = $payPeriod;
        $this->regularPay = $regularPay;
        $this->overtimePay = $overtimePay;
        $this->totalPay = $totalPay;
    }

    public function getPayrollID() {
        return $this->payrollID;
    }

    public function setPayrollID($payrollID) {
        $this->payrollID = $payrollID;
    }

    public function getUserID() {
        return $this->userID;
    }

    public function setUserID($userID) {
        $this->userID = $userID;
    }

    public function getPayPeriod() {
        return $this->payPeriod;
    }

    public function setPayPeriod($payPeriod) {
        $this->payPeriod = $payPeriod;
    }

    public function getRegularPay() {
        return $this->regularPay;
    }

    public function setRegularPay($regularPay) {
        $this->regularPay = $regularPay;
    }

    public function getOvertimePay() {
        return $this->overtimePay;
    }

    public function setOvertimePay($overtimePay) {
        $this->overtimePay = $overtimePay;
    }

    public function getTotalPay() {
        return $this->totalPay;
    }

    public function setTotalPay($totalPay) {
        $this->totalPay = $totalPay;
    }
}
