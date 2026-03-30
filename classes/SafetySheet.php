<?php

class SafetySheet {
    private $safetySheetID;
    private $jobID;
    private $userID;
    private $fileName;
    private $filePath;
    private $uploadDate;

    public function getSafetySheetID() {
        return $this->safetySheetID;
    }

    public function setSafetySheetID($safetySheetID) {
        $this->safetySheetID = $safetySheetID;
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

    public function getFileName() {
        return $this->fileName;
    }

    public function setFileName($fileName) {
        $this->fileName = $fileName;
    }

    public function getFilePath() {
        return $this->filePath;
    }

    public function setFilePath($filePath) {
        $this->filePath = $filePath;
    }

    public function getUploadDate() {
        return $this->uploadDate;
    }

    public function setUploadDate($uploadDate) {
        $this->uploadDate = $uploadDate;
    }
}