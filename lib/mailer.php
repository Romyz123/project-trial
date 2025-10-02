<?php
require_once __DIR__.'/../config/config.php';

// Try to load Composer autoload for PHPMailer from common locations
$__mailer_autoload_used = '';
$__root = dirname(__DIR__, 2); // from public/lib -> project root
$__paths = [
    $__root.'/vendor/autoload.php',                 // preferred absolute path
    __DIR__.'/../../vendor/autoload.php',           // relative up 2
    __DIR__.'/../vendor/autoload.php',              // relative up 1
    __DIR__.'/vendor/autoload.php',                 // same dir
];
foreach ($__paths as $autoload) {
    if (is_file($autoload)) { require_once $autoload; $__mailer_autoload_used = $autoload; break; }
}
if ($__mailer_autoload_used === '') {
    @file_put_contents(__DIR__.'/../mail.log', '['.date('Y-m-d H:i:s')."] PHPMailer autoload not found; checked: ".implode(' | ',$__paths)."\n", FILE_APPEND);
} else {
    @file_put_contents(__DIR__.'/../mail.log', '['.date('Y-m-d H:i:s')."] Using autoload: {$__mailer_autoload_used}\n", FILE_APPEND);
}

function mailer_log(string $text): void {
    @file_put_contents(__DIR__.'/../mail.log', '['.date('Y-m-d H:i:s')."] $text\n", FILE_APPEND);
}

function mailer_cfg(): array {
    $cfg = $GLOBALS['MAILER_CFG'] ?? [];
    $cfg['transport']  = $cfg['transport']  ?? 'smtp';
    $cfg['from_email'] = $cfg['from_email'] ?? (defined('MAIL_FROM_EMAIL') ? MAIL_FROM_EMAIL : 'no-reply@example.com');
    $cfg['from_name']  = $cfg['from_name']  ?? (defined('MAIL_FROM_NAME')  ? MAIL_FROM_NAME  : 'App');
    $cfg['dev_mode']   = array_key_exists('dev_mode', $cfg) ? (bool)$cfg['dev_mode'] : (defined('MAIL_DEV_MODE') ? MAIL_DEV_MODE : true);
    $cfg['debug']      = array_key_exists('debug', $cfg) ? (bool)$cfg['debug'] : false; // optional SMTP debug

    // SMTP defaults (legacy constants)
    $cfg['host']     = $cfg['host']     ?? (defined('MAIL_SMTP_HOST')   ? MAIL_SMTP_HOST   : 'localhost');
    $cfg['port']     = $cfg['port']     ?? (defined('MAIL_SMTP_PORT')   ? MAIL_SMTP_PORT   : 25);
    $cfg['secure']   = $cfg['secure']   ?? (defined('MAIL_SMTP_SECURE') ? MAIL_SMTP_SECURE : '');
    $cfg['username'] = $cfg['username'] ?? (defined('MAIL_SMTP_USER')   ? MAIL_SMTP_USER   : '');
    $cfg['password'] = $cfg['password'] ?? (defined('MAIL_SMTP_PASS')   ? MAIL_SMTP_PASS   : '');
    return $cfg;
}

