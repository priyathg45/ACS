<?php

class ClientData
{
    private $id;
    private $clientId;
    private $clientSecret;
    private $createdAt;

    public function __construct($id, $clientId, $clientSecret, $createdAt)
    {
        $this->id = $id;
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->createdAt = $createdAt;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }

    public function getClientId() { return $this->clientId; }
    public function setClientId($clientId) { $this->clientId = $clientId; }

    public function getClientSecret() { return $this->clientSecret; }
    public function setClientSecret($clientSecret) { $this->clientSecret = $clientSecret; }

    public function getCreatedAt() { return $this->createdAt; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }
}
?>