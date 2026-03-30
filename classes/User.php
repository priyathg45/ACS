<?php

class User
{
    private $userID;
    private $firstName;
    private $lastName;
    private $email;
    private $phone;
    private $role;
    private $password;
    private $createdAt;
    private $updatedAt;
    private $status;
    private $profilePicture;
    private $lastLogin;
    private $super;
    private $vehicleCompliance;

    public function __construct($userID, $firstName, $lastName, $email, $phone, $role, $password, $createdAt, $updatedAt, $status = null, $profilePicture = null, $lastLogin = null, $super = null)
    {
        $this->userID = $userID;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->email = $email;
        $this->phone = $phone;
        $this->role = $role;
        $this->password = $password;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
        $this->status = $status;
        $this->profilePicture = $profilePicture;
        $this->lastLogin = $lastLogin;
        $this->super = $super;
        $this->vehicleCompliance = $vehicleCompliance;
    }

    public function getUserID() { return $this->userID; }
    public function setUserID($userID) { $this->userID = $userID; }

    public function getFirstName() { return $this->firstName; }
    public function setFirstName($firstName) { $this->firstName = $firstName; }

    public function getLastName() { return $this->lastName; }
    public function setLastName($lastName) { $this->lastName = $lastName; }

    public function getEmail() { return $this->email; }
    public function setEmail($email) { $this->email = $email; }

    public function getPhone() { return $this->phone; }
    public function setPhone($phone) { $this->phone = $phone; }

    public function getRole() { return $this->role; }
    public function setRole($role) { $this->role = $role; }

    public function getPassword() { return $this->password; }
    public function setPassword($password) { $this->password = $password; }

    public function getCreatedAt() { return $this->createdAt; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public function getUpdatedAt() { return $this->updatedAt; }
    public function setUpdatedAt($updatedAt) { $this->updatedAt = $updatedAt; }

    public function getStatus() { return $this->status; }
    public function setStatus($status) { $this->status = $status; }

    public function getProfilePicture() { return $this->profilePicture; }
    public function setProfilePicture($profilePicture) { $this->profilePicture = $profilePicture; }

    public function getLastLogin() { return $this->lastLogin; }
    public function setLastLogin($lastLogin) { $this->lastLogin = $lastLogin; }

    public function getSuper() { return $this->super; }
    public function setSuper($super) { $this->super = $super; }

     public function getVehicleCompliance() { return $this->vehicleCompliance; }
    public function setVehicleCompliance($vehicleCompliance) { $this->vehicleCompliance = $vehicleCompliance; }
}
?>