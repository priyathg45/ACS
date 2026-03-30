<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Document.php';
require_once __DIR__ . '/../service/SystemService.php';
require_once __DIR__ . '/../service/UserService.php';
require_once __DIR__ . '/../service/EmailService.php';

class DocumentService
{
    private Database $db;
    public SystemService $systemService;
    private UserService $userService;
    private EmailService $emailService;

    public function __construct()
    {
        $this->db = new Database();
        $this->systemService = new SystemService();
        $this->userService = new UserService();
        $this->emailService = new EmailService();
    }

    // Add a new document
    public function addDocument(Document $document): bool
    {
        $timezone = new DateTimeZone('Australia/Sydney');
        $now = new DateTime('now', $timezone);
        $lastDayOfMonth = new DateTime($now->format('Y-m-t') . ' 23:59:59', $timezone);

        // Convert to UTC for storage
        $lastDayOfMonth->setTimezone(new DateTimeZone('UTC'));
        $document->setExpiryDate($lastDayOfMonth->format('Y-m-d H:i:s'));

        $this->db->query('
            INSERT INTO user_documents (
                userID, odometer_image, license_front_image,
                service_sticker_image, front_external_image, rear_external_image, 
                drivers_side_external_image, passenger_side_external_image, 
                cabin_internal_image, cargo_area_rear_internal_image, 
                cargo_area_driver_side_internal_image, cargo_area_passenger_side_internal_image, 
                notes, is_visible, expiry_date
            ) VALUES (
                :userID, :odometer_image, :license_front_image,
                :service_sticker_image, :front_external_image, :rear_external_image, 
                :drivers_side_external_image, :passenger_side_external_image, 
                :cabin_internal_image, :cargo_area_rear_internal_image, 
                :cargo_area_driver_side_internal_image, :cargo_area_passenger_side_internal_image, 
                :notes, :is_visible, :expiry_date
            )
        ');

        $this->db->bind(':userID', $document->getUserID());
        $this->db->bind(':odometer_image', $document->getOdometerImage());
        $this->db->bind(':license_front_image', $document->getLicenseFrontImage());
        $this->db->bind(':service_sticker_image', $document->getServiceStickerImage());
        $this->db->bind(':front_external_image', $document->getFrontExternalImage());
        $this->db->bind(':rear_external_image', $document->getRearExternalImage());
        $this->db->bind(':drivers_side_external_image', $document->getDriversSideExternalImage());
        $this->db->bind(':passenger_side_external_image', $document->getPassengerSideExternalImage());
        $this->db->bind(':cabin_internal_image', $document->getCabinInternalImage());
        $this->db->bind(':cargo_area_rear_internal_image', $document->getCargoAreaRearInternalImage());
        $this->db->bind(':cargo_area_driver_side_internal_image', $document->getCargoAreaDriverSideInternalImage());
        $this->db->bind(':cargo_area_passenger_side_internal_image', $document->getCargoAreaPassengerSideInternalImage());
        $this->db->bind(':notes', $document->getNotes());
        $this->db->bind(':is_visible', $document->getIsVisible());
        $this->db->bind(':expiry_date', $document->getExpiryDate());

        if ($this->db->execute()) {
            $user = $this->userService->getUserById($document->getUserID());
            $fullName = $user->first_name . ' ' . $user->last_name;
            $newData = [
                'userID' => $document->getUserID(),
                'odometer_image' => $document->getOdometerImage(),
                'license_front_image' => $document->getLicenseFrontImage(),
                'service_sticker_image' => $document->getServiceStickerImage(),
                'front_external_image' => $document->getFrontExternalImage(),
                'rear_external_image' => $document->getRearExternalImage(),
                'drivers_side_external_image' => $document->getDriversSideExternalImage(),
                'passenger_side_external_image' => $document->getPassengerSideExternalImage(),
                'cabin_internal_image' => $document->getCabinInternalImage(),
                'cargo_area_rear_internal_image' => $document->getCargoAreaRearInternalImage(),
                'cargo_area_driver_side_internal_image' => $document->getCargoAreaDriverSideInternalImage(),
                'cargo_area_passenger_side_internal_image' => $document->getCargoAreaPassengerSideInternalImage(),
                'notes' => $document->getNotes(),
                'is_visible' => $document->getIsVisible(),
                'expiry_date' => $document->getExpiryDate()
            ];
            $this->systemService->logEvent('user_documents', 'CREATE', $this->db->lastInsertId(), $fullName, null, $newData, 'Document created');

            // Collect image file names for email attachments
            $imageFiles = [
                'odometer_image' => $document->getOdometerImage(),
                'license_front_image' => $document->getLicenseFrontImage(),
                'service_sticker_image' => $document->getServiceStickerImage(),
                'front_external_image' => $document->getFrontExternalImage(),
                'rear_external_image' => $document->getRearExternalImage(),
                'drivers_side_external_image' => $document->getDriversSideExternalImage(),
                'passenger_side_external_image' => $document->getPassengerSideExternalImage(),
                'cabin_internal_image' => $document->getCabinInternalImage(),
                'cargo_area_rear_internal_image' => $document->getCargoAreaRearInternalImage(),
                'cargo_area_driver_side_internal_image' => $document->getCargoAreaDriverSideInternalImage(),
                'cargo_area_passenger_side_internal_image' => $document->getCargoAreaPassengerSideInternalImage()
            ];

            // Send email notifications with attachments

            $timezone = new DateTimeZone('Australia/Sydney');
            $dateTime = new DateTime('now', new DateTimeZone('UTC'));
            $dateTime->setTimezone($timezone);
            $uploadDate = $dateTime->format('d/m/Y g:i A');
            $this->emailService->sendDocumentUploadNotification($document->getUserID(), $fullName, $uploadDate, $imageFiles);

            return true;
        }
        return false;
    }

    // Get a document by ID
    public function getDocumentById(int $documentID): ?Document
    {
        $this->db->query('SELECT * FROM user_documents WHERE documentID = :documentID');
        $this->db->bind(':documentID', $documentID);
        $row = $this->db->single();

        return $row ? $this->mapRowToDocument($row) : null;
    }

    // Get visible document for a user for the current month
    public function getVisibleDocumentByUserId(int $userID): ?Document
    {
        // Get current month in Melbourne timezone
        $timezone = new DateTimeZone('Australia/Sydney');
        $now = new DateTime('now', $timezone);
        $year = $now->format('Y');
        $month = $now->format('m');

        // Calculate start and end of month in Melbourne time, then convert to UTC for comparison
        $monthStart = new DateTime($year . '-' . $month . '-01 00:00:00', $timezone);
        $monthStart->setTimezone(new DateTimeZone('UTC'));

        $monthEnd = new DateTime($year . '-' . $month . '-' . $now->format('t') . ' 23:59:59', $timezone);
        $monthEnd->setTimezone(new DateTimeZone('UTC'));

        $this->db->query('
        SELECT * FROM user_documents 
        WHERE userID = :userID 
          AND is_visible = 1 
          AND uploaded_at >= :month_start
          AND uploaded_at <= :month_end
        ORDER BY uploaded_at DESC
        LIMIT 1
    ');
        $this->db->bind(':userID', $userID);
        $this->db->bind(':month_start', $monthStart->format('Y-m-d H:i:s'));
        $this->db->bind(':month_end', $monthEnd->format('Y-m-d H:i:s'));
        $row = $this->db->single();

        return $row ? $this->mapRowToDocument($row) : null;
    }

    // Get all documents for a user (including expired and invisible)
    public function getDocumentsByUserId(int $userID): array
    {
        $this->db->query('SELECT * FROM user_documents WHERE userID = :userID ORDER BY uploaded_at DESC');
        $this->db->bind(':userID', $userID);
        $rows = $this->db->resultSet();

        $documents = [];
        foreach ($rows as $row) {
            $documents[] = $this->mapRowToDocument($row);
        }
        return $documents;
    }

    // Update a document
    public function updateDocument(Document $document): bool
    {
        $oldDocument = $this->getDocumentById($document->getDocumentID());
        $this->db->query('
        UPDATE user_documents 
        SET 
            odometer_image = :odometer_image, 
            license_front_image = :license_front_image, 
            license_back_image = :license_back_image,
            service_sticker_image = :service_sticker_image,
            front_external_image = :front_external_image,
            rear_external_image = :rear_external_image,
            drivers_side_external_image = :drivers_side_external_image,
            passenger_side_external_image = :passenger_side_external_image,
            cabin_internal_image = :cabin_internal_image,
            cargo_area_rear_internal_image = :cargo_area_rear_internal_image,
            cargo_area_driver_side_internal_image = :cargo_area_driver_side_internal_image,
            cargo_area_passenger_side_internal_image = :cargo_area_passenger_side_internal_image,
            notes = :notes,
            is_visible = :is_visible
        WHERE documentID = :documentID
    ');

        $this->db->bind(':odometer_image', $document->getOdometerImage());
        $this->db->bind(':license_front_image', $document->getLicenseFrontImage());
        $this->db->bind(':license_back_image', null); // Intentionally NULL
        $this->db->bind(':service_sticker_image', $document->getServiceStickerImage());
        $this->db->bind(':front_external_image', $document->getFrontExternalImage());
        $this->db->bind(':rear_external_image', $document->getRearExternalImage());
        $this->db->bind(':drivers_side_external_image', $document->getDriversSideExternalImage());
        $this->db->bind(':passenger_side_external_image', $document->getPassengerSideExternalImage());
        $this->db->bind(':cabin_internal_image', $document->getCabinInternalImage());
        $this->db->bind(':cargo_area_rear_internal_image', $document->getCargoAreaRearInternalImage());
        $this->db->bind(':cargo_area_driver_side_internal_image', $document->getCargoAreaDriverSideInternalImage());
        $this->db->bind(':cargo_area_passenger_side_internal_image', $document->getCargoAreaPassengerSideInternalImage());
        $this->db->bind(':notes', $document->getNotes());
        $this->db->bind(':is_visible', $document->getIsVisible());
        $this->db->bind(':documentID', $document->getDocumentID());

        if ($this->db->execute()) {
            $user = $this->userService->getUserById($document->getUserID());
            $fullName = $user->first_name . ' ' . $user->last_name;
            $oldData = [
                'odometer_image' => $oldDocument->getOdometerImage(),
                'license_front_image' => $oldDocument->getLicenseFrontImage(),
                'service_sticker_image' => $oldDocument->getServiceStickerImage(),
                'front_external_image' => $oldDocument->getFrontExternalImage(),
                'rear_external_image' => $oldDocument->getRearExternalImage(),
                'drivers_side_external_image' => $oldDocument->getDriversSideExternalImage(),
                'passenger_side_external_image' => $oldDocument->getPassengerSideExternalImage(),
                'cabin_internal_image' => $oldDocument->getCabinInternalImage(),
                'cargo_area_rear_internal_image' => $oldDocument->getCargoAreaRearInternalImage(),
                'cargo_area_driver_side_internal_image' => $oldDocument->getCargoAreaDriverSideInternalImage(),
                'cargo_area_passenger_side_internal_image' => $oldDocument->getCargoAreaPassengerSideInternalImage(),
                'notes' => $oldDocument->getNotes(),
                'is_visible' => $oldDocument->getIsVisible()
            ];
            $newData = [
                'odometer_image' => $document->getOdometerImage(),
                'license_front_image' => $document->getLicenseFrontImage(),
                'service_sticker_image' => $document->getServiceStickerImage(),
                'front_external_image' => $document->getFrontExternalImage(),
                'rear_external_image' => $document->getRearExternalImage(),
                'drivers_side_external_image' => $document->getDriversSideExternalImage(),
                'passenger_side_external_image' => $document->getPassengerSideExternalImage(),
                'cabin_internal_image' => $document->getCabinInternalImage(),
                'cargo_area_rear_internal_image' => $document->getCargoAreaRearInternalImage(),
                'cargo_area_driver_side_internal_image' => $document->getCargoAreaDriverSideInternalImage(),
                'cargo_area_passenger_side_internal_image' => $document->getCargoAreaPassengerSideInternalImage(),
                'notes' => $document->getNotes(),
                'is_visible' => $document->getIsVisible()
            ];
            $this->systemService->logEvent('user_documents', 'UPDATE', $document->getDocumentID(), $fullName, $oldData, $newData, 'Document updated');
            return true;
        }
        return false;
    }

    // Delete a document
    public function deleteDocument(int $documentID): bool
    {
        $oldDocument = $this->getDocumentById($documentID);
        $this->db->query('DELETE FROM user_documents WHERE documentID = :documentID');
        $this->db->bind(':documentID', $documentID);
        if ($this->db->execute()) {
            if ($oldDocument) {
                $user = $this->userService->getUserById($oldDocument->getUserID());
                $fullName = $user->first_name . ' ' . $user->last_name;
                $oldData = [
                    'userID' => $oldDocument->getUserID(),
                    'odometer_image' => $oldDocument->getOdometerImage(),
                    'license_front_image' => $oldDocument->getLicenseFrontImage(),
                    'service_sticker_image' => $oldDocument->getServiceStickerImage(),
                    'front_external_image' => $oldDocument->getFrontExternalImage(),
                    'rear_external_image' => $oldDocument->getRearExternalImage(),
                    'drivers_side_external_image' => $oldDocument->getDriversSideExternalImage(),
                    'passenger_side_external_image' => $oldDocument->getPassengerSideExternalImage(),
                    'cabin_internal_image' => $oldDocument->getCabinInternalImage(),
                    'cargo_area_rear_internal_image' => $oldDocument->getCargoAreaRearInternalImage(),
                    'cargo_area_driver_side_internal_image' => $oldDocument->getCargoAreaDriverSideInternalImage(),
                    'cargo_area_passenger_side_internal_image' => $oldDocument->getCargoAreaPassengerSideInternalImage(),
                    'notes' => $oldDocument->getNotes(),
                    'is_visible' => $oldDocument->getIsVisible(),
                    'expiry_date' => $oldDocument->getExpiryDate()
                ];
                $this->systemService->logEvent('user_documents', 'DELETE', $documentID, $fullName, $oldData, null, 'Document deleted');
            }
            return true;
        }
        return false;
    }

    // Check if user has uploaded all required documents this month
    public function hasDocumentForCurrentMonth(int $userID): bool
    {
        // Get current month in Melbourne timezone
        $timezone = new DateTimeZone('Australia/Sydney');
        $now = new DateTime('now', $timezone);
        $year = $now->format('Y');
        $month = $now->format('m');

        // Calculate start and end of month in Melbourne time, then convert to UTC
        $monthStart = new DateTime($year . '-' . $month . '-01 00:00:00', $timezone);
        $monthStart->setTimezone(new DateTimeZone('UTC'));

        $monthEnd = new DateTime($year . '-' . $month . '-' . $now->format('t') . ' 23:59:59', $timezone);
        $monthEnd->setTimezone(new DateTimeZone('UTC'));

        $this->db->query('
        SELECT COUNT(*) AS count 
        FROM user_documents 
        WHERE userID = :userID 
          AND uploaded_at >= :month_start
          AND uploaded_at <= :month_end
          AND odometer_image IS NOT NULL
          AND license_front_image IS NOT NULL
          AND service_sticker_image IS NOT NULL
          AND front_external_image IS NOT NULL
          AND rear_external_image IS NOT NULL
          AND drivers_side_external_image IS NOT NULL
          AND passenger_side_external_image IS NOT NULL
          AND cabin_internal_image IS NOT NULL
          AND cargo_area_rear_internal_image IS NOT NULL
          AND cargo_area_driver_side_internal_image IS NOT NULL
          AND cargo_area_passenger_side_internal_image IS NOT NULL
    ');
        $this->db->bind(':userID', $userID);
        $this->db->bind(':month_start', $monthStart->format('Y-m-d H:i:s'));
        $this->db->bind(':month_end', $monthEnd->format('Y-m-d H:i:s'));
        $row = $this->db->single();
        return $row && $row->count > 0;
    }

    // Get users who haven't uploaded all required documents for the current month
    public function getUsersWithoutCurrentMonthDocuments(): array
    {
        // Get current month in Melbourne timezone
        $timezone = new DateTimeZone('Australia/Sydney');
        $now = new DateTime('now', $timezone);
        $year = $now->format('Y');
        $month = $now->format('m');

        // Calculate start and end of month in Melbourne time, then convert to UTC
        $monthStart = new DateTime($year . '-' . $month . '-01 00:00:00', $timezone);
        $monthStart->setTimezone(new DateTimeZone('UTC'));

        $monthEnd = new DateTime($year . '-' . $month . '-' . $now->format('t') . ' 23:59:59', $timezone);
        $monthEnd->setTimezone(new DateTimeZone('UTC'));

        $this->db->query('
        SELECT u.userID
        FROM users u
        LEFT JOIN user_documents d 
            ON u.userID = d.userID 
            AND d.uploaded_at >= :month_start
            AND d.uploaded_at <= :month_end
            AND d.odometer_image IS NOT NULL
            AND d.license_front_image IS NOT NULL
            AND d.service_sticker_image IS NOT NULL
            AND d.front_external_image IS NOT NULL
            AND d.rear_external_image IS NOT NULL
            AND d.drivers_side_external_image IS NOT NULL
            AND d.passenger_side_external_image IS NOT NULL
            AND d.cabin_internal_image IS NOT NULL
            AND d.cargo_area_rear_internal_image IS NOT NULL
            AND d.cargo_area_driver_side_internal_image IS NOT NULL
            AND d.cargo_area_passenger_side_internal_image IS NOT NULL
        WHERE d.documentID IS NULL
          AND u.role IN ("DirectEmployee", "SubEmployee")
          AND u.vehicle_compliance = 1
    ');
        $this->db->bind(':month_start', $monthStart->format('Y-m-d H:i:s'));
        $this->db->bind(':month_end', $monthEnd->format('Y-m-d H:i:s'));
        return $this->db->resultSet();
    }

    // Check if documents are expired (for status display)
    public function isDocumentExpired(int $documentID): bool
    {
        $this->db->query('
        SELECT expiry_date FROM user_documents 
        WHERE documentID = :documentID
    ');
        $this->db->bind(':documentID', $documentID);
        $row = $this->db->single();

        if ($row && $row->expiry_date) {
            // Parse the expiry date from DB (stored in UTC)
            $expiryDate = new DateTime($row->expiry_date, new DateTimeZone('UTC'));

            // Get current time in UTC
            $now = new DateTime('now', new DateTimeZone('UTC'));

            return $now > $expiryDate;
        }
        return false;
    }

    // Map DB row to Document object
    private function mapRowToDocument($row): Document
    {
        $document = new Document();
        $document->setDocumentID($row->documentID);
        $document->setUserID($row->userID);
        $document->setOdometerImage($row->odometer_image);
        $document->setLicenseFrontImage($row->license_front_image);
        $document->setServiceStickerImage($row->service_sticker_image);
        $document->setFrontExternalImage($row->front_external_image);
        $document->setRearExternalImage($row->rear_external_image);
        $document->setDriversSideExternalImage($row->drivers_side_external_image);
        $document->setPassengerSideExternalImage($row->passenger_side_external_image);
        $document->setCabinInternalImage($row->cabin_internal_image);
        $document->setCargoAreaRearInternalImage($row->cargo_area_rear_internal_image);
        $document->setCargoAreaDriverSideInternalImage($row->cargo_area_driver_side_internal_image);
        $document->setCargoAreaPassengerSideInternalImage($row->cargo_area_passenger_side_internal_image);
        $document->setNotes($row->notes);
        $document->setUploadedAt($row->uploaded_at);
        $document->setUpdatedAt($row->updated_at);
        $document->setIsVisible($row->is_visible);
        $document->setExpiryDate($row->expiry_date ?? null);
        return $document;
    }
}