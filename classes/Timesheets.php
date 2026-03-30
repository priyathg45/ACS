<?php

class Timesheet
{
    private $timesheetID;
    private $userID;
    private $start;
    private $regularHours;
    private $overtimeHours;
    private $expenses;

    public function __construct($timesheetID, $userID, $start, $regularHours, $overtimeHours, $expenses)
    {
        $this->timesheetID = $timesheetID;
        $this->userID = $userID;
        $this->start = $start;
        $this->regularHours = $regularHours;
        $this->overtimeHours = $overtimeHours;
        $this->expenses = $expenses;
    }

    public function getTimesheetID() {
        return $this->timesheetID;
    }

    public function setTimesheetID($timesheetID) {
        $this->timesheetID = $timesheetID;
    }

    public function getUserID() {
        return $this->userID;
    }

    public function setUserID($userID) {
        $this->userID = $userID;
    }

    public function getStart() {
        return $this->start;
    }

    public function setStart($start) {
        $this->start = $start;
    }

    public function getRegularHours() {
        return $this->regularHours;
    }

    public function setRegularHours($regularHours) {
        $this->regularHours = $regularHours;
    }

    public function getOvertimeHours() {
        return $this->overtimeHours;
    }

    public function setOvertimeHours($overtimeHours) {
        $this->overtimeHours = $overtimeHours;
    }

    public function getExpenses() {
        return $this->expenses;
    }

    public function setExpenses($expenses) {
        $this->expenses = $expenses;
    }
}
