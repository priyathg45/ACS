<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Certificate.php';
require_once  __DIR__ . '/../service/SystemService.php';
require_once __DIR__ . '/../service/UserService.php';

class CertificateService
{
    private $db;
     Public SystemService $systemService;
     private UserService $userService;

    public function __construct()
    {
        $this->db = new Database();
         $this->systemService = new SystemService();
         $this->userService = new UserService();

    }

    // Add a new certificate
    public function addCertificate(Certificate $certificate)
    {
        // Validate Renewable certificate has expiry date
        if ($certificate->getCertificateType() === 'Renewable' && empty($certificate->getExpiryDate())) {
            throw new Exception('Expiry date is required for Renewable certificates');
        }

        $this->db->query('
           INSERT INTO certificates (userID, name, certificateCategory, certificateType, issueDate, expiryDate, certificateImage, certificateImageBack) 
            VALUES (:userID, :name, :certificateCategory, :certificateType, :issueDate, :expiryDate, :certificateImage, :certificateImageBack)
        ');

        //

        // Determine the expiry date to bind
        $expiryDateToBind = $certificate->getExpiryDate();
        // If expiryDate is an empty string, set it to null for the database
        if (empty($expiryDateToBind)) {
            $expiryDateToBind = null;
        }


        $this->db->bind(':userID', $certificate->getUserID());
        $this->db->bind(':name', $certificate->getName());
        $this->db->bind(':certificateCategory', $certificate->getCertificateCategory());
        $this->db->bind(':certificateType', $certificate->getCertificateType());
        $this->db->bind(':issueDate', $certificate->getIssueDate());
        $this->db->bind(':expiryDate', $expiryDateToBind);
        $this->db->bind(':certificateImage', $certificate->getCertificateImage());
        $this->db->bind(':certificateImageBack', $certificate->getCertificateImageBack());

     if ($this->db->execute()) {
    $user = $this->userService->getUserById($certificate->getUserID());
    $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';

    $this->systemService->logEvent(
        'certificates',
        'CREATE',
        $this->db->lastInsertId(),
        $fullName,
        null,
        [
            'userID' => $certificate->getUserID(),
            'name' => $certificate->getName(),
            'certificateCategory' => $certificate->getCertificateCategory(),
            'certificateType' => $certificate->getCertificateType(),
            'issueDate' => $certificate->getIssueDate(),
            'expiryDate' => $certificate->getExpiryDate(),
             'certificateImage' => $certificate->getCertificateImage(),
            'certificateImageBack' => $certificate->getCertificateImageBack()

        ],
        'Certificate added'
    );
    return true;
}
return false;


    }

    // Get a certificate by its ID
    public function getCertificateById($certificateID)
    {
        $this->db->query('SELECT * FROM certificates WHERE certificateID = :certificateID');
        $this->db->bind(':certificateID', $certificateID);
        return $this->db->single();
    }

    // Get all certificates of a specific user
    public function getCertificatesByUserId($userID)
    {
        $this->db->query('SELECT * FROM certificates WHERE userID = :userID');
        $this->db->bind(':userID', $userID);
        return $this->db->resultSet();
    }

    // Update a certificate
    public function updateCertificate(Certificate $certificate)
    {
        // Validate Renewable certificate has expiry date
        if ($certificate->getCertificateType() === 'Renewable' && empty($certificate->getExpiryDate())) {
            throw new Exception('Expiry date is required for Renewable certificates');
        }

        $this->db->query('
            UPDATE certificates 
            SET name = :name, certificateCategory = :certificateCategory, certificateType = :certificateType, 
                 issueDate = :issueDate, expiryDate = :expiryDate, certificateImage = :certificateImage, certificateImageBack = :certificateImageBack  
            WHERE certificateID = :certificateID
        ');

        // Determine the expiry date to bind
        $expiryDateToBind = $certificate->getExpiryDate();
        if (empty($expiryDateToBind)) {
            $expiryDateToBind = null;
        }


        $this->db->bind(':name', $certificate->getName());
        $this->db->bind(':certificateCategory', $certificate->getCertificateCategory());
        $this->db->bind(':certificateType', $certificate->getCertificateType());
        $this->db->bind(':issueDate', $certificate->getIssueDate());
        $this->db->bind(':expiryDate', $expiryDateToBind);
        $this->db->bind(':certificateImage', $certificate->getCertificateImage());
        $this->db->bind(':certificateImageBack', $certificate->getCertificateImageBack());
        $this->db->bind(':certificateID', $certificate->getCertificateID());

       if ($this->db->execute()) {
    $existingCertificate = $this->getCertificateById($certificate->getCertificateID());
        $user = $this->userService->getUserById($existingCertificate->userID ?? null);
        $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';

    $this->systemService->logEvent(
        'certificates',
        'UPDATE',
        $certificate->getCertificateID(),
        $fullName,
        null,  // You can fetch old data using getCertificateById if needed
        [
            'name' => $certificate->getName(),
            'certificateCategory' => $certificate->getCertificateCategory(),
            'certificateType' => $certificate->getCertificateType(),
            'issueDate' => $certificate->getIssueDate(),
            'expiryDate' => $certificate->getExpiryDate(),
            'certificateImage' => $certificate->getCertificateImage(),
            'certificateImageBack' => $certificate->getCertificateImageBack()
        ],
        'Certificate updated'
    );
    return true;
}
return false;
    }

   
  public function deleteCertificate($certificateID)
{
    
    $oldCertificate = $this->getCertificateById($certificateID);

    if (!$oldCertificate) {
        return false;
    }

    
    $this->db->query('DELETE FROM certificates WHERE certificateID = :certificateID');
    $this->db->bind(':certificateID', $certificateID);

    if ($this->db->execute()) {
        
        $user = $this->userService->getUserById($oldCertificate->userID ?? null);
        $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';

      
        $this->systemService->logEvent(
            'certificates',
            'DELETE',
            $certificateID,
            $fullName,
            [ 
                'name' => $oldCertificate->name,
                'certificateCategory' => $oldCertificate->certificateCategory,
                'certificateType' => $oldCertificate->certificateType,
                'issueDate' => $oldCertificate->issueDate,
                'expiryDate' => $oldCertificate->expiryDate,
                'certificateImage' => $oldCertificate->certificateImage,
                'certificateImageBack' => $oldCertificate->certificateImageBack
            ],
            null, 
            'Certificate deleted'
        );

        return true;
    }

    return false;
}


    // Check if certificate is expired
    public function isCertificateValid($expiryDate)
    {
        return $expiryDate ? strtotime($expiryDate) > time() : true; // Permanent certificates are always valid
    }

    // Get all certificates
    public function getAllCertificates()
    {
        $this->db->query('SELECT * FROM certificates');
        return $this->db->resultSet();
    }
}