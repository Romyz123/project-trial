<?php
// --- keep your constants as you have them, but make sure these are set: ---
define('APP_NAME', 'Auto Spare Parts');
define('BASE_URL', '/rico/public');

// DB (XAMPP defaults)
define('DB_HOST', 'localhost');
define('DB_NAME', 'auto_parts_shop');
define('DB_USER', 'root');
define('DB_PASS', '');

// --- MAIL: switch this to false to actually send emails ---
define('MAIL_DEV_MODE', false); // <= true = show DEV link; false = send SMTP

// SMTP (Gmail or Mailtrap). Fill these when MAIL_DEV_MODE=false.
define('MAIL_FROM_EMAIL', 'chrisvaleza33@gmail.com');
define('MAIL_FROM_NAME',  'Auto Spare Parts');
define('MAIL_SMTP_HOST',  'smtp.gmail.com');
define('MAIL_SMTP_PORT',  587);
define('MAIL_SMTP_SECURE','tls');
define('MAIL_SMTP_USER',  'chrisvaleza33@gmail.com');
define('MAIL_SMTP_PASS',  'YOUR16CHARAPPPASSWORD'); // Gmail App Password (do NOT use normal password)

// ---------- Helpers ----------
function db(): mysqli {
    static $conn;
    if (!$conn) {
        // NOTE: arg order: host, username, password, database
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('DB connection failed: '.$conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

function base_url(string $path=''): string {
    return rtrim(BASE_URL, '/').'/'.ltrim($path, '/');
}

// Make absolute URLs (good for emails)
function abs_url(string $path=''): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme.'://'.$host.'/'.trim(base_url($path), '/');
}

function pdo(): PDO {
    static $pdo;
    if (!$pdo) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

// Provide a global PDO instance for files that expect $pdo after including config
if (!isset($pdo) || !($pdo instanceof PDO)) {
    $pdo = pdo();
}

// Optional: Flexible mailer configuration (supports 'mailjet' or 'smtp')
if (!isset($GLOBALS['MAILER_CFG'])) {
    $GLOBALS['MAILER_CFG'] = [
        'transport'  => 'mailjet',                   // 'mailjet' | 'smtp'
        // MAILJET (if you prefer Mailjet later):
        'mj_api_key'    => 'YOUR_MAILJET_API_KEY',   // put your Mailjet API key
        'mj_api_secret' => 'YOUR_MAILJET_SECRET',    // put your Mailjet secret
        // SENDER:
        'from_email' => 'chrisvaleza33@gmail.com',   // must be verified in Mailjet when using mailjet
        'from_name'  => 'Auto Spare Parts',
        // Optional Reply-To (where recipients reply). Keep as your Gmail for now
        'reply_to_email' => 'chrisvaleza33@gmail.com',
        'reply_to_name'  => 'Auto Spare Parts Support',
        // SMTP fallback (used when transport='smtp')
        'host'     => 'smtp.gmail.com',
        'port'     => 587,
        'secure'   => 'tls',                         // 'tls' or 'ssl'
        'username' => 'chrisvaleza33@gmail.com',
        'password' => 'YOUR16CHARAPPPASSWORD',       // use a Gmail App Password, not your normal password
        // Dev flag (false on production to actually send email)
        'dev_mode' => false,
        'debug' => true
    ];
}

// Optional: load secrets (do not commit real keys)
// Create config/secrets.php that returns an array like:
//   return [
//     'MAILJET_API_KEY' => 'xxxxxxxxxxxxxxxxxxxxxxxx',
//     'MAILJET_API_SECRET' => 'yyyyyyyyyyyyyyyyyyyy',
//   ];
$__secretsFile = __DIR__ . '/secrets.php';
if (is_file($__secretsFile)) {
    $___secrets = include $__secretsFile;
    if (is_array($___secrets)) {
        if (!empty($___secrets['MAILJET_API_KEY'])) {
            $GLOBALS['MAILER_CFG']['mj_api_key'] = $___secrets['MAILJET_API_KEY'];
        }
        if (!empty($___secrets['MAILJET_API_SECRET'])) {
            $GLOBALS['MAILER_CFG']['mj_api_secret'] = $___secrets['MAILJET_API_SECRET'];
        }
    }
}
