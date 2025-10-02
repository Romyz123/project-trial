<?php
// public/auth/reset_password.php
require_once __DIR__.'/../config/config.php';

$email = trim($_GET['email'] ?? $_POST['email'] ?? '');
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

$stage = 'verify'; // or 'form' or 'done'
$error = $info = '';

if ($email && $token) {
    // Verify token
    $tokenHash = hash('sha256', $token);
    $stmt = db()->prepare("
        SELECT id, email, token_hash, expires_at, used_at
        FROM password_resets
        WHERE email = ? AND token_hash = ?
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->bind_param('ss', $email, $tokenHash);
    $stmt->execute();
    $pr = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$pr) {
        $error = 'Invalid or already used link.';
    } elseif ($pr['used_at'] !== null) {
        $error = 'This reset link was already used.';
    } elseif (strtotime($pr['expires_at']) < time()) {
        $error = 'This reset link has expired.';
    } else {
        $stage = 'form';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle password reset POST
    $email = trim($_POST['email'] ?? '');
    $token = trim($_POST['token'] ?? '');
    $pass1 = $_POST['password'] ?? '';
    $pass2 = $_POST['password_confirm'] ?? '';

    if ($pass1 === '' || $pass2 === '') {
        $error = 'Please enter and confirm your new password.';
        $stage = 'form';
    } elseif ($pass1 !== $pass2) {
        $error = 'Passwords do not match.';
        $stage = 'form';
    } else {
        $tokenHash = hash('sha256', $token);
        // Re-verify
        $stmt = db()->prepare("
            SELECT id, expires_at, used_at FROM password_resets
            WHERE email = ? AND token_hash = ?
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmt->bind_param('ss', $email, $tokenHash);
        $stmt->execute();
        $pr = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$pr || $pr['used_at'] !== null || strtotime($pr['expires_at']) < time()) {
            $error = 'Invalid or expired reset link.';
            $stage = 'verify';
        } else {
            // Update user password
            $hash = password_hash($pass1, PASSWORD_DEFAULT);
            $stmt = db()->prepare("UPDATE users SET password_hash = ? WHERE email = ? LIMIT 1");
            $stmt->bind_param('ss', $hash, $email);
            $stmt->execute();
            $stmt->close();

            // Mark reset used
            $stmt = db()->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?");
            $stmt->bind_param('i', $pr['id']);
            $stmt->execute();
            $stmt->close();

            $stage = 'done';
            $info = 'Your password has been reset. You can now log in.';
        }
    }
} else {
    $error = 'Invalid reset request.';
}

// Render
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Reset Password - <?= htmlspecialchars(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/css/bootstrap.min.css')) ?>">
</head>
<body class="p-4">
<div class="container" style="max-width:480px;">
  <h3 class="mb-3">Reset your password</h3>

  <?php if ($info): ?>
    <div class="alert alert-success"><?= $info ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
  <?php endif; ?>

  <?php if ($stage === 'form'): ?>
    <form method="post">
      <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

      <div class="mb-3">
        <label class="form-label">New password</label>
        <input type="password" name="password" class="form-control" required minlength="6">
      </div>
      <div class="mb-3">
        <label class="form-label">Confirm new password</label>
        <input type="password" name="password_confirm" class="form-control" required minlength="6">
      </div>
      <button class="btn btn-primary w-100">Update Password</button>
    </form>
  <?php elseif ($stage === 'done'): ?>
    <a class="btn btn-success w-100" href="<?= htmlspecialchars(base_url('auth/login.php')) ?>">Go to Login</a>
  <?php else: ?>
    <a href="<?= htmlspecialchars(base_url('auth/forgot_password.php')) ?>">Request a new reset link</a>
  <?php endif; ?>

</div>
</body>
</html>
