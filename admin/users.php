<?php
$page_title = 'Admin • Users';
require_once __DIR__ . '/../partials/header.php';
require_role(1, 'auth/login.php'); // Admin only

$me = (int)($_SESSION['uid'] ?? 0);
$ok = flash_get('ok'); $err = flash_get('err');

function rand_pw($len=10){
  $a='ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
  $s=''; for($i=0;$i<$len;$i++) $s.=$a[random_int(0,strlen($a)-1)];
  return $s;
}

// ── Actions ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST') {
  require_post_csrf();
  $act = $_POST['act'] ?? '';

  if ($act === 'create') {
    $name  = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role  = (int)($_POST['role_id'] ?? 4);
    $tempPw= trim($_POST['temp_password'] ?? '');

    if ($name==='' || strlen($name)<2 || strlen($name)>60) $err='Name must be 2–60 chars.';
    if (!$err && (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254)) $err='Invalid email.';
    if (!$err && $phone!=='' && !preg_match('/^\+?\d{10,15}$/',$phone)) $err='Invalid phone.';
    if (!$err && !in_array($role,[1,2,3,4],true)) $err='Invalid role.';
    if (!$err && $tempPw==='' ) { $tempPw = rand_pw(12); } // auto if blank

    if (!$err) {
      $q=$pdo->prepare("SELECT id FROM users WHERE email=?"); $q->execute([$email]);
      if ($q->fetch()) $err='Email already registered.';
    }
    if ($err) { flash_set('err',$err); go('admin/users.php'); }

    $hash = password_hash($tempPw, PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO users (full_name,email,phone,password_hash,role_id,is_active,created_at)
                   VALUES (?,?,?,?,?,1,NOW())")
        ->execute([$name,$email,$phone,$hash,$role]);
    flash_set('ok',"User created. Temp password: <strong>".htmlspecialchars($tempPw)."</strong>");
    go('admin/users.php');
  }

  if ($act === 'toggle_active') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id === $me) { flash_set('err','You cannot deactivate yourself.'); go('admin/users.php'); }

    // Prevent removing last active admin
    $isAdmin = (int)$pdo->query("SELECT role_id FROM users WHERE id={$id}")->fetchColumn() === 1;
    if ($isAdmin) {
      $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id=1 AND is_active=1")->fetchColumn();
      if ($adminCount<=1) { flash_set('err','Cannot deactivate the last active admin.'); go('admin/users.php'); }
    }

    $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id=?")->execute([$id]);
    flash_set('ok','User status updated.'); go('admin/users.php');
  }

  if ($act === 'reset_pw') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id === 0) { flash_set('err','Invalid user.'); go('admin/users.php'); }

    $temp = rand_pw(12);
    $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")
        ->execute([password_hash($temp,PASSWORD_DEFAULT), $id]);
    flash_set('ok',"Temp password: <strong>".htmlspecialchars($temp)."</strong>");
    go('admin/users.php');
  }

  if ($act === 'change_role') {
    $id   = (int)($_POST['id'] ?? 0);
    $role = (int)($_POST['role_id'] ?? 4);
    if (!in_array($role,[1,2,3,4],true)) { flash_set('err','Invalid role.'); go('admin/users.php'); }
    if ($id === $me) { flash_set('err','You cannot change your own role here.'); go('admin/users.php'); }

    // Prevent leaving system with no admin
    $oldRole = (int)$pdo->query("SELECT role_id FROM users WHERE id={$id}")->fetchColumn();
    if ($oldRole===1 && $role!==1) {
      $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id=1 AND is_active=1")->fetchColumn();
      if ($adminCount<=1) { flash_set('err','Cannot remove the last active admin.'); go('admin/users.php'); }
    }

    $pdo->prepare("UPDATE users SET role_id=? WHERE id=?")->execute([$role,$id]);
    flash_set('ok','Role updated.'); go('admin/users.php');
  }
}

// ── Filters ─────────────────────────────────────────────────────────────
$roleF = $_GET['role'] ?? '';
$qStr  = trim($_GET['q'] ?? '');
$where = []; $args=[];
if (in_array($roleF,['1','2','3','4'],true)) { $where[]='u.role_id=?'; $args[]=(int)$roleF; }
if ($qStr!=='') { $where[]='(u.full_name LIKE ? OR u.email LIKE ?)'; $args[]="%$qStr%"; $args[]="%$qStr%"; }
$wsql = $where ? ('WHERE '.implode(' AND ',$where)) : '';

