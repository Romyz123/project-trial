<?php
$page_title = 'My Profile';
require_once __DIR__ . '/../partials/header.php';
require_role(4, 'auth/login.php'); // customer only

$uid = (int)($_SESSION['uid'] ?? 0);
$ok = flash_get('ok'); $err = flash_get('err');

// Load current data
$u = $pdo->prepare("SELECT full_name, email, phone, default_address FROM users WHERE id=?");
$u->execute([$uid]);
$user = $u->fetch(PDO::FETCH_ASSOC);

// Handle updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_post_csrf();
  $act = $_POST['act'] ?? '';

  if ($act === 'profile') {
    $name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $addr = trim($_POST['default_address'] ?? '');

    if ($name === '' || strlen($name) < 2 || strlen($name) > 60) $err = 'Full name must be 2–60 characters.';
    if (!$err && $phone !== '' && !preg_match('/^\+?\d{10,15}$/', $phone)) $err = 'Invalid phone (10–15 digits, optional +).';
    if (!$err && strlen($addr) > 255) $err = 'Default address too long (max 255).';

    if ($err) flash_set('err', $err);
    else {
      $pdo->prepare("UPDATE users SET full_name=?, phone=?, default_address=? WHERE id=?")
          ->execute([$name, $phone, $addr ?: null, $uid]);
      flash_set('ok','Profile updated.');
    }
    go('account/profile.php');
  }

  if ($act === 'password') {
    $current = $_POST['current_password'] ?? '';
    $pw      = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($pw !== $confirm) $err = 'Passwords do not match.';
    if (!$err && !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,72}$/', $pw)) $err = 'Weak password (min 8 chars, upper/lower/number).';

    if (!$err) {
      $h = $pdo->prepare("SELECT password_hash FROM users WHERE id=?");
      $h->execute([$uid]);
      $row = $h->fetch(PDO::FETCH_ASSOC);
      if (!$row || !password_verify($current, $row['password_hash'])) $err = 'Current password is incorrect.';
    }

    if ($err) flash_set('err', $err);
    else {
      $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")
          ->execute([password_hash($pw, PASSWORD_DEFAULT), $uid]);
      flash_set('ok','Password changed.');
    }
    go('account/profile.php');
  }
}

// reload after potential update
$u->execute([$uid]); $user = $u->fetch(PDO::FETCH_ASSOC);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">My Profile</h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('orders.php') ?>">My Orders</a>
  </div>
</div>

<?php if ($ok): ?><div class="alert alert-success"><?= $ok ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= $err ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Account Info</div>
      <div class="card-body">
        <form method="post" class="row g-2" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="profile">
          <div class="col-12">
            <label class="form-label">Full name</label>
            <input class="form-control" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required minlength="2" maxlength="60">
          </div>
          <div class="col-12">
            <label class="form-label">Email</label>
            <input class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled>
            <div class="form-text">Email changes are disabled in this demo.</div>
          </div>
          <div class="col-12">
            <label class="form-label">Phone</label>
            <input class="form-control" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" maxlength="20" placeholder="+63...">
          </div>
          <div class="col-12">
            <label class="form-label">Default Shipping Address</label>
            <textarea class="form-control" name="default_address" rows="3" maxlength="255"><?= htmlspecialchars($user['default_address'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <button class="btn btn-primary">Save Profile</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Change Password</div>
      <div class="card-body">
        <form method="post" class="row g-2" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="password">
          <div class="col-12">
            <label class="form-label">Current password</label>
            <input class="form-control" type="password" name="current_password" required minlength="8" maxlength="72">
          </div>
          <div class="col-12">
            <label class="form-label">New password</label>
            <input class="form-control" type="password" name="new_password" required minlength="8" maxlength="72"
                   pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,72}" title="At least 1 uppercase, 1 lowercase, 1 number.">
          </div>
          <div class="col-12">
            <label class="form-label">Confirm new password</label>
            <input class="form-control" type="password" name="confirm_password" required minlength="8" maxlength="72">
          </div>
          <div class="col-12">
            <button class="btn btn-outline-primary">Change Password</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
