<?php

class System
{
    // Function to encrypt password
    public function encryptPassword($password)
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    // Function to encrypt data (base64 encoding in this case)
    public function encryptData($data)
    {
        return base64_encode($data);
    }

    // Function to decrypt data
    public function decryptData($data)
    {
        return base64_decode($data);
    }

    // Function to check if user is logged in
    public function isLoggedIn()
    {
        return isset($_SESSION['user_id']);
    }

    // Function to check if the user is an admin
    public function isAdmin()
    {
        return isset($_SESSION['user_id']) && $_SESSION['user_role'] == 'admin';
    }

    // Function to check if the user is a supervisor
    public function isSupervisor()
    {
        return isset($_SESSION['user_id']) && $_SESSION['user_role'] == 'supervisor';
    }

    // Function to check if the user is a worker
    public function isWorker()
    {
        return isset($_SESSION['user_id']) && $_SESSION['user_role'] == 'worker';
    }

    // Function to check if the user is inactive
    public function isInactive()
    {
        return isset($_SESSION['user_id']) && $_SESSION['user_status'] == 'inactive';
    }
    
    // Add more role-based or status checks as needed (e.g., for other user types)
}