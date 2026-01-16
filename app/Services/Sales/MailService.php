<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

class MailService
{
    private $host = 'smtp.gmail.com';
    private $port = 587;
    private $userEmail;
    private $clientId;
    private $clientSecret;
    private $refreshToken;

    public function __construct()
    {
        $this->userEmail = getenv('GOOGLE_USER_EMAIL') ?: "smtpdevelopermail@gmail.com";
        $this->clientId = getenv('GOOGLE_CLIENT_ID');
        $this->clientSecret = getenv('GOOGLE_CLIENT_SECRET');
        $this->refreshToken = getenv('GOOGLE_REFRESH_TOKEN');
    }

    public function sendEmail($to, $subject, $body, $attachments = [])
    {
        $mail = new PHPMailer(true);

        try {
            // SMTP Settings
            $mail->isSMTP();
            $mail->Host = $this->host;
            $mail->SMTPAuth = true;
            $mail->Port = $this->port;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

            // OAuth2 Authentication
            $mail->AuthType = 'XOAUTH2';
            $mail->setOAuth(new \PHPMailer\PHPMailer\OAuth([
                'provider' => new \League\OAuth2\Client\Provider\Google([
                    'clientId' => $this->clientId,
                    'clientSecret' => $this->clientSecret,
                ]),
                'userName' => $this->userEmail,
                'clientId' => $this->clientId,
                'clientSecret' => $this->clientSecret,
                'refreshToken' => $this->refreshToken,
            ]));

            // Recipients
            $mail->setFrom($this->userEmail, 'Homzinterio');
            if (is_array($to)) {
                foreach ($to as $addr) $mail->addAddress($addr);
            } else {
                $mail->addAddress($to);
            }

            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;

            // Attachments
            foreach ($attachments as $file) {
                if (file_exists($file)) {
                    $mail->addAttachment($file);
                }
            }

            return $mail->send();
        } catch (\Throwable $e) {
            error_log("Mail Error: " . $e->getMessage());
            error_log("PHPMailer Info: " . $mail->ErrorInfo);
            return false;
        }
    }

    /**
     * Send the initial proposal booking link to the client
     */
    public function sendProposalBookingLink($clientEmail, $clientName, $projectName, $bookingToken)
    {
        $bookingUrl = BASE_PATH . "/client/booking/" . $bookingToken;

        $subject = "Interior Design Proposal Confirmation - " . $projectName;
        $body = "
<div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
    <h2 style='color: #292a2b;'>Hello {$clientName},</h2>
    <p>We are excited to move forward with your interior design project <strong>{$projectName}</strong>!</p>
    <p>Please review your project proposal and finalize the booking by clicking the button below:</p>
    <div style='margin: 30px 0;'>
        <a href='{$bookingUrl}' style='background-color: #292a2b; color: #fff; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Review & Confirm Booking</a>
    </div>
    <p>If the button doesn't work, you can copy and paste this link into your browser:</p>
    <p><a href='{$bookingUrl}'>{$bookingUrl}</a></p>
    <hr style='border: 0; border-top: 1px solid #eee; margin: 30px 0;'>
    <p style='font-size: 0.9em; color: #777;'>Thank you for choosing Homzinterio!</p>
</div>
";

        return $this->sendEmail($clientEmail, $subject, $body);
    }
}
