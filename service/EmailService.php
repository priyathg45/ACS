<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Email.php';
require_once __DIR__ . '/../service/SettingsService.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailService
{
    private Database $db;
    private SettingsService $settingsService;

    public function __construct()
    {
        $this->db = new Database();
        $this->settingsService = new SettingsService();
    }

    public function sendDocumentUploadNotification($userId, $fullName, $uploadDate, $imageFiles)
    {
        $settings = $this->settingsService->getSettings('email_settings');
        if (!$settings || !$settings->getValues()) {
            error_log("EmailService - No email settings found in database");
            return [
                'success' => false,
                'message' => 'Email settings not configured'
            ];
        }

        $email = new Email();
        $email->setToEmail($settings->getValues()['client_compliance_email']);
        $email->setSubject("New Document Uploaded by {$fullName}");
        $email->setBody($this->getDocumentUploadTemplate($fullName, $uploadDate));

        $result = $this->sendEmail($email, $imageFiles);

        return [
            'success' => $result['success'],
            'message' => $result['message']
        ];
    }

    public function sendDocumentExpiryNotification($toEmail, $fullName, $expiryDate)
    {
        $email = new Email();
        $email->setToEmail($toEmail);
        $email->setSubject('Your Documents Have Expired');
        $email->setBody($this->getDocumentExpiryTemplate($fullName, $expiryDate));
        return $this->sendEmail($email);
    }

    public function sendPasswordResetEmail($toEmail, $resetLink, $fullName)
    {
        $email = new Email();
        $email->setToEmail($toEmail);
        $email->setSubject("Password Reset Request");
        $email->setBody($this->getPasswordResetTemplate($fullName, $resetLink));
        return $this->sendEmail($email);
    }

    private function sendEmail(Email $email, $imageFiles = [])
    {
        $settings = $this->settingsService->getSettings('email_settings');
        if (!$settings || !$settings->getValues()) {
            error_log("EmailService - No email settings found in database");
            return [
                'success' => false,
                'message' => 'Email settings not configured'
            ];
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $settings->getValues()['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $settings->getValues()['smtp_username'];
            $mail->Password = $settings->getValues()['smtp_password'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int)$settings->getValues()['smtp_port'];

            $mail->setFrom($settings->getValues()['from_email'], $settings->getValues()['smtp_from_name']);
            $mail->addAddress($email->getToEmail());

            $mail->isHTML(true);
            $mail->Subject = $email->getSubject();
            $mail->Body = $email->getBody();

            foreach ($imageFiles as $field => $fileName) {
                if ($fileName) {
                    $filePath = __DIR__ . '/../uploads/documents/' . $fileName;
                    if (file_exists($filePath)) {
                        $mail->addAttachment($filePath, $field . '_' . $fileName);
                    } else {
                        error_log("EmailService - Attachment file not found: {$filePath}");
                    }
                }
            }

            $mail->send();
            error_log("EmailService - Email sent successfully to {$email->getToEmail()} with subject: {$email->getSubject()}");
            return [
                'success' => true,
                'message' => "Email sent to {$email->getToEmail()}"
            ];
        } catch (Exception $e) {
            $errorMessage = "Failed to send email to {$email->getToEmail()}: {$mail->ErrorInfo}";
            error_log("EmailService - {$errorMessage}");
            return [
                'success' => false,
                'message' => $errorMessage
            ];
        }
    }

    private function getDocumentUploadTemplate($fullName, $uploadDate)
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Upload Notification</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Roboto', Arial, sans-serif; background-color: #f4f6f8; color: #333;">
    <table role="presentation" style="width: 100%; max-width: 600px; margin: 20px auto; background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
        <tr>
            <td style="background-color:rgb(146, 21, 21); padding: 20px; text-align: center; border-top-left-radius: 8px; border-top-right-radius: 8px;">
                <h1 style="color: #ffffff; margin: 0; font-size: 24px; font-weight: 500;">Document Upload Notification</h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 30px;">
                <h2 style="color: rgb(146, 21, 21); font-size: 20px; margin-top: 0;">New Document Submission</h2>
                <p style="font-size: 16px; line-height: 1.6; margin: 0 0 20px;">
                    A new document set has been uploaded by <strong>{$fullName}</strong> on <strong>{$uploadDate}</strong>.
                </p>
                <p style="font-size: 16px; line-height: 1.6; margin: 0 0 20px;">
                    The uploaded images are attached to this email for your review. You can also view the documents in the system.
                </p>
                <table role="presentation" style="width: 100%; text-align: center;">
                    <tr>
                        <td>
                            <a href="[SYSTEM_URL]" style="display: inline-block; padding: 12px 24px; background-color: rgb(146, 21, 21); color: #ffffff; text-decoration: none; border-radius: 4px; font-size: 16px; font-weight: 500;">Review Documents in System</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td style="background-color: #f4f6f8; padding: 20px; text-align: center; border-bottom-left-radius: 8px; border-bottom-right-radius: 8px;">
                <p style="font-size: 12px; color: #66787d; margin: 0;">
                    This is an automated message. Please do not reply directly to this email.
                </p>
                <p style="font-size: 12px; color: #66787d; margin: 5px 0 0;">
                    © 2025 Advanced Contracting Security. All rights reserved.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    private function getDocumentExpiryTemplate($fullName, $expiryDate)
    {
        $formattedExpiry = $this->formatExpiryDate($expiryDate);
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Expiry Notification</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Roboto', Arial, sans-serif; background-color: #f4f6f8; color: #333;">
    <table role="presentation" style="width: 100%; max-width: 600px; margin: 20px auto; background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
        <tr>
            <td style="background-color:rgb(146, 21, 21); padding: 20px; text-align: center; border-radius: 8px 8px 0 0;">
                <h1 style="margin: 0; color: #ffffff; font-size: 22px;">Document Expiry Notice</h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 20px;">
                <p style="margin: 0 0 15px 0;">Hi {$fullName},</p>
                <p style="margin: 0 0 15px 0;">Our records show that your compliance documents expired on <strong>{$formattedExpiry}</strong>.</p>
                <p style="margin: 0 0 15px 0;">Please log in to the portal and upload updated documents as soon as possible to remain compliant.</p>
                <p style="margin: 0 0 15px 0;">
                    <a href="https://techsmartsystems.com.au/portal/pages/login.php" style="display: inline-block; padding: 10px 18px; background-color: rgb(146, 21, 21); color: #ffffff; text-decoration: none; border-radius: 4px;">Update Documents</a>
                </p>
                <p style="margin: 0;">Thank you,<br>The Operations Team</p>
            </td>
        </tr>
        <tr>
            <td style="background-color: #f4f6f8; padding: 15px; text-align: center; border-radius: 0 0 8px 8px; color: #7f8c8d; font-size: 12px;">
                <p style="margin: 0;">This is an automated message. Please do not reply to this email.</p>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    private function formatExpiryDate($expiryDate)
    {
        $date = \DateTime::createFromFormat('Y-m-d', $expiryDate);
        if ($date instanceof \DateTime) {
            return $date->format('d/m/Y');
        }
        return $expiryDate;
    }

    private function getPasswordResetTemplate($fullName, $resetLink)
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Request</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Roboto', Arial, sans-serif; background-color: #f4f6f8; color: #333;">
    <table role="presentation" style="width: 100%; max-width: 600px; margin: 20px auto; background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
        <tr>
            <td style="background-color: rgb(146, 21, 21); padding: 20px; text-align: center; border-top-left-radius: 8px; border-top-right-radius: 8px;">
                <h1 style="color: #ffffff; margin: 0; font-size: 24px; font-weight: 500;">Password Reset Request</h1>
            </td>
        </tr>
        <tr>
            <td style="padding: 30px;">
                <h2 style="color: rgb(146, 21, 21); font-size: 20px; margin-top: 0;">Reset Your Password</h2>
                <p style="font-size: 16px; line-height: 1.6; margin: 0 0 20px;">
                    Dear <strong>{$fullName}</strong>,
                </p>
                <p style="font-size: 16px; line-height: 1.6; margin: 0 0 20px;">
                    We received a request to reset your password for your Advanced Contracting Security account. Click the button below to set a new password. This link will expire in 1 hour.
                </p>
                <table role="presentation" style="width: 100%; text-align: center;">
                    <tr>
                        <td>
                            <a href="{$resetLink}" style="display: inline-block; padding: 12px 24px; background-color: rgb(146, 21, 21); color: #ffffff; text-decoration: none; border-radius: 4px; font-size: 16px; font-weight: 500;">Reset Password</a>
                        </td>
                    </tr>
                </table>
                <p style="font-size: 16px; line-height: 1.6; margin: 20px 0 0;">
                    If you did not request a password reset, please ignore this email or contact our support team.
                </p>
            </td>
        </tr>
        <tr>
            <td style="background-color: #f4f6f8; padding: 20px; text-align: center; border-bottom-left-radius: 8px; border-bottom-right-radius: 8px;">
                <p style="font-size: 12px; color: #66787d; margin: 0;">
                    This is an automated message. Please do not reply directly to this email.
                </p>
                <p style="font-size: 12px; color: #66787d; margin: 5px 0 0;">
                    © 2025 Advanced Contracting Security. All rights reserved.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }
}
?>
