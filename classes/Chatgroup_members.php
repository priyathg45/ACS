<?php

class ChatGroupMember
{
    private $groupID;
    private $userID;

    public function __construct($groupID, $userID)
    {
        $this->groupID = $groupID;
        $this->userID = $userID;
    }

    public function getGroupID() {
        return $this->groupID;
    }

    public function setGroupID($groupID) {
        $this->groupID = $groupID;
    }

    public function getUserID() {
        return $this->userID;
    }

    public function setUserID($userID) {
        $this->userID = $userID;
    }
}
