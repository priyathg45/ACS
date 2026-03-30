<?php

class Message
{
    private $messageID;
    private $groupID;
    private $senderID;
    private $content;
    private $timestamp;

    public function __construct($messageID, $groupID, $senderID, $content, $timestamp)
    {
        $this->messageID = $messageID;
        $this->groupID = $groupID;
        $this->senderID = $senderID;
        $this->content = $content;
        $this->timestamp = $timestamp;
    }

    public function getMessageID() {
        return $this->messageID;
    }

    public function setMessageID($messageID) {
        $this->messageID = $messageID;
    }

    public function getGroupID() {
        return $this->groupID;
    }

    public function setGroupID($groupID) {
        $this->groupID = $groupID;
    }

    public function getSenderID() {
        return $this->senderID;
    }

    public function setSenderID($senderID) {
        $this->senderID = $senderID;
    }

    public function getContent() {
        return $this->content;
    }

    public function setContent($content) {
        $this->content = $content;
    }

    public function getTimestamp() {
        return $this->timestamp;
    }

    public function setTimestamp($timestamp) {
        $this->timestamp = $timestamp;
    }
}
