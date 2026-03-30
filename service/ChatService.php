<?php
require_once __DIR__ . '/../classes/Database.php';

class ChatService {
    private $db;

    public function __construct() {
        // Ensure all PHP-side time operations use Australia/Sydney
        date_default_timezone_set('Australia/Sydney');
        $this->db = new Database();
    }

    public function createChatGroup($jobID, $name) {
        $this->db->query("INSERT INTO chatgroups (jobID, name) VALUES (:jobID, :name) ON DUPLICATE KEY UPDATE name = :name");
        $this->db->bind(':jobID', $jobID);
        $this->db->bind(':name', "Chat for " . $name);
        $this->db->execute();
        $groupID = $this->db->getConn()->lastInsertId();
        if (!$groupID) {
            $this->db->query("SELECT groupID FROM chatgroups WHERE jobID = :jobID");
            $this->db->bind(':jobID', $jobID);
            $result = $this->db->single();
            $groupID = $result ? $result->groupID : null;
        }
        if (!$groupID) {
            error_log("ChatService: Failed to create or find group for jobID $jobID");
        }
        return $groupID;
    }

    public function addChatMember($groupID, $userID) {
        $this->db->query("INSERT IGNORE INTO chatgroup_members (groupID, userID) VALUES (:groupID, :userID)");
        $this->db->bind(':groupID', $groupID);
        $this->db->bind(':userID', $userID);
        $this->db->execute();
    }

    public function removeChatMember($groupID, $userID) {
        $this->db->query("DELETE FROM chatgroup_members WHERE groupID = :groupID AND userID = :userID");
        $this->db->bind(':groupID', $groupID);
        $this->db->bind(':userID', $userID);
        $success = $this->db->execute();
        if (!$success) {
            error_log("ChatService: Failed to remove userID $userID from groupID $groupID");
        }
        return $success;
    }

