<?php

class RequiredCertificate
{
    private $requiredCertificateID;
    private $name;
    private $isActive;
    private $createdAt;

    public function __construct()
    {
    }

    public function getRequiredCertificateID()
    {
        return $this->requiredCertificateID;
    }

    public function setRequiredCertificateID($requiredCertificateID)
    {
        $this->requiredCertificateID = $requiredCertificateID;
    }

    public function getName()
    {
        return $this->name;
    }

    public function setName($name)
    {
        $this->name = $name;
    }

    public function getIsActive()
    {
        return $this->isActive;
    }

    public function setIsActive($isActive)
    {
        $this->isActive = $isActive;
    }

    public function getCreatedAt()
    {
        return $this->createdAt;
    }

    public function setCreatedAt($createdAt)
    {
        $this->createdAt = $createdAt;
    }
}

class UserRequiredCertificateUpload
{
    private $uploadID;
    private $userID;
    private $requiredCertificateID;
    private $issueDate;
    private $expiryDate;
    private $certificateImage;
    private $certificateImageBack;
    private $uploadedAt;
    private $updatedAt;

    public function __construct()
    {
    }

    public function getUploadID()
    {
        return $this->uploadID;
    }

    public function setUploadID($uploadID)
    {
        $this->uploadID = $uploadID;
    }

    public function getUserID()
    {
        return $this->userID;
    }

    public function setUserID($userID)
    {
        $this->userID = $userID;
    }

    public function getRequiredCertificateID()
    {
        return $this->requiredCertificateID;
    }

    public function setRequiredCertificateID($requiredCertificateID)
    {
        $this->requiredCertificateID = $requiredCertificateID;
    }

    public function getIssueDate()
    {
        return $this->issueDate;
    }

    public function setIssueDate($issueDate)
    {
        $this->issueDate = $issueDate;
    }

    public function getExpiryDate()
    {
        return $this->expiryDate;
    }

    public function setExpiryDate($expiryDate)
    {
        $this->expiryDate = $expiryDate;
    }

    public function getCertificateImage()
    {
        return $this->certificateImage;
    }

    public function setCertificateImage($certificateImage)
    {
        $this->certificateImage = $certificateImage;
    }
     public function getCertificateImageBack()
    {
        return $this->certificateImageBack;
    }

    public function setCertificateImageBack($certificateImageBack)
    {
        $this->certificateImageBack = $certificateImageBack;
    }

    public function getUploadedAt()
    {
        return $this->uploadedAt;
    }

    public function setUploadedAt($uploadedAt)
    {
        $this->uploadedAt = $uploadedAt;
    }

    public function getUpdatedAt()
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt($updatedAt)
    {
        $this->updatedAt = $updatedAt;
    }
}