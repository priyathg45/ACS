<?php
class ExternalSettings {
    private $id;
    private $googleMapsApiKey;
    private $updatedAt;

    public function getId() {
        return $this->id;
    }

    public function setId($id) {
        $this->id = $id;
    }

    public function getGoogleMapsApiKey() {
        return $this->googleMapsApiKey;
    }

    public function setGoogleMapsApiKey($googleMapsApiKey) {
        $this->googleMapsApiKey = $googleMapsApiKey;
    }

    public function getUpdatedAt() {
        return $this->updatedAt;
    }

    public function setUpdatedAt($updatedAt) {
        $this->updatedAt = $updatedAt;
    }
}
?>