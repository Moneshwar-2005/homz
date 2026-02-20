<?php
class MailHelper
{
    /**
     * Send an email.
     * This is a basic wrapper around PHP's mail() function.
     * In a production environment, this should be replaced with a robust library like PHPMailer or an API like SendGrid.
     */
    public static function send(string $to, string $subject, string $message, array $extraHeaders = []): bool
    {
        $headers = [
            'From' => 'noreply@homzinterio.com',
            'X-Mailer' => 'PHP/' . phpversion(),
            'Content-Type' => 'text/plain; charset=utf-8'
        ];

        // Merge extra headers if any
        $headers = array_merge($headers, $extraHeaders);

        // Convert headers array to string
        $headerString = "";
        foreach ($headers as $key => $value) {
            $headerString .= "$key: $value\r\n";
        }

        // Send email
        try {
            // Using @ to suppress warnings if mail() is not configured
            return @mail($to, $subject, $message, $headerString);
        } catch (Exception $e) {
            error_log("Failed to send email to $to: " . $e->getMessage());
            return false;
        }
    }
}
