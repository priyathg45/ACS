<?php

class Project
{
    private $projectID;
    private $name;
    private $description;
    private $clientName;
    private $startDate;
    private $endDate;
    private $budget;
    private $totalCost;
    private $totalProfit;
    private $createdAt;
    private $updatedAt;

    public function __construct($projectID, $name, $description, $clientName, $startDate, $endDate, $budget, $totalCost, $totalProfit, $createdAt, $updatedAt)
    {
        $this->projectID = $projectID;
        $this->name = $name;
        $this->description = $description;
        $this->clientName = $clientName;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->budget = $budget;
        $this->totalCost = $totalCost;
        $this->totalProfit = $totalProfit;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function getProjectID() {
        return $this->projectID;
    }

    public function setProjectID($projectID) {
        $this->projectID = $projectID;
    }

    public function getName() {
        return $this->name;
    }

    public function setName($name) {
        $this->name = $name;
    }

    public function getDescription() {
        return $this->description;
    }

    public function setDescription($description) {
        $this->description = $description;
    }

    public function getClientName() {
        return $this->clientName;
    }

    public function setClientName($clientName) {
        $this->clientName = $clientName;
    }

    public function getStartDate() {
        return $this->startDate;
    }

    public function setStartDate($startDate) {
        $this->startDate = $startDate;
    }

    public function getEndDate() {
        return $this->endDate;
    }

    public function setEndDate($endDate) {
        $this->endDate = $endDate;
    }

    public function getBudget() {
        return $this->budget;
    }

    public function setBudget($budget) {
        $this->budget = $budget;
    }

    public function getTotalCost() {
        return $this->totalCost;
    }

    public function setTotalCost($totalCost) {
        $this->totalCost = $totalCost;
    }

    public function getTotalProfit() {
        return $this->totalProfit;
    }

    public function setTotalProfit($totalProfit) {
        $this->totalProfit = $totalProfit;
    }

    public function getCreatedAt() {
        return $this->createdAt;
    }

    public function setCreatedAt($createdAt) {
        $this->createdAt = $createdAt;
    }

    public function getUpdatedAt() {
        return $this->updatedAt;
    }

    public function setUpdatedAt($updatedAt) {
        $this->updatedAt = $updatedAt;
    }
}
