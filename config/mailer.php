<?php
// PHPMailer factory. Returns a configured PHPMailer instance ready to send.
// All SMTP settings are read from .env via env().

require_once __DIR__ . '/env.php';

$composerAutoload = __DIR__ . '/../vendor/autoload.php';
$manualMailer     = __DIR__ . '/../lib/phpmailer/PHPMailer.php';
$manualSMTP       = __DIR__ . '/../lib/phpmailer/SMTP.php';
$manualException  = __DIR__ . '/../lib/phpmailer/Exception.php';

if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
} elseif (file_exists($manualMailer)) {
    require_once $manualException;
    require_once $manualSMTP;
    require_once $manualMailer;
} else {
    error_log('PHPMailer not found. Run: composer require phpmailer/phpmailer');
    throw new RuntimeException('Mail library not installed. See config/mailer.php for instructions.');
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Returns a fully configured PHPMailer instance. All settings come from .env.
function createMailer(): PHPMailer {
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host       = env('MAIL_HOST', 'smtp.gmail.com');
    $mail->SMTPAuth   = true;
    $mail->Username   = env('MAIL_USER');
    $mail->Password   = env('MAIL_PASS');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = (int) env('MAIL_PORT', 587);

    $mail->CharSet  = 'UTF-8';
    $mail->Encoding = 'base64';

    $mail->setFrom(
        env('MAIL_FROM', env('MAIL_USER')),
        env('MAIL_FROM_NAME', 'TakaStrategist')
    );
    $mail->addReplyTo(
        env('MAIL_FROM', env('MAIL_USER')),
        env('MAIL_FROM_NAME', 'TakaStrategist')
    );

    $mail->SMTPDebug = SMTP::DEBUG_OFF;

    return $mail;
}
?>
