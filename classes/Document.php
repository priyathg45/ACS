<?php

class Document
{
    private $documentID;
    private $userID;
    private $odometerImage;
    private $licenseFrontImage;
    private $serviceStickerImage;
    private $frontExternalImage;
    private $rearExternalImage;
    private $driversSideExternalImage;
    private $passengerSideExternalImage;
    private $cabinInternalImage;
    private $cargoAreaRearInternalImage;
    private $cargoAreaDriverSideInternalImage;
    private $cargoAreaPassengerSideInternalImage;
    private $notes;
    private $uploadedAt;
    private $updatedAt;
    private $isVisible;
    private $expiryDate;

    public function __construct() {
    }

    public function getDocumentID() {
        return $this->documentID;
    }

    public function setDocumentID($documentID) {
        $this->documentID = $documentID;
    }

    public function getUserID() {
        return $this->userID;
    }

    public function setUserID($userID) {
        $this->userID = $userID;
    }

    public function getOdometerImage() {
        return $this->odometerImage;
    }

    public function setOdometerImage($odometerImage) {
        $this->odometerImage = $odometerImage;
    }

    public function getLicenseFrontImage() {
        return $this->licenseFrontImage;
    }

    public function setLicenseFrontImage($licenseFrontImage) {
        $this->licenseFrontImage = $licenseFrontImage;
    }

    public function getServiceStickerImage() {
        return $this->serviceStickerImage;
    }

    public function setServiceStickerImage($serviceStickerImage) {
        $this->serviceStickerImage = $serviceStickerImage;
    }

    public function getFrontExternalImage() {
        return $this->frontExternalImage;
    }

    public function setFrontExternalImage($frontExternalImage) {
        $this->frontExternalImage = $frontExternalImage;
    }

    public function getRearExternalImage() {
        return $this->rearExternalImage;
    }

    public function setRearExternalImage($rearExternalImage) {
        $this->rearExternalImage = $rearExternalImage;
    }

    public function getDriversSideExternalImage() {
        return $this->driversSideExternalImage;
    }

    public function setDriversSideExternalImage($driversSideExternalImage) {
        $this->driversSideExternalImage = $driversSideExternalImage;
    }

    public function getPassengerSideExternalImage() {
        return $this->passengerSideExternalImage;
    }

    public function setPassengerSideExternalImage($passengerSideExternalImage) {
        $this->passengerSideExternalImage = $passengerSideExternalImage;
    }

    public function getCabinInternalImage() {
        return $this->cabinInternalImage;
    }

    public function setCabinInternalImage($cabinInternalImage) {
        $this->cabinInternalImage = $cabinInternalImage;
    }

    public function getCargoAreaRearInternalImage() {
        return $this->cargoAreaRearInternalImage;
    }

    public function setCargoAreaRearInternalImage($cargoAreaRearInternalImage) {
        $this->cargoAreaRearInternalImage = $cargoAreaRearInternalImage;
    }

    public function getCargoAreaDriverSideInternalImage() {
        return $this->cargoAreaDriverSideInternalImage;
    }

    public function setCargoAreaDriverSideInternalImage($cargoAreaDriverSideInternalImage) {
        $this->cargoAreaDriverSideInternalImage = $cargoAreaDriverSideInternalImage;
    }

    public function getCargoAreaPassengerSideInternalImage() {
        return $this->cargoAreaPassengerSideInternalImage;
    }

    public function setCargoAreaPassengerSideInternalImage($cargoAreaPassengerSideInternalImage) {
        $this->cargoAreaPassengerSideInternalImage = $cargoAreaPassengerSideInternalImage;
    }

    public function getNotes() {
        return $this->notes;
    }

    public function setNotes($notes) {
        $this->notes = $notes;
    }

    public function getUploadedAt() {
        return $this->uploadedAt;
    }

    public function setUploadedAt($uploadedAt) {
        $this->uploadedAt = $uploadedAt;
    }

    public function getUpdatedAt() {
        return $this->updatedAt;
    }

    public function setUpdatedAt($updatedAt) {
        $this->updatedAt = $updatedAt;
    }

    public function getIsVisible() {
        return $this->isVisible;
    }

    public function setIsVisible($isVisible) {
        $this->isVisible = $isVisible;
    }

    public function getExpiryDate() {
        return $this->expiryDate;
    }

    public function setExpiryDate($expiryDate) {
        $this->expiryDate = $expiryDate;
    }
}