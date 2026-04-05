<?php
// Handles all outgoing emails for TakaStrategist.
// Methods: sendVerificationEmail, sendPasswordResetEmail

require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../config/env.php';

class MailService {

    private string $appBase;

    public function __construct() {
        $this->appBase = env('APP_BASE', '');
    }

    public function sendVerificationEmail(string $email, string $name, string $token): bool {
        $verifyUrl = $this->buildUrl('/verify-email?token=' . $token);
        return $this->send($email, $name, 'Verify your TakaStrategist email address', $this->verificationTemplate($name, $verifyUrl));
    }

    public function sendPasswordResetEmail(string $email, string $name, string $token): bool {
        $resetUrl = $this->buildUrl('/forgot?token=' . $token);
        return $this->send($email, $name, 'Reset your TakaStrategist password', $this->resetTemplate($name, $resetUrl, $token));
    }

    private function send(string $toEmail, string $toName, string $subject, string $htmlBody): bool {
        try {
            $mail = createMailer();
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>'], "\n", $htmlBody));
            $mail->send();
            return true;
        } catch (\Exception $e) {
            error_log("MailService error sending to $toEmail: " . $e->getMessage());
            return false;
        }
    }

    private function buildUrl(string $path): string {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $protocol . '://' . $host . $this->appBase . $path;
    }

    private function verificationTemplate(string $name, string $verifyUrl): string {
        $firstName = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there');
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Verify your email - TakaStrategist</title>
</head>
<body style="margin:0;padding:0;background:#0f172a;font-family:'Segoe UI',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#0f172a;padding:40px 20px;">
    <tr><td align="center">
      <table width="560" cellpadding="0" cellspacing="0" style="background:#1e293b;border-radius:16px;overflow:hidden;border:1px solid rgba(255,255,255,0.06);">
        <tr>
          <td style="background:linear-gradient(135deg,#6366f1,#8b5cf6);padding:36px 40px;text-align:center;">
            <div style="font-size:28px;font-weight:800;color:#fff;letter-spacing:-0.5px;">TakaStrategist</div>
            <div style="font-size:14px;color:rgba(255,255,255,0.8);margin-top:6px;">Your Smart Personal Finance Assistant</div>
          </td>
        </tr>
        <tr>
          <td style="padding:40px;">
            <h2 style="margin:0 0 16px;font-size:22px;font-weight:700;color:#f1f5f9;">Hi {$firstName}, confirm your email</h2>
            <p style="margin:0 0 24px;font-size:15px;color:#94a3b8;line-height:1.7;">
              Thanks for signing up! Click the button below to verify your email and activate your account.
              This link expires in <strong style="color:#e2e8f0;">24 hours</strong>.
            </p>
            <table cellpadding="0" cellspacing="0" style="margin:0 auto 32px;">
              <tr>
                <td align="center" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:10px;">
                  <a href="{$verifyUrl}" style="display:inline-block;padding:14px 36px;font-size:15px;font-weight:700;color:#fff;text-decoration:none;">
                    Verify Email Address
                  </a>
                </td>
              </tr>
            </table>
            <p style="margin:0 0 8px;font-size:13px;color:#64748b;">Button not working? Copy and paste this link:</p>
            <p style="margin:0 0 32px;font-size:12px;word-break:break-all;"><a href="{$verifyUrl}" style="color:#6366f1;">{$verifyUrl}</a></p>
            <div style="background:#0f172a;border-radius:10px;padding:16px 20px;border:1px solid rgba(255,255,255,0.04);">
              <p style="margin:0;font-size:13px;color:#64748b;line-height:1.6;">
                <strong style="color:#94a3b8;">Didn't sign up?</strong> You can safely ignore this email.
              </p>
            </div>
          </td>
        </tr>
        <tr>
          <td style="padding:20px 40px;border-top:1px solid rgba(255,255,255,0.04);text-align:center;">
            <p style="margin:0;font-size:12px;color:#475569;">&copy; 2025 TakaStrategist &middot; Automated message, please do not reply.</p>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
    }

    private function resetTemplate(string $name, string $resetUrl, string $token): string {
        $firstName = htmlspecialchars(explode(' ', trim($name))[0] ?: 'there');
        $safeToken = htmlspecialchars($token);
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reset your password - TakaStrategist</title>
</head>
<body style="margin:0;padding:0;background:#0f172a;font-family:'Segoe UI',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#0f172a;padding:40px 20px;">
    <tr><td align="center">
      <table width="560" cellpadding="0" cellspacing="0" style="background:#1e293b;border-radius:16px;overflow:hidden;border:1px solid rgba(255,255,255,0.06);">
        <tr>
          <td style="background:linear-gradient(135deg,#6366f1,#8b5cf6);padding:36px 40px;text-align:center;">
            <div style="font-size:28px;font-weight:800;color:#fff;letter-spacing:-0.5px;">TakaStrategist</div>
            <div style="font-size:14px;color:rgba(255,255,255,0.8);margin-top:6px;">Your Smart Personal Finance Assistant</div>
          </td>
        </tr>
        <tr>
          <td style="padding:40px;">
            <h2 style="margin:0 0 16px;font-size:22px;font-weight:700;color:#f1f5f9;">Password Reset Request</h2>
            <p style="margin:0 0 24px;font-size:15px;color:#94a3b8;line-height:1.7;">
              Hi {$firstName}, we received a request to reset your TakaStrategist password.
              This link expires in <strong style="color:#e2e8f0;">1 hour</strong>.
            </p>
            <table cellpadding="0" cellspacing="0" style="margin:0 auto 24px;">
              <tr>
                <td align="center" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:10px;">
                  <a href="{$resetUrl}" style="display:inline-block;padding:14px 36px;font-size:15px;font-weight:700;color:#fff;text-decoration:none;">
                    Reset My Password
                  </a>
                </td>
              </tr>
            </table>
            <div style="background:#0f172a;border-radius:10px;padding:16px 20px;margin-bottom:24px;border:1px solid rgba(99,102,241,0.3);">
              <p style="margin:0 0 6px;font-size:12px;color:#64748b;">Or enter this token manually on the reset page:</p>
              <p style="margin:0;font-size:14px;font-family:monospace;color:#6366f1;word-break:break-all;">{$safeToken}</p>
            </div>
            <p style="margin:0 0 8px;font-size:13px;color:#64748b;">Button not working? Copy and paste this link:</p>
            <p style="margin:0 0 32px;font-size:12px;word-break:break-all;"><a href="{$resetUrl}" style="color:#6366f1;">{$resetUrl}</a></p>
            <div style="background:#0f172a;border-radius:10px;padding:16px 20px;border:1px solid rgba(255,255,255,0.04);">
              <p style="margin:0;font-size:13px;color:#64748b;line-height:1.6;">
                <strong style="color:#94a3b8;">Didn't request this?</strong> Ignore this email. Your password will not change.
              </p>
            </div>
          </td>
        </tr>
        <tr>
          <td style="padding:20px 40px;border-top:1px solid rgba(255,255,255,0.04);text-align:center;">
            <p style="margin:0;font-size:12px;color:#475569;">&copy; 2025 TakaStrategist &middot; Automated message, please do not reply.</p>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
    }
}
?>
