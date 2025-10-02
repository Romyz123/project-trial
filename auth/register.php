<?php
// C:\xampp\htdocs\rico\public\auth\register.php
$page_title = 'Register';
require_once __DIR__ . '/../partials/header.php';

$errors = [];
$name = $email = $phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['full_name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $password = $_POST['password'] ?? '';
  $confirm  = $_POST['confirm_password'] ?? '';

  if (strlen($name) < 2 || strlen($name) > 60) $errors[] = 'Name must be 2–60 characters.';
  if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) $errors[] = 'Invalid email.';
  if ($phone !== '' && !preg_match('/^\+?\d{10,15}$/', $phone)) $errors[] = 'Invalid phone.';
  if ($password !== $confirm) $errors[] = 'Passwords do not match.';
  if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,72}$/', $password)) $errors[] = 'Password must have upper, lower and a number (min 8).';

  if (!$errors) {
    $q = $pdo->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
    $q->execute([$email]);
    if ($q->fetch()) $errors[] = 'Email already registered.';
  }

  if (!$errors) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    // customers are role_id = 4
    $ins = $pdo->prepare("INSERT INTO users (full_name,email,phone,password_hash,role_id,is_active) VALUES (?,?,?,?,4,1)");
    $ins->execute([$name,$email,$phone,$hash]);
    go('auth/login.php?registered=1');
  }
}
?>
<div class="row justify-content-center">
  <div class="col-12 col-sm-10 col-md-8 col-lg-6">
    <h1 class="h4 mb-3">Create Account</h1>

    <?php foreach ($errors as $e): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <form method="post" novalidate>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Full Name</label>
          <input class="form-control" name="full_name" required minlength="2" maxlength="60" value="<?= htmlspecialchars($name) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Phone (optional)</label>
          <input class="form-control" name="phone" maxlength="20" pattern="\+?\d{10,15}" title="10–15 digits, optional +"
                 value="<?= htmlspecialchars($phone) ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Email</label>
          <input class="form-control" type="email" name="email" required maxlength="254" value="<?= htmlspecialchars($email) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Password</label>
          <input class="form-control" type="password" name="password" required minlength="8" maxlength="72"
                 pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,72}">
        </div>
        <div class="col-md-6">
          <label class="form-label">Confirm Password</label>
          <input class="form-control" type="password" name="confirm_password" required minlength="8" maxlength="72">
        </div>
      </div>
      <button class="btn btn-primary mt-3 w-100">Register</button>
    </form>
    <div class="mt-3">
      Already have an account? <a href="<?= base_url('auth/login.php') ?>">Login</a>.
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