    public function checkChatGroupMembership($jobID, $userID) {
        $this->db->query("
            SELECT COUNT(*) AS isMember
            FROM chatgroup_members cgm
            JOIN chatgroups cg ON cgm.groupID = cg.groupID
            WHERE cg.jobID = :jobID AND cgm.userID = :userID
        ");
        $this->db->bind(':jobID', $jobID);
        $this->db->bind(':userID', $userID);
        $result = $this->db->single();
        return $result && $result->isMember > 0;
    }

    public function getChatGroupParticipants($jobID) {
        if (!$this->checkChatGroupMembership($jobID, $_SESSION['user_id'] ?? null) && $_SESSION['user_role'] !== 'Admin') {
            error_log("ChatService: User not authorized to access participants for jobID $jobID");
            return [];
        }
        $this->db->query("
            SELECT
                u.userID,
                CONCAT(u.first_name, ' ', u.last_name) AS fullName,
                u.email,
                u.role,
                u.profile_picture
            FROM chatgroup_members cgm
            JOIN chatgroups cg ON cgm.groupID = cg.groupID
            JOIN users u ON cgm.userID = u.userID
            WHERE cg.jobID = :jobID
            ORDER BY u.first_name ASC
        ");
        $this->db->bind(':jobID', $jobID);
        $participants = $this->db->resultSet();

        $projectRoot = dirname(__DIR__);
        foreach ($participants as $participant) {
            $defaultAvatarUrl = '../../static/avatars/000m.jpg';
            $avatarUrl = $defaultAvatarUrl;

            if (!empty($participant->profile_picture)) {
                $userAvatarUrl = '../../Uploads/avatars/' . basename($participant->profile_picture);
                $userAvatarFilePath = $projectRoot . '/Uploads/avatars/' . basename($participant->profile_picture);

                if (file_exists($userAvatarFilePath)) {
                    $avatarUrl = $userAvatarUrl;
                }
            }
            $participant->avatarUrl = $avatarUrl;
            unset($participant->profile_picture);
        }

        return $participants;
    }

    public function getMessages($jobID) {
        if (!$this->checkChatGroupMembership($jobID, $_SESSION['user_id'] ?? null) && $_SESSION['user_role'] !== 'Admin') {
            error_log("ChatService: User not authorized to access messages for jobID $jobID");
            return [];
        }
        $this->db->query(
            "SELECT 
                m.messageID, m.content, m.image_url, m.timestamp, m.senderID, m.location, m.replyToMessageID,
                CONCAT(u.first_name, ' ', u.last_name) AS senderName,
                u.profile_picture,
                (SELECT GROUP_CONCAT(mrs.userID) FROM message_read_status mrs WHERE mrs.messageID = m.messageID) AS readUserIDs,
                (SELECT GROUP_CONCAT(CONCAT(u2.first_name, ' ', u2.last_name)) 
                 FROM message_read_status mrs 
                 JOIN users u2 ON mrs.userID = u2.userID 
                 WHERE mrs.messageID = m.messageID AND mrs.userID != m.senderID) AS readUserNames,
                (SELECT COUNT(cgm.userID) FROM chatgroup_members cgm WHERE cgm.groupID = c.groupID) AS memberCount,
                (SELECT content FROM messages m2 WHERE m2.messageID = m.replyToMessageID) AS replyToContent,
                (SELECT CONCAT(u3.first_name, ' ', u3.last_name) 
                 FROM messages m3 
                 JOIN users u3 ON m3.senderID = u3.userID 
                 WHERE m3.messageID = m.replyToMessageID) AS replyToSenderName
             FROM messages m 
             JOIN users u ON m.senderID = u.userID 
             JOIN chatgroups c ON m.groupID = c.groupID 
             WHERE c.jobID = :jobID 
             ORDER BY m.timestamp ASC"
        );
        $this->db->bind(':jobID', $jobID);
        $messages = $this->db->resultSet();
        $projectRoot = dirname(__DIR__);

        foreach ($messages as $message) {
            // Avatar resolution
            $defaultAvatarUrl = '../../static/avatars/000m.jpg';
            $avatarUrl = $defaultAvatarUrl;

            if (!empty($message->profile_picture)) {
                $userAvatarUrl = '../../Uploads/avatars/' . basename($message->profile_picture);
                $userAvatarFilePath = $projectRoot . '/Uploads/avatars/' . basename($message->profile_picture);

                if (file_exists($userAvatarFilePath)) {
                    $avatarUrl = $userAvatarUrl;
                }
            }
            $message->senderAvatarUrl = $avatarUrl;
            unset($message->profile_picture);

            // Provide an explicit ISO 8601 timestamp with the Australia/Sydney offset
            // so the frontend can render the correct local time independent of the viewer's timezone.
            try {
                // Interpret DB timestamp as Australia/Sydney time
                $dtSydney = new DateTime($message->timestamp, new DateTimeZone('Australia/Sydney'));
                $message->timestamp_iso = $dtSydney->format(DateTime::ATOM); // e.g., 2025-10-13T16:03:27+11:00
                // Optional: a human-friendly server-side formatted string if needed by clients
                $message->timestamp_formatted = $dtSydney->format('Y-m-d H:i:s');
            } catch (Exception $e) {
                // Fallback: keep original timestamp only
                $message->timestamp_iso = null;
                $message->timestamp_formatted = $message->timestamp;
            }
        }

        return $messages;
    }

    public function getMessageReaders($messageID, $senderID) {
        $this->db->query(
            "SELECT 
                u.userID,
                CONCAT(u.first_name, ' ', u.last_name) AS fullName,
                u.profile_picture
             FROM message_read_status mrs
             JOIN users u ON mrs.userID = u.userID
             WHERE mrs.messageID = :messageID AND mrs.userID != :senderID"
        );
        $this->db->bind(':messageID', $messageID);
        $this->db->bind(':senderID', $senderID);
        $readers = $this->db->resultSet();

        $projectRoot = dirname(__DIR__);
        foreach ($readers as $reader) {
            $defaultAvatarUrl = '../../static/avatars/000m.jpg';
            $avatarUrl = $defaultAvatarUrl;

            if (!empty($reader->profile_picture)) {
                $userAvatarUrl = '../../Uploads/avatars/' . basename($reader->profile_picture);
                $userAvatarFilePath = $projectRoot . '/Uploads/avatars/' . basename($reader->profile_picture);
                if (file_exists($userAvatarFilePath)) {
                    $avatarUrl = $userAvatarUrl;
                }
            }
            $reader->avatarUrl = $avatarUrl;
            unset($reader->profile_picture);
        }

        return $readers;
    }

    public function sendMessage($jobID, $content, $userID, $imageUrl = null, $location = null, $replyToMessageID = null) {
        if (!$userID) {
            error_log("ChatService: No user session for jobID $jobID");
            return false;
        }
        if (!$this->checkChatGroupMembership($jobID, $userID) && $_SESSION['user_role'] !== 'Admin') {
            error_log("ChatService: User $userID not authorized to send message for jobID $jobID");
            return false;
        }
        $this->db->query("SELECT groupID FROM chatgroups WHERE jobID = :jobID");
        $this->db->bind(':jobID', $jobID);
        $result = $this->db->single();
        if ($result) {
            $groupID = $result->groupID;
            $this->db->query("INSERT INTO messages (groupID, senderID, content, image_url, location, replyToMessageID) VALUES (:groupID, :senderID, :content, :image_url, :location, :replyToMessageID)");
            $this->db->bind(':groupID', $groupID);
            $this->db->bind(':senderID', $userID);
            $this->db->bind(':content', $content);
            $this->db->bind(':image_url', $imageUrl);
            $this->db->bind(':location', $location);
            $this->db->bind(':replyToMessageID', $replyToMessageID, PDO::PARAM_INT);
            $success = $this->db->execute();
            if ($success) {
                $messageID = $this->db->getConn()->lastInsertId();
                $this->markMessageAsRead($messageID, $userID);
                return true;
            } else {
                error_log("ChatService: Failed to insert message for jobID $jobID");
                return false;
            }
        } else {
            error_log("ChatService: No chat group found for jobID $jobID");
            return false;
        }
    }

    public function markMessageAsRead($messageID, $userID) {
        $this->db->query("INSERT IGNORE INTO message_read_status (messageID, userID) VALUES (:messageID, :userID)");
        $this->db->bind(':messageID', $messageID);
        $this->db->bind(':userID', $userID);
        return $this->db->execute();
    }

    public function markAllMessagesAsRead($jobID, $userID) {
        if (!$this->checkChatGroupMembership($jobID, $userID) && $_SESSION['user_role'] !== 'Admin') {
            error_log("ChatService: User $userID not authorized to mark messages as read for jobID $jobID");
            return false;
        }
        $this->db->query(
            "INSERT IGNORE INTO message_read_status (messageID, userID)
             SELECT m.messageID, :userID 
             FROM messages m
             JOIN chatgroups c ON m.groupID = c.groupID
             WHERE c.jobID = :jobID AND m.messageID NOT IN (
                 SELECT messageID 
                 FROM message_read_status 
                 WHERE userID = :userID
             )"
        );
        $this->db->bind(':jobID', $jobID);
        $this->db->bind(':userID', $userID);
        return $this->db->execute();
    }

    public function checkNewMessages($jobID, $userID) {
        if (!$this->checkChatGroupMembership($jobID, $userID) && $_SESSION['user_role'] !== 'Admin') {
            error_log("ChatService: User $userID not authorized to check new messages for jobID $jobID");
            return false;
        }
        $this->db->query(
            "SELECT COUNT(m.messageID) AS newMessageCount
             FROM messages m
             JOIN chatgroups c ON m.groupID = c.groupID
             LEFT JOIN message_read_status mrs ON m.messageID = mrs.messageID AND mrs.userID = :userID
             WHERE c.jobID = :jobID AND m.senderID != :userID AND mrs.messageID IS NULL"
        );
        $this->db->bind(':jobID', $jobID);
        $this->db->bind(':userID', $userID);
        $result = $this->db->single();
        return $result->newMessageCount > 0;
    }

    public function getUserChatGroups($userID) {
        if (!$userID) {
            error_log("ChatService: Invalid userID provided for getUserChatGroups");
            return [];
        }

        $this->db->query(
            "SELECT 
                c.groupID, 
                c.jobID, 
                c.name AS groupName,
                m.messageID,
                m.content AS latestMessage,
                m.image_url AS latestImageUrl,
                m.location AS latestLocation,
                m.timestamp AS latestMessageTimestamp,
                CONCAT(u.first_name, ' ', u.last_name) AS latestSenderName,
                u.profile_picture AS latestSenderProfilePicture,
                (SELECT GROUP_CONCAT(mrs.userID) FROM message_read_status mrs WHERE mrs.messageID = m.messageID) AS readUserIDs,
                (SELECT COUNT(cgm.userID) FROM chatgroup_members cgm WHERE cgm.groupID = c.groupID) AS memberCount,
                (SELECT COUNT(m2.messageID)
                 FROM messages m2
                 LEFT JOIN message_read_status mrs2 ON m2.messageID = mrs2.messageID AND mrs2.userID = :userID
                 WHERE m2.groupID = c.groupID AND m2.senderID != :userID AND mrs2.messageID IS NULL) AS unreadCount
             FROM chatgroups c
             JOIN chatgroup_members cm ON c.groupID = cm.groupID
             LEFT JOIN (
                 SELECT groupID, messageID, content, image_url, location, timestamp, senderID
                 FROM messages
                 WHERE (groupID, timestamp) IN (
                     SELECT groupID, MAX(timestamp)
                     FROM messages
                     GROUP BY groupID
                 )
             ) m ON c.groupID = m.groupID
             LEFT JOIN users u ON m.senderID = u.userID
             WHERE cm.userID = :userID2
             ORDER BY m.timestamp DESC, c.groupID ASC"
        );
        $this->db->bind(':userID', $userID);
        $this->db->bind(':userID2', $userID);
        $groups = $this->db->resultSet();

        error_log("ChatService: Found " . count($groups) . " groups for userID $userID");

        if (empty($groups)) {
            error_log("ChatService: No groups found for userID $userID. Checking job assignments...");
            $this->db->query(
                "SELECT 
                    c.groupID, 
                    c.jobID, 
                    c.name AS groupName,
                    m.messageID,
                    m.content AS latestMessage,
                    m.image_url AS latestImageUrl,
                    m.location AS latestLocation,
                    m.timestamp AS latestMessageTimestamp,
                    CONCAT(u.first_name, ' ', u.last_name) AS latestSenderName,
                    u.profile_picture AS latestSenderProfilePicture,
                    (SELECT GROUP_CONCAT(mrs.userID) FROM message_read_status mrs WHERE mrs.messageID = m.messageID) AS readUserIDs,
                    (SELECT COUNT(cgm.userID) FROM chatgroup_members cgm WHERE cgm.groupID = c.groupID) AS memberCount,
                    (SELECT COUNT(m2.messageID)
                     FROM messages m2
                     LEFT JOIN message_read_status mrs2 ON m2.messageID = mrs2.messageID AND mrs2.userID = :userID
                     WHERE m2.groupID = c.groupID AND m2.senderID != :userID AND mrs2.messageID IS NULL) AS unreadCount
                 FROM chatgroups c
                 LEFT JOIN (
                     SELECT groupID, messageID, content, image_url, location, timestamp, senderID
                     FROM messages
                     WHERE (groupID, timestamp) IN (
                         SELECT groupID, MAX(timestamp)
                         FROM messages
                         GROUP BY groupID
                     )
                 ) m ON c.groupID = m.groupID
                 LEFT JOIN users u ON m.senderID = u.userID
                 JOIN job_assignments ja ON c.jobID = ja.jobID
                 WHERE ja.userID = :userID2
                 ORDER BY m.timestamp DESC, c.groupID ASC"
            );
            $this->db->bind(':userID', $userID);
            $this->db->bind(':userID2', $userID);
            $groups = $this->db->resultSet();
            error_log("ChatService: Found " . count($groups) . " groups via job_assignments for userID $userID");
        }

        $projectRoot = dirname(__DIR__);
        foreach ($groups as $group) {
            $defaultAvatarUrl = '../../static/avatars/000m.jpg';
            $avatarUrl = $defaultAvatarUrl;

            if (!empty($group->latestSenderProfilePicture)) {
                $userAvatarUrl = '../../Uploads/avatars/' . basename($group->latestSenderProfilePicture);
                $userAvatarFilePath = $projectRoot . '/Uploads/avatars/' . basename($group->latestSenderProfilePicture);
                if (file_exists($userAvatarFilePath)) {
                    $avatarUrl = $userAvatarUrl;
                }
            }
            $group->latestSenderAvatarUrl = $avatarUrl;
            unset($group->latestSenderProfilePicture);

            $group->latestMessagePreview = !empty($group->latestMessage)
                ? (strlen($group->latestMessage) > 50 ? substr($group->latestMessage, 0, 47) . '...' : $group->latestMessage)
                : ($group->latestImageUrl ? 'Image sent' : ($group->latestLocation ? 'Location shared' : 'No messages yet'));
        }

        return $groups;
    }

    public function getAllChatGroups($userID) {
        $this->db->query(
            "SELECT 
                c.groupID, 
                c.jobID, 
                c.name AS groupName,
                m.messageID,
                m.content AS latestMessage,
                m.image_url AS latestImageUrl,
                m.location AS latestLocation,
                m.timestamp AS latestMessageTimestamp,
                CONCAT(u.first_name, ' ', u.last_name) AS latestSenderName,
                u.profile_picture AS latestSenderProfilePicture,
                (SELECT GROUP_CONCAT(mrs.userID) FROM message_read_status mrs WHERE mrs.messageID = m.messageID) AS readUserIDs,
                (SELECT COUNT(cgm.userID) FROM chatgroup_members cgm WHERE cgm.groupID = c.groupID) AS memberCount,
                (SELECT COUNT(m2.messageID)
                 FROM messages m2
                 LEFT JOIN message_read_status mrs2 ON m2.messageID = mrs2.messageID AND mrs2.userID = :userID
                 WHERE m2.groupID = c.groupID AND m2.senderID != :userID AND mrs2.messageID IS NULL) AS unreadCount
             FROM chatgroups c
             LEFT JOIN (
                 SELECT groupID, messageID, content, image_url, location, timestamp, senderID
                 FROM messages
                 WHERE (groupID, timestamp) IN (
                     SELECT groupID, MAX(timestamp)
                     FROM messages
                     GROUP BY groupID
                 )
             ) m ON c.groupID = m.groupID
             LEFT JOIN users u ON m.senderID = u.userID
             ORDER BY m.timestamp DESC, c.groupID ASC"
        );
        $this->db->bind(':userID', $userID);
        $groups = $this->db->resultSet();

        error_log("ChatService: Found " . count($groups) . " groups in getAllChatGroups for userID $userID");

        if (empty($groups)) {
            error_log("ChatService: No chat groups found. Fetching all jobs...");
            $this->db->query(
                "SELECT 
                    j.jobID, 
                    j.title AS groupName,
                    0 AS unreadCount
                 FROM jobs j
                 ORDER BY j.jobID ASC"
            );
            $groups = $this->db->resultSet();
            error_log("ChatService: Found " . count($groups) . " jobs in getAllChatGroups fallback");
        }

        $projectRoot = dirname(__DIR__);
        foreach ($groups as $group) {
            $group->latestMessagePreview = !empty($group->latestMessage)
                ? (strlen($group->latestMessage) > 50 ? substr($group->latestMessage, 0, 47) . '...' : $group->latestMessage)
                : ($group->latestImageUrl ? 'Image sent' : ($group->latestLocation ? 'Location shared' : 'No messages yet'));
            $defaultAvatarUrl = '../../static/avatars/000m.jpg';
            $group->latestSenderAvatarUrl = !empty($group->latestSenderProfilePicture)
                ? (file_exists($projectRoot . '/Uploads/avatars/' . basename($group->latestSenderProfilePicture))
                    ? '../../Uploads/avatars/' . basename($group->latestSenderProfilePicture)
                    : $defaultAvatarUrl)
                : $defaultAvatarUrl;
            unset($group->latestSenderProfilePicture);
        }

        return $groups;
    }

    public function checkNewMessagesForAllGroups($userID) {
        if (!$userID) {
            return ['hasNewMessages' => false];
        }

        $this->db->query("
            SELECT COUNT(m.messageID) as newMessagesCount
            FROM messages m
            JOIN chatgroups cg ON m.groupID = cg.groupID
            JOIN chatgroup_members cgm ON cg.groupID = cgm.groupID
            LEFT JOIN message_read_status mrs ON m.messageID = mrs.messageID AND mrs.userID = :userID
            WHERE cgm.userID = :userID2
            AND m.senderID != :userID3
            AND mrs.messageID IS NULL
        ");
        $this->db->bind(':userID', $userID);
        $this->db->bind(':userID2', $userID);
        $this->db->bind(':userID3', $userID);

        $result = $this->db->single();
        $hasNewMessages = $result && $result->newMessagesCount > 0;

        return ['hasNewMessages' => $hasNewMessages];
    }

    private function getLastCheckedTimestamp($userID) {
        $sessionKey = 'last_checked_timestamp_' . $userID;
        if (!isset($_SESSION[$sessionKey])) {
            $_SESSION[$sessionKey] = date('Y-m-d H:i:s', strtotime('-1 hour'));
        }
        $lastChecked = $_SESSION[$sessionKey];
        $_SESSION[$sessionKey] = date('Y-m-d H:i:s');
        return $lastChecked;
    }
}
?>