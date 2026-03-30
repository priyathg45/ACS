<?php

class Dashboard
{
    private $dashboardID;
    private $userID;
    private $balance;
    private $type;

    public function __construct($dashboardID, $userID, $balance, $type)
    {
        $this->dashboardID = $dashboardID;
        $this->userID = $userID;
        $this->balance = $balance;
        $this->type = $type;
    }

    public function getDashboardID() {
        return $this->dashboardID;
    }

    public function setDashboardID($dashboardID) {
        $this->dashboardID = $dashboardID;
    }

    public function getUserID() {
        return $this->userID;
    }

    public function setUserID($userID) {
        $this->userID = $userID;
    }

    public function getBalance() {
        return $this->balance;
    }

    public function setBalance($balance) {
        $this->balance = $balance;
    }

    public function getType() {
        return $this->type;
    }

    public function setType($type) {
        $this->type = $type;
    }
}
