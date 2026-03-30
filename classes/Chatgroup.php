<?php

class ChatGroup
{
    private $groupID;
    private $name;

    public function __construct($groupID, $name)
    {
        $this->groupID = $groupID;
        $this->name = $name;
    }

    public function getGroupID() {
        return $this->groupID;
    }

    public function setGroupID($groupID) {
        $this->groupID = $groupID;
    }

    public function getName() {
        return $this->name;
    }

    public function setName($name) {
        $this->name = $name;
    }
}
