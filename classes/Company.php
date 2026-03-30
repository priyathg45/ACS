<?php
class Company
{
    private $companyID;
    private $name;
    private $address_street;
    private $address_city;
    private $address_state;
    private $address_postal_code;
    private $address_country;
    private $email;
    private $phone;
    private $company_type;
    private $abn_acn;
    private $status;
    private $subcontractorID;
    private $subcontractorFirstName;
    private $subcontractorLastName;
    private $xero_contact_id;
    private $createdAt;
    private $updatedAt;

    public function __construct(
        $companyID,
        $name,
        $address_street,
        $address_city,
        $address_state,
        $address_postal_code,
        $address_country,
        $email,
        $phone,
        $company_type,
        $abn_acn,
        $status,
        $subcontractorID,
        $subcontractorFirstName,
        $subcontractorLastName,
        $xero_contact_id,
        $createdAt,
        $updatedAt
    ) {
        $this->companyID = $companyID;
        $this->name = $name;
        $this->address_street = $address_street;
        $this->address_city = $address_city;
        $this->address_state = $address_state;
        $this->address_postal_code = $address_postal_code;
        $this->address_country = $address_country;
        $this->email = $email;
        $this->phone = $phone;
        $this->company_type = $company_type;
        $this->abn_acn = $abn_acn;
        $this->status = $status;
        $this->subcontractorID = $subcontractorID;
        $this->subcontractorFirstName = $subcontractorFirstName;
        $this->subcontractorLastName = $subcontractorLastName;
        $this->xero_contact_id = $xero_contact_id;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function getCompanyID() { return $this->companyID; }
    public function setCompanyID($companyID) { $this->companyID = $companyID; }

    public function getName() { return $this->name; }
    public function setName($name) { $this->name = $name; }

    public function getAddressStreet() { return $this->address_street; }
    public function setAddressStreet($address_street) { $this->address_street = $address_street; }

    public function getAddressCity() { return $this->address_city; }
    public function setAddressCity($address_city) { $this->address_city = $address_city; }

    public function getAddressState() { return $this->address_state; }
    public function setAddressState($address_state) { $this->address_state = $address_state; }

    public function getAddressPostalCode() { return $this->address_postal_code; }
    public function setAddressPostalCode($address_postal_code) { $this->address_postal_code = $address_postal_code; }

    public function getAddressCountry() { return $this->address_country; }
    public function setAddressCountry($address_country) { $this->address_country = $address_country; }

    public function getEmail() { return $this->email; }
    public function setEmail($email) { $this->email = $email; }

    public function getPhone() { return $this->phone; }
    public function setPhone($phone) { $this->phone = $phone; }

    public function getCompanyType() { return $this->company_type; }
    public function setCompanyType($company_type) { $this->company_type = $company_type; }

    public function getAbnAcn() { return $this->abn_acn; }
    public function setAbnAcn($abn_acn) { $this->abn_acn = $abn_acn; }

    public function getStatus() { return $this->status; }
    public function setStatus($status) { $this->status = $status; }

    public function getSubcontractorID() { return $this->subcontractorID; }
    public function setSubcontractorID($subcontractorID) { $this->subcontractorID = $subcontractorID; }

    public function getSubcontractorFirstName() { return $this->subcontractorFirstName; }
    public function setSubcontractorFirstName($subcontractorFirstName) { $this->subcontractorFirstName = $subcontractorFirstName; }

    public function getSubcontractorLastName() { return $this->subcontractorLastName; }
    public function setSubcontractorLastName($subcontractorLastName) { $this->subcontractorLastName = $subcontractorLastName; }

    public function getXeroContactId() { return $this->xero_contact_id; }
    public function setXeroContactId($xero_contact_id) { $this->xero_contact_id = $xero_contact_id; }

    public function getCreatedAt() { return $this->createdAt; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public function getUpdatedAt() { return $this->updatedAt; }
    public function setUpdatedAt($updatedAt) { $this->updatedAt = $updatedAt; }
}