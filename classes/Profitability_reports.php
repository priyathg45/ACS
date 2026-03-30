<?php

class ProfitabilityReport
{
    private $jobID;
    private $totalIncome;
    private $totalCost;

    public function __construct($jobID, $totalIncome, $totalCost)
    {
        $this->jobID = $jobID;
        $this->totalIncome = $totalIncome;
        $this->totalCost = $totalCost;
    }

    public function getJobID() {
        return $this->jobID;
    }

    public function setJobID($jobID) {
        $this->jobID = $jobID;
    }

    public function getTotalIncome() {
        return $this->totalIncome;
    }

    public function setTotalIncome($totalIncome) {
        $this->totalIncome = $totalIncome;
    }

    public function getTotalCost() {
        return $this->totalCost;
    }

    public function setTotalCost($totalCost) {
        $this->totalCost = $totalCost;
    }
}
