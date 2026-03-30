<?php

class Certificate
{
    private $certificateID;
    private $userID;
    private $name;
    private $certificateCategory;
    private $certificateType;
    private $issueDate;
    private $expiryDate;
    private $isValid;
    private $certificateImage;
    private $certificateImageBack;

    public function __construct()
    {
    }

    public function getCertificateID()
    {
        return $this->certificateID;
    }

    public function setCertificateID($certificateID)
    {
        $this->certificateID = $certificateID;
    }

    public function getUserID()
    {
        return $this->userID;
    }

    public function setUserID($userID)
    {
        $this->userID = $userID;
    }

    public function getName()
    {
        return $this->name;
    }

    public function setName($name)
    {
        $this->name = $name;
    }

    public function getCertificateCategory()
    {
        return $this->certificateCategory;
    }

    public function setCertificateCategory($certificateCategory)
    {
        $this->certificateCategory = $certificateCategory;
    }

    public function getCertificateType()
    {
        return $this->certificateType;
    }

    public function setCertificateType($certificateType)
    {
        $this->certificateType = $certificateType;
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

    public function getIsValid()
    {
        return $this->isValid;
    }

    public function setIsValid($isValid)
    {
        $this->isValid = $isValid;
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
}