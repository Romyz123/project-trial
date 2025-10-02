<?php
// C:\xampp\htdocs\rico\public\auth\login.php
$page_title = 'Login';
require_once __DIR__ . '/../partials/header.php'; // includes config + guard

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $pw    = $_POST['password'] ?? '';

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Enter a valid email.';
  } elseif ($pw === '') {
    $error = 'Enter your password.';
  } else {
    $q = $pdo->prepare("SELECT id, full_name, role_id, password_hash, is_active FROM users WHERE email=? LIMIT 1");
    $q->execute([$email]);
    $u = $q->fetch();

    if ($u && (int)$u['is_active'] === 1 && password_verify($pw, $u['password_hash'])) {
      if (function_exists('on_successful_login')) on_successful_login($u);
      // Keep it simple: land on home (you can route by role later)
      go('index.php');
    } else {
      $error = 'Invalid email or password.';
    }
  }
}
?>

<?php
if (isset($_GET['reset'])) {
  echo '<div class="alert alert-success">Password updated. Please log in.</div>';
}
?>
<div class="row justify-content-center">
  <div class="col-12 col-sm-8 col-md-6 col-lg-4">
    <h1 class="h4 mb-3">Login</h1>

    <?php if (isset($_GET['registered'])): ?>
      <div class="alert alert-success">Registration successful. Please log in.</div>
    <?php endif; ?>
    <?php if (isset($_GET['reset'])): ?>
      <div class="alert alert-success">Password updated. Please log in.</div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <div class="mb-3">
        <label class="form-label">Email</label>
      <input type="email" name="email" required maxlength="254" class="form-control">
<input type="password" name="password" required minlength="8" maxlength="72" class="form-control">

      <button class="btn btn-primary w-100">Login</button>
    </form>
    <div class="mt-3 d-flex justify-content-between">
      <a href="<?= base_url('auth/forgot_password.php') ?>">Forgot password?</a>
      <a href="<?= base_url('auth/register.php') ?>">Create an account</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
