<?php

class Job
{
    private $jobID;
    private $title;
    private $description;
    private $projectID;
    private $location;
    private $date;
    private $jobStatus;
    private $safetySheet;

    public function __construct($jobID, $title, $description, $projectID, $location, $date, $jobStatus, $safetySheet)
    {
        $this->jobID = $jobID;
        $this->title = $title;
        $this->description = $description;
        $this->projectID = $projectID;
        $this->location = $location;
        $this->date = $date;
        $this->jobStatus = $jobStatus;
        $this->safetySheet = $safetySheet;
    }

    public function getJobID() {
        return $this->jobID;
    }

    public function setJobID($jobID) {
        $this->jobID = $jobID;
    }

    public function getTitle() {
        return $this->title;
    }

    public function setTitle($title) {
        $this->title = $title;
    }

    public function getDescription() {
        return $this->description;
    }

    public function setDescription($description) {
        $this->description = $description;
    }

    public function getProjectID() {
        return $this->projectID;
    }

    public function setProjectID($projectID) {
        $this->projectID = $projectID;
    }

    public function getLocation() {
        return $this->location;
    }

    public function setLocation($location) {
        $this->location = $location;
    }

    public function getDate() {
        return $this->date;
    }

    public function setDate($date) {
        $this->date = $date;
    }

    public function getJobStatus() {
        return $this->jobStatus;
    }

    public function setJobStatus($jobStatus) {
        $this->jobStatus = $jobStatus;
    }

    public function getSafetySheet() {
        return $this->safetySheet;
    }

    public function setSafetySheet($safetySheet) {
        $this->safetySheet = $safetySheet;
    }
}
