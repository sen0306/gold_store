<?php
// Sends the account activation email through Gmail SMTP.
use PHPMailer\PHPMailer\PHPMailer;

require __DIR__ . '/../lib/PHPMailer/Exception.php';
require __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require __DIR__ . '/../lib/PHPMailer/SMTP.php';

function mail_config(): array {
    return require __DIR__ . '/mail.php';
}

// Throws PHPMailer\PHPMailer\Exception if the email cannot be sent
function send_activation_email(string $to, string $name, string $link): void {
    $cfg = mail_config();
    if ($cfg['gmail_address'] === '' || $cfg['app_password'] === '') {
        throw new RuntimeException('config/mail.php is not filled in');
    }

    $mail = new PHPMailer(true);   // true: throw on errors instead of returning false
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $cfg['gmail_address'];
    $mail->Password = $cfg['app_password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom($cfg['gmail_address'], $cfg['from_name']);
    $mail->addAddress($to, $name);

    $safeName = htmlspecialchars($name, ENT_QUOTES);
    $safeLink = htmlspecialchars($link, ENT_QUOTES);

    $mail->isHTML(true);
    $mail->Subject = 'Activate your ' . $cfg['from_name'] . ' account';
    $mail->Body = "
        <div style=\"font-family:Arial,sans-serif;max-width:480px;margin:auto;color:#222\">
            <h2 style=\"color:#b38a12\">{$cfg['from_name']}</h2>
            <p>Hi {$safeName},</p>
            <p>Thanks for registering. Click the button below to activate your account.</p>
            <p style=\"margin:28px 0\">
                <a href=\"{$safeLink}\" style=\"background:#222;color:#fff;padding:12px 24px;text-decoration:none\">Activate account</a>
            </p>
            <p style=\"font-size:13px;color:#777\">Or open this link: <br>{$safeLink}</p>
            <p style=\"font-size:13px;color:#777\">If you did not register, you can ignore this email.</p>
        </div>";
    $mail->AltBody = "Hi {$name},\n\nActivate your account by opening this link:\n{$link}\n\nIf you did not register, ignore this email.";

    $mail->send();
}
