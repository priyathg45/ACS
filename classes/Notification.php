<?php

class Notification
{
    private $notificationID;
    private $userID;
    private $message;
    private $type;
    private $targetPage;
    private $isRead;
    private $createdAt;
    private $updatedAt;

    public function __construct($notificationID, $userID, $message, $type, $targetPage, $isRead, $createdAt, $updatedAt)
    {
        $this->notificationID = $notificationID;
        $this->userID = $userID;
        $this->message = $message;
        $this->type = $type;
        $this->targetPage = $targetPage;
        $this->isRead = $isRead;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function getNotificationID() {
        return $this->notificationID;
    }

    public function setNotificationID($notificationID) {
        $this->notificationID = $notificationID;
    }

    public function getUserID() {
        return $this->userID;
    }

    public function setUserID($userID) {
        $this->userID = $userID;
    }

    public function getMessage() {
        return $this->message;
    }

    public function setMessage($message) {
        $this->message = $message;
    }

    public function getType() {
        return $this->type;
    }

    public function setType($type) {
        $this->type = $type;
    }

    public function getTargetPage() {
        return $this->targetPage;
    }

    public function setTargetPage($targetPage) {
        $this->targetPage = $targetPage;
    }

    public function getIsRead() {
        return $this->isRead;
    }

    public function setIsRead($isRead) {
        $this->isRead = $isRead;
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