function mailer_send(string $toEmail, string $toName, string $subject, string $html): bool {
    $cfg = mailer_cfg();
    $fromEmail = $cfg['from_email'];
    $fromName  = $cfg['from_name'];

    $sent = false;
    $used = 'none';

    // Short-circuit in dev mode (don't actually send)
    if ($cfg['dev_mode'] === true) {
        mailer_log('DEV MODE ON: not sending. TO:'.$toEmail.' SUBJ:'.$subject);
        return false; // callers may show dev link when false
    }

    // Mailjet transport via API
    if (($cfg['transport'] ?? '') === 'mailjet') {
        if (!function_exists('curl_init')) {
            mailer_log('Mailjet selected but PHP cURL extension is not enabled. Enable extension=curl in php.ini and restart Apache.');
        } else {
        $apiKey = $cfg['mj_api_key'] ?? '';
        $apiSec = $cfg['mj_api_secret'] ?? '';
        if ($apiKey && $apiSec) {
            $payload = [
                'Messages' => [[
                    'From' => ['Email' => $fromEmail, 'Name' => $fromName],
                    'To'   => [[ 'Email' => $toEmail, 'Name' => ($toName ?: $toEmail) ]],
                    'Subject' => $subject,
                    'HTMLPart' => $html,
                ]]
            ];
            // Add Reply-To if configured
            $rtEmail = $cfg['reply_to_email'] ?? '';
            if ($rtEmail !== '') {
                $payload['Messages'][0]['ReplyTo'] = [
                    'Email' => $rtEmail,
                    'Name'  => $cfg['reply_to_name'] ?? $fromName,
                ];
            }
            $ch = curl_init('https://api.mailjet.com/v3.1/send');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_USERPWD => $apiKey.':'.$apiSec,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_TIMEOUT => 20,
            ]);
            $resp = curl_exec($ch);
            $err  = curl_error($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($err) {
                mailer_log('Mailjet CURL error: '.$err);
            } else {
                mailer_log('Mailjet HTTP '.$code.' resp: '.substr((string)$resp,0,500));
            }
            if ($resp && $code >= 200 && $code < 300) {
                $sent = true;
                $used = 'MailjetAPI';
            }
        } else {
            mailer_log('Mailjet transport selected but API key/secret missing');
        }
        }
    }

    // SMTP via PHPMailer
    $attemptedPhpMailer = false;
    if (!$sent && (($cfg['transport'] ?? 'smtp') !== 'mailjet') && class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = (string)$cfg['host'];
            $mail->Port       = (int)$cfg['port'];
            $mail->SMTPAuth   = true;
            $mail->SMTPSecure = (string)$cfg['secure'];
            $mail->Username   = (string)$cfg['username'];
            $mail->Password   = (string)$cfg['password'];
            if (!empty($cfg['debug'])) {
                $mail->SMTPDebug   = 2; // verbose
                $mail->Debugoutput = function($str) { mailer_log('SMTP: '.trim((string)$str)); };
            }

            $mail->setFrom($fromEmail, $fromName);
            if (!empty($cfg['reply_to_email'])) {
                $mail->addReplyTo((string)$cfg['reply_to_email'], (string)($cfg['reply_to_name'] ?? $fromName));
            }
            $mail->addAddress($toEmail, $toName ?: $toEmail);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html;

            $attemptedPhpMailer = true;
            $sent = $mail->send();
            if (!$sent) {
                mailer_log('PHPMailer send() returned false. ErrorInfo: '.(string)$mail->ErrorInfo);
            }
            $used = 'PHPMailerSMTP';
        } catch (\Throwable $e) {
            mailer_log('PHPMailer error: '.$e->getMessage());
        }
    } elseif (!$sent && (($cfg['transport'] ?? 'smtp') !== 'mailjet')) {
        // Clear hint when PHPMailer isn't available
        mailer_log('PHPMailer not found. Install via Composer: composer require phpmailer/phpmailer');
    }

    if (!$sent && !$attemptedPhpMailer && (($cfg['transport'] ?? 'smtp') !== 'mailjet')) {
        // On Windows/XAMPP, mail() usually won't work unless configured. Still try:
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type:text/html; charset=UTF-8\r\n";
        $headers .= "From: $fromName <$fromEmail>\r\n";
        $sent = @mail($toEmail, $subject, $html, $headers);
        $used = $used==='none' ? 'mail()' : "$used->mail()";
        if (!$sent) {
            mailer_log('mail() failed. Configure SMTP (recommended) or local mail transport.');
        }
    }

    mailer_log(($sent ? 'SEND OK' : 'SEND FAIL')." via {$used} | TO:$toEmail SUBJ:$subject");
    return $sent;
}