$rows = $pdo->prepare("
  SELECT u.id,u.full_name,u.email,u.phone,u.role_id,u.is_active,u.created_at
  FROM users u
  $wsql
  ORDER BY u.created_at DESC
  LIMIT 300
");
$rows->execute($args); $rows=$rows->fetchAll(PDO::FETCH_ASSOC);

function rname($r){ return [1=>'Admin',2=>'Manager',3=>'Seller',4=>'Customer'][$r] ?? '?'; }
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Users</h1>
  <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('admin/dashboard.php') ?>">← Dashboard</a>
</div>

<?php if ($ok): ?><div class="alert alert-success"><?= $ok ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= $err ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-header">Create User</div>
  <div class="card-body">
    <form method="post" class="row g-2" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="act" value="create">
      <div class="col-md-4">
        <label class="form-label">Full name</label>
        <input class="form-control" name="full_name" required minlength="2" maxlength="60">
      </div>
      <div class="col-md-4">
        <label class="form-label">Email</label>
        <input class="form-control" name="email" type="email" required maxlength="254">
      </div>
      <div class="col-md-2">
        <label class="form-label">Phone</label>
        <input class="form-control" name="phone" maxlength="20" placeholder="+63...">
      </div>
      <div class="col-md-2">
        <label class="form-label">Role</label>
        <select class="form-select" name="role_id">
          <option value="4">Customer</option>
          <option value="3">Seller</option>
          <option value="2">Manager</option>
          <option value="1">Admin</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Temp password (optional)</label>
        <input class="form-control" name="temp_password" maxlength="72" placeholder="Leave blank to auto-generate">
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <button class="btn btn-primary w-100">Create</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <form class="row g-2 align-items-center" method="get">
      <div class="col-md-2">
        <select class="form-select" name="role">
          <option value="">All roles</option>
          <option value="1" <?= $roleF==='1'?'selected':'' ?>>Admin</option>
          <option value="2" <?= $roleF==='2'?'selected':'' ?>>Manager</option>
          <option value="3" <?= $roleF==='3'?'selected':'' ?>>Seller</option>
          <option value="4" <?= $roleF==='4'?'selected':'' ?>>Customer</option>
        </select>
      </div>
      <div class="col-md-4">
        <input class="form-control" name="q" placeholder="Search name/email" value="<?= htmlspecialchars($qStr) ?>">
      </div>
      <div class="col-md-2">
        <button class="btn btn-outline-primary w-100">Filter</button>
      </div>
      <div class="col-md-2">
        <a class="btn btn-outline-secondary w-100" href="<?= base_url('admin/users.php') ?>">Clear</a>
      </div>
    </form>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-sm mb-0 align-middle">
        <thead><tr>
          <th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Joined</th><th class="text-end">Actions</th>
        </tr></thead>
        <tbody>
          <?php foreach ($rows as $u): ?>
            <tr>
              <td><?= (int)$u['id'] ?></td>
              <td><?= htmlspecialchars($u['full_name']) ?></td>
              <td><?= htmlspecialchars($u['email']) ?></td>
              <td><?= htmlspecialchars($u['phone'] ?? '') ?></td>
              <td><?= rname((int)$u['role_id']) ?></td>
              <td>
                <span class="badge <?= $u['is_active']?'bg-success':'bg-secondary' ?>">
                  <?= $u['is_active']?'Active':'Inactive' ?>
                </span>
              </td>
              <td><?= htmlspecialchars($u['created_at']) ?></td>
              <td class="text-end">
                <!-- Change role -->
                <?php if ((int)$u['id'] !== $me): ?>
                <form method="post" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="act" value="change_role">
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <select class="form-select form-select-sm d-inline w-auto" name="role_id">
                    <?php foreach ([1=>'Admin',2=>'Manager',3=>'Seller',4=>'Customer'] as $rid=>$rn): ?>
                      <option value="<?= $rid ?>" <?= ((int)$u['role_id']===$rid)?'selected':'' ?>><?= $rn ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-sm btn-outline-primary">Save</button>
                </form>
                <?php endif; ?>

                <!-- Toggle active -->
                <?php if ((int)$u['id'] !== $me): ?>
                <form method="post" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="act" value="toggle_active">
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <button class="btn btn-sm btn-outline-secondary">
                    <?= $u['is_active']?'Deactivate':'Activate' ?>
                  </button>
                </form>
                <?php endif; ?>

                <!-- Reset password -->
                <form method="post" class="d-inline" onsubmit="return confirm('Reset password for this user?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="act" value="reset_pw">
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger">Reset PW</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="8" class="text-muted">No users.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
