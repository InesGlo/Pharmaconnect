<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/lib/PHPMailer/Exception.php';
require_once __DIR__.'/lib/PHPMailer/PHPMailer.php';
require_once __DIR__.'/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendOTPEmail(string $toEmail, string $toName, string $code, string $purpose): bool {
    if (!MAIL_ENABLED) return true; // skip if disabled

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $purposeText = match($purpose) {
            'register' => 'verify your email address',
            'login'    => 'confirm your login',
            'reset'    => 'reset your password',
            default    => 'verify your identity',
        };

        $mail->isHTML(true);
        $mail->Subject = 'Your PharmaConnect Rwanda verification code: '.$code;
        $mail->Body    = '
<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:Inter,Arial,sans-serif;background:#f0f4f8;margin:0;padding:30px 0">
<div style="max-width:520px;margin:0 auto;background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.1)">
  <div style="background:linear-gradient(135deg,#0038a8,#1a6bff);padding:36px 40px;text-align:center">
    <div style="display:inline-flex;align-items:center;gap:10px;margin-bottom:10px">
      <div style="width:40px;height:40px;background:rgba(255,255,255,.2);border-radius:10px;display:inline-flex;align-items:center;justify-content:center;font-size:20px">💊</div>
      <span style="font-size:20px;font-weight:800;color:#fff">PharmaConnect Rwanda</span>
    </div>
    <p style="color:rgba(255,255,255,.82);margin:0;font-size:14px">Medicine Ordering Platform</p>
  </div>
  <div style="padding:40px">
    <h2 style="font-size:22px;color:#0d1117;margin:0 0 10px;font-weight:800">Hello, '.htmlspecialchars($toName).'</h2>
    <p style="font-size:15px;color:#64748b;margin:0 0 28px;line-height:1.6">Use the code below to '.$purposeText.'. This code expires in <strong>'.OTP_EXPIRY_MINUTES.' minutes</strong>.</p>
    <div style="background:#f0f4f8;border-radius:14px;padding:28px;text-align:center;margin-bottom:28px;border:2px dashed #c7d7fc">
      <div style="font-size:44px;font-weight:900;letter-spacing:12px;color:#0052cc;font-family:monospace">'.$code.'</div>
      <div style="font-size:12px;color:#94a3b8;margin-top:10px">Enter this code on PharmaConnect Rwanda</div>
    </div>
    <div style="background:#fef3c7;border-radius:10px;padding:14px 18px;border-left:4px solid #f59e0b;margin-bottom:24px">
      <p style="margin:0;font-size:13px;color:#92400e"><strong>⚠️ Security notice:</strong> Never share this code with anyone. PharmaConnect Rwanda staff will never ask for your code.</p>
    </div>
    <p style="font-size:13px;color:#94a3b8;margin:0">If you did not request this, you can safely ignore this email.</p>
  </div>
  <div style="background:#f8fafc;padding:20px 40px;border-top:1px solid #e2e8f0;text-align:center">
    <p style="font-size:12px;color:#94a3b8;margin:0">© 2026 PharmaConnect Rwanda · Musanze & Kigali, Rwanda</p>
  </div>
</div>
</body></html>';
        $mail->AltBody = "PharmaConnect Rwanda\n\nYour verification code: $code\n\nThis code expires in ".OTP_EXPIRY_MINUTES." minutes.\n\nDo not share this code with anyone.";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('PHPMailer error: '.$mail->ErrorInfo);
        return false;
    }
}
