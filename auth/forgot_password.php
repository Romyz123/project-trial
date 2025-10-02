<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../lib/mailer.php';

$info = $error = $devLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if ($email === '') {
        $error = 'Please enter your email address.';
    } else {
        // Fetch user (ignore if not found to avoid enumeration)
        $stmt = db()->prepare("SELECT id, email, full_name FROM users WHERE email = ? LIMIT 1");
        if (!$stmt) die("Prepare failed: ".db()->error);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $fullName = $user['full_name'] ?? $email;

        $token     = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + 3600);

        $stmt = db()->prepare("INSERT INTO password_resets (email, token_hash, expires_at, used_at, created_at) VALUES (?, ?, ?, NULL, NOW())");
        if (!$stmt) die("Prepare failed: ".db()->error);
        $stmt->bind_param('sss', $email, $tokenHash, $expiresAt);
        $stmt->execute();
        $stmt->close();

        $link = abs_url('auth/reset_password.php').'?email='.urlencode($email).'&token='.$token;

        $html = '<p>Hello '.htmlspecialchars($fullName).',</p>'
              . '<p>Click the link below to reset your password (valid for 60 minutes):</p>'
              . '<p><a href="'.htmlspecialchars($link).'">'.htmlspecialchars($link).'</a></p>';

        $cfg = $GLOBALS['MAILER_CFG'] ?? [];
        $devMode = array_key_exists('dev_mode', $cfg) ? (bool)$cfg['dev_mode'] : (defined('MAIL_DEV_MODE') ? MAIL_DEV_MODE : true);
        $sent = false;
        if (!$devMode) {
            $sent = mailer_send($email, $fullName, 'Password Reset', $html);
        }

        if ($devMode || !$sent) $devLink = $link;

        $info = 'If that email exists in our system, we&rsquo;ve sent a reset link.'
              . ($devMode ? ' (DEV mode: link shown below.)' : (!$sent ? ' (Email sending failed, link shown below for testing.)' : ''));
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Forgot Password - <?= htmlspecialchars(APP_NAME) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="mx-auto card shadow-sm p-4" style="max-width:480px;">
    <h3 class="mb-3">Forgot your password?</h3>

    <?php if ($info): ?><div class="alert alert-info"><?= $info ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <?php if ($devLink): ?>
      <div class="alert alert-secondary">
        <div class="fw-bold mb-1"><?= $devMode ? 'DEV Reset Link' : 'Fallback Reset Link' ?>:</div>
        <a href="<?= htmlspecialchars($devLink) ?>"><?= htmlspecialchars($devLink) ?></a>
      </div>
    <?php endif; ?>

    <form method="post" novalidate>
      <div class="mb-3">
        <label class="form-label">Email address</label>
        <input type="email" name="email" required class="form-control" placeholder="you@example.com">
      </div>
      <button class="btn btn-primary w-100">Send Reset Link</button>
    </form>

    <div class="mt-3">
      <a href="<?= htmlspecialchars(base_url('auth/login.php')) ?>">Back to login</a>
    </div>
  </div>
</div>
</body>
</html>
