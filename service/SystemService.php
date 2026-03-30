<?php
require_once __DIR__ . '/../classes/Database.php';
class SystemService
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    public function logEvent($tableName, $operation, $recordId, $userFullName, $oldData = null, $newData = null, $additionalInfo = null)
    {
        $this->db->query('INSERT INTO systemlog (TableName, Operation, RecordID, OldData, NewData, UserName, UserFullName, LogDateTime, AdditionalInfo)
                          VALUES (:tableName, :operation, :recordId, :oldData, :newData, :userName, :userFullName, CURRENT_TIMESTAMP, :additionalInfo)');
        $this->db->bind(':tableName', $tableName);
        $this->db->bind(':operation', $operation);
        $this->db->bind(':recordId', $recordId);
        $this->db->bind(':oldData', $oldData ? json_encode($oldData) : null);
        $this->db->bind(':newData', $newData ? json_encode($newData) : null);
        $this->db->bind(':userName', $_SESSION['user_email'] ?? 'Unknown');
        $this->db->bind(':userFullName', $userFullName ?? 'Unknown');
        $this->db->bind(':additionalInfo', $additionalInfo);
        return $this->db->execute();
    }


    
    public function encodeData($data)
    {
        return base64_encode(json_encode($data));
    }


    public function decodeData($data)
    {
        return json_decode(base64_decode($data), true);
    }


    public function getCurrentUserId()
    {
        return $_SESSION['user_id'] ?? null;
    }


    public function isUserLoggedIn()
    {
        return isset($_SESSION['user_id']);
    }
}