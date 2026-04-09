<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

class MailService
{
  private $host;
  private $port;
  private $userEmail;
  private $userPass;
  private $fromEmail;
  private $fromName;
  private SettingsService $settingsService;

  public function __construct(SettingsService $settingsService)
  {
    $this->settingsService = $settingsService;
    
    $this->host = $this->settingsService->get('SMTP_HOST') ?: 'smtp-relay.brevo.com';
    $this->port = (int) ($this->settingsService->get('SMTP_PORT') ?: 587);
    $this->userEmail = $this->settingsService->get('SMTP_USER') ?: 'a685ce001@smtp-brevo.com';
    $this->userPass = $this->settingsService->get('SMTP_PASS') ?: 'c4MVfpOSFPrWsYbm';
    $this->fromEmail = $this->settingsService->get('SMTP_FROM_EMAIL') ?: $this->userEmail;
    $this->fromName = $this->settingsService->get('SMTP_FROM_NAME') ?: "Homzinterio Support";
  }

  /**
   * Build the absolute base URL (http://host/BASE_PATH)
   */
  private function getFullBaseUrl(): string
  {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $protocol . '://' . $host . BASE_PATH;
  }

  public function sendEmail($to, $subject, $body, $attachments = [])
  {
    $mail = new PHPMailer(true);

    try {
      // SMTP Settings
      $mail->isSMTP();
      $mail->Host = $this->host;
      $mail->SMTPAuth = true;
      $mail->Username = $this->userEmail;
      $mail->Password = $this->userPass;
      $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
      $mail->Port = $this->port;

      // Sender
      $mail->setFrom($this->fromEmail, $this->fromName);

      // Recipients
      if (is_array($to)) {
        foreach ($to as $addr)
          $mail->addAddress($addr);
      } else {
        $mail->addAddress($to);
      }

      // Content
      $mail->isHTML(true);
      $mail->Subject = $subject;
      $mail->Body = $body;

      // Attachments
      foreach ($attachments as $file) {
        if (file_exists($file))
          $mail->addAttachment($file);
      }

      return $mail->send();
    } catch (\Throwable $e) {
      error_log("Mail Error: " . $e->getMessage());
      error_log("PHPMailer Info: " . $mail->ErrorInfo);
      return false;
    }
  }

  // ─── EMAIL WRAPPER ────────────────────────────────────────────────────────

  /**
   * Wrap content in a modern, branded email shell
   */
  private function emailShell(string $content): string
  {
    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Homzinterio</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f5f7;font-family:'Segoe UI',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7;padding:40px 0;">
  <tr>
    <td align="center">
      <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.08);">

        <!-- Header -->
        <tr>
          <td style="background:linear-gradient(135deg,#0f172a 0%,#1e293b 100%);padding:32px 40px;text-align:center;">
            <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:700;letter-spacing:1px;">Homzinterio</h1>
            <p style="margin:6px 0 0;color:#94a3b8;font-size:13px;letter-spacing:2px;text-transform:uppercase;">Interior Design Excellence</p>
          </td>
        </tr>

        <!-- Body -->
        <tr>
          <td style="padding:40px;">
            {$content}
          </td>
        </tr>

        <!-- Footer -->
        <tr>
          <td style="background:#f8fafc;padding:24px 40px;border-top:1px solid #e2e8f0;text-align:center;">
            <p style="margin:0 0 8px;font-size:12px;color:#94a3b8;">Homzinterio &bull; Bangalore, India</p>
            <p style="margin:0;font-size:12px;color:#cbd5e1;">This email was sent by Homzinterio. Please do not reply directly to this email.</p>
          </td>
        </tr>

      </table>
    </td>
  </tr>
</table>
</body>
</html>
HTML;
  }

  // ─── EMAILS ───────────────────────────────────────────────────────────────

  /**
   * Send the initial proposal/booking link to the client
   */
  public function sendProposalBookingLink($clientEmail, $clientName, $projectName, $bookingToken)
  {
    $baseUrl = $this->getFullBaseUrl();
    $bookingUrl = $baseUrl . "/client/booking/" . $bookingToken;
    $pwaUrl = $baseUrl . "/";

    $subject = "Your Interior Design Proposal is Ready – " . $projectName;

    $content = <<<HTML
<h2 style="margin:0 0 8px;font-size:26px;color:#0f172a;">Hello {$clientName},</h2>
<p style="margin:0 0 24px;font-size:15px;color:#475569;">We're excited to get started on your project <strong style="color:#0f172a;">{$projectName}</strong>!</p>

<p style="font-size:15px;color:#475569;line-height:1.6;margin:0 0 32px;">
  Your personalised interior design proposal is ready. Please review it and confirm your booking using the button below.
</p>

<!-- CTA Button -->
<table width="100%" cellpadding="0" cellspacing="0">
  <tr>
    <td align="center" style="padding-bottom:32px;">
      <a href="{$bookingUrl}"
        style="display:inline-block;background:linear-gradient(135deg,#0f172a,#334155);color:#ffffff;text-decoration:none;padding:16px 40px;border-radius:50px;font-size:15px;font-weight:700;letter-spacing:0.5px;">
        📋 Review &amp; Confirm Booking
      </a>
    </td>
  </tr>
</table>

<!-- Divider -->
<hr style="border:none;border-top:1px solid #e2e8f0;margin:0 0 24px;">

<p style="font-size:13px;color:#94a3b8;margin:0 0 8px;">Button not working? Copy and paste this link:</p>
<p style="margin:0;word-break:break-all;">
  <a href="{$bookingUrl}" style="color:#3b82f6;font-size:13px;">{$bookingUrl}</a>
</p>

<!-- PWA Install CTA -->
<div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:12px;padding:20px 24px;margin-top:32px;">
  <p style="margin:0 0 8px;font-size:14px;font-weight:700;color:#0369a1;">📱 Track Your Project Anytime</p>
  <p style="margin:0 0 14px;font-size:13px;color:#0284c7;line-height:1.5;">
    Install the Homzinterio app on your phone or desktop for instant project updates, timeline tracking, and document access.
  </p>
  <a href="{$pwaUrl}" style="display:inline-block;background:#0284c7;color:#fff;text-decoration:none;padding:10px 24px;border-radius:50px;font-size:13px;font-weight:700;">
    Install App →
  </a>
</div>

<p style="margin:32px 0 0;font-size:14px;color:#64748b;">
  Best regards,<br>
  <strong style="color:#0f172a;">The Homzinterio Team</strong>
</p>
HTML;

    return $this->sendEmail($clientEmail, $subject, $this->emailShell($content));
  }

  /**
   * Send booking confirmation email with portal credentials and document links
   */
  public function sendBookingConfirmationEmail($clientEmail, $clientName, $projectName, $bookingToken, $estimateId, $planPdfUrl = null, $tempPassword = null)
 {
    $baseUrl = $this->getFullBaseUrl();
    $loginUrl = $baseUrl . "/client/login";
    $bookingFormUrl = $baseUrl . "/projects/booking-form/" . $bookingToken;
    $pwaUrl = $baseUrl . "/";

    // Look up the estimate's own token (different from project booking_token)
    $estimateUrl = $baseUrl . "/estimates/download/" . $bookingToken; // fallback
    try {
      $db = Database::getConnection();
      $stmt = $db->prepare("SELECT token FROM estimates WHERE id = ? LIMIT 1");
      $stmt->execute([$estimateId]);
      $estimateToken = $stmt->fetchColumn();
      if ($estimateToken) {
        $estimateUrl = $baseUrl . "/estimates/download/" . $estimateToken;
      }
    } catch (\Throwable $e) {
      error_log('[MailService] Could not fetch estimate token: ' . $e->getMessage());
    }

    // Credentials block
    $credBlock = $tempPassword
      ? "<tr><td style='padding:6px 0;font-size:14px;color:#475569;'><strong>Username:</strong> {$clientEmail}</td></tr>
               <tr><td style='padding:6px 0;font-size:14px;color:#475569;'><strong>Temporary Password:</strong> <code style='background:#e2e8f0;padding:3px 8px;border-radius:6px;font-size:13px;color:#0f172a;'>{$tempPassword}</code></td></tr>
               <tr><td style='padding:10px 0 0;font-size:12px;color:#94a3b8;'>You will be asked to change your password upon first login.</td></tr>"
      : "<tr><td style='padding:6px 0;font-size:14px;color:#475569;'><strong>Username:</strong> {$clientEmail}</td></tr>
               <tr><td style='padding:6px 0;font-size:14px;color:#475569;'>Use your existing account password to log in.</td></tr>";

    // Plan PDF button
    $planBtnHtml = "";
    if ($planPdfUrl) {
      $fullPlanUrl = $baseUrl . "/" . $planPdfUrl;
      $planBtnHtml = <<<HTML
<tr>
  <td style="padding-bottom:12px;">
    <a href="{$fullPlanUrl}"
      style="display:block;background:#fffbeb;border:1px solid #fcd34d;color:#92400e;text-decoration:none;padding:14px 20px;border-radius:10px;font-size:14px;font-weight:700;">
      📐 Download Project Plan
    </a>
  </td>
</tr>
HTML;
    }

    $subject = "🎉 Your Booking is Confirmed – " . $projectName;

    $content = <<<HTML
<!-- Celebration Header -->
<div style="text-align:center;margin-bottom:32px;">
  <div style="font-size:48px;margin-bottom:12px;">🏠</div>
  <h2 style="margin:0 0 8px;font-size:28px;color:#0f172a;font-weight:800;">Booking Confirmed!</h2>
  <p style="margin:0;font-size:15px;color:#64748b;">Your dream home is now in progress</p>
</div>

<p style="font-size:15px;color:#475569;line-height:1.6;margin:0 0 8px;">Hello <strong style="color:#0f172a;">{$clientName}</strong>,</p>
<p style="font-size:15px;color:#475569;line-height:1.6;margin:0 0 32px;">
  Thank you for choosing Homzinterio. Your project <strong style="color:#0f172a;">{$projectName}</strong> has been successfully booked. We are thrilled to bring your vision to life!
</p>

<!-- Portal Access Card -->
<div style="background:linear-gradient(135deg,#0f172a 0%,#1e293b 100%);border-radius:14px;padding:28px;margin-bottom:28px;">
  <p style="margin:0 0 16px;font-size:13px;color:#94a3b8;text-transform:uppercase;letter-spacing:2px;font-weight:700;">Your Client Portal</p>
  <table width="100%" cellpadding="0" cellspacing="0">
    {$credBlock}
  </table>
  <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px;">
    <tr>
      <td>
        <a href="{$loginUrl}"
          style="display:inline-block;background:#ffffff;color:#0f172a;text-decoration:none;padding:12px 28px;border-radius:50px;font-size:14px;font-weight:800;">
          🔐 Login to Portal
        </a>
      </td>
    </tr>
  </table>
</div>

<!-- Documents -->
<p style="font-size:14px;font-weight:700;color:#0f172a;margin:0 0 14px;text-transform:uppercase;letter-spacing:1px;">📁 Your Documents</p>
<table width="100%" cellpadding="0" cellspacing="0">
  <tr>
    <td style="padding-bottom:12px;">
      <a href="{$bookingFormUrl}"
        style="display:block;background:#f0f9ff;border:1px solid #bae6fd;color:#0369a1;text-decoration:none;padding:14px 20px;border-radius:10px;font-size:14px;font-weight:700;">
        📝 Download Signed Booking Form
      </a>
    </td>
  </tr>
  <tr>
    <td style="padding-bottom:12px;">
      <a href="{$estimateUrl}"
        style="display:block;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;text-decoration:none;padding:14px 20px;border-radius:10px;font-size:14px;font-weight:700;">
        📊 Download Final Estimate
      </a>
    </td>
  </tr>
  {$planBtnHtml}
</table>

<!-- PWA Install -->
<div style="background:#fafafa;border:1px solid #e2e8f0;border-radius:12px;padding:20px 24px;margin-top:24px;">
  <p style="margin:0 0 6px;font-size:14px;font-weight:700;color:#0f172a;">📲 Install Our App for Real-Time Updates</p>
  <p style="margin:0 0 14px;font-size:13px;color:#64748b;line-height:1.5;">
    Stay on top of your project — track milestones, view documents, and communicate with your designer — all from one app on your phone or desktop.
  </p>
  <a href="{$pwaUrl}"
    style="display:inline-block;background:#0f172a;color:#ffffff;text-decoration:none;padding:10px 24px;border-radius:50px;font-size:13px;font-weight:700;">
    📱 Open &amp; Install App
  </a>
</div>

<p style="margin:32px 0 0;font-size:14px;color:#64748b;line-height:1.6;">
  Our team will reach out to you shortly to discuss the next steps in your design journey. We look forward to creating something extraordinary together!<br><br>
  Warm regards,<br>
  <strong style="color:#0f172a;">The Homzinterio Team</strong>
</p>
HTML;

    return $this->sendEmail($clientEmail, $subject, $this->emailShell($content));
  }

  /**
   * Send notification to client when timeline is generated
   */
  public function sendTimelineGeneratedEmail($clientEmail, $clientName, $projectName, $timeline = [])
  {
    $baseUrl = $this->getFullBaseUrl();
    $loginUrl = $baseUrl . "/client/login";
    $pwaUrl = $baseUrl . "/";

    $subject = "📅 Your Project Timeline is Ready – " . $projectName;

    $timelineRows = "";
    if (!empty($timeline)) {
        foreach ($timeline as $step) {
            $date = date('d M Y', strtotime($step['rescheduled_date'] ?: $step['planned_date']));
            $statusColor = $step['status'] === 'completed' ? '#166534' : ($step['status'] === 'skipped' ? '#64748b' : '#0f172a');
            $statusBg = $step['status'] === 'completed' ? '#f0fdf4' : ($step['status'] === 'skipped' ? '#f1f5f9' : '#ffffff');
            $statusText = ucfirst($step['status']);

            $timelineRows .= <<<HTML
<tr>
  <td style="padding:12px;border-bottom:1px solid #e2e8f0;font-size:14px;color:#0f172a;">{$step['step_name']}</td>
  <td style="padding:12px;border-bottom:1px solid #e2e8f0;font-size:14px;color:#64748b;">{$date}</td>
  <td style="padding:12px;border-bottom:1px solid #e2e8f0;text-align:right;">
    <span style="display:inline-block;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:700;background:{$statusBg};color:{$statusColor};text-transform:uppercase;">{$statusText}</span>
  </td>
</tr>
HTML;
        }
    }

    $timelineTable = "";
    if ($timelineRows) {
        $timelineTable = <<<HTML
<div style="margin:32px 0;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
  <div style="background:#f8fafc;padding:12px 16px;border-bottom:1px solid #e2e8f0;">
    <p style="margin:0;font-size:13px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:1px;">Project Schedule Summary</p>
  </div>
  <table width="100%" cellpadding="0" cellspacing="0">
    {$timelineRows}
  </table>
</div>
HTML;
    }

    $content = <<<HTML
<h2 style="margin:0 0 8px;font-size:26px;color:#0f172a;">Good news, {$clientName}!</h2>
<p style="margin:0 0 24px;font-size:15px;color:#475569;">Your project <strong style="color:#0f172a;">{$projectName}</strong> now has a confirmed timeline.</p>

<p style="font-size:15px;color:#475569;line-height:1.6;margin:0;">
  Our team has mapped out the milestones for your project. Below is a summary of your upcoming project schedule:
</p>

{$timelineTable}

<p style="font-size:15px;color:#475569;line-height:1.6;margin:0 0 32px;">
  You can track the progress in detail, view site photos, and achieved milestones through your client portal.
</p>

<!-- CTA Button -->
<table width="100%" cellpadding="0" cellspacing="0">
  <tr>
    <td align="center" style="padding-bottom:32px;">
      <a href="{$loginUrl}"
        style="display:inline-block;background:linear-gradient(135deg,#0f172a,#334155);color:#ffffff;text-decoration:none;padding:16px 40px;border-radius:50px;font-size:15px;font-weight:700;letter-spacing:0.5px;">
        🗓️ View Full Interactive Timeline
      </a>
    </td>
  </tr>
</table>

<!-- PWA Install CTA -->
<div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:12px;padding:20px 24px;">
  <p style="margin:0 0 8px;font-size:14px;font-weight:700;color:#0369a1;">📱 Instant Updates on Your Phone</p>
  <p style="margin:0 0 14px;font-size:13px;color:#0284c7;line-height:1.5;">
    Install our app for real-time push notifications whenever a milestone is achieved or a schedule changes.
  </p>
  <a href="{$pwaUrl}" style="display:inline-block;background:#0284c7;color:#fff;text-decoration:none;padding:10px 24px;border-radius:50px;font-size:13px;font-weight:700;">
    Install App →
  </a>
</div>

<p style="margin:32px 0 0;font-size:14px;color:#64748b;">
  Best regards,<br>
  <strong style="color:#0f172a;">The Homzinterio Team</strong>
</p>
HTML;

    return $this->sendEmail($clientEmail, $subject, $this->emailShell($content));
  }
}
