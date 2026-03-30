<?php

class JobAssignment
{
    private $jobID;
    private $userID;

    public function __construct($jobID, $userID)
    {
        $this->jobID = $jobID;
        $this->userID = $userID;
    }

    public function getJobID() {
        return $this->jobID;
    }

    public function setJobID($jobID) {
        $this->jobID = $jobID;
    }

    public function getUserID() {
        return $this->userID;
    }

    public function setUserID($userID) {
        $this->userID = $userID;
    }
}
