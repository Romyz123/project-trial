<?php
$page_title = 'My Dashboard';
require_once __DIR__ . '/../partials/header.php';
require_role(4, 'auth/login.php'); // customer only

$uid = (int)($_SESSION['uid'] ?? 0);
$ok = flash_get('ok'); $err = flash_get('err');

// KPIs (counts by status, last 30 days optional – showing all-time is fine)
$stats = $pdo->prepare("
  SELECT
    SUM(CASE WHEN status='pending'   THEN 1 ELSE 0 END) AS s_pending,
    SUM(CASE WHEN status='confirmed' THEN 1 ELSE 0 END) AS s_confirmed,
    SUM(CASE WHEN status='packed'    THEN 1 ELSE 0 END) AS s_packed,
    SUM(CASE WHEN status='shipped'   THEN 1 ELSE 0 END) AS s_shipped,
    SUM(CASE WHEN status='delivered' THEN 1 ELSE 0 END) AS s_delivered,
    SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) AS s_cancelled,
    COUNT(*) AS s_total
  FROM orders
  WHERE buyer_id = ?
");
$stats->execute([$uid]);
$S = $stats->fetch(PDO::FETCH_ASSOC) ?: [];

// Default address + phone
$u = $pdo->prepare("SELECT full_name, email, phone, default_address FROM users WHERE id=?");
$u->execute([$uid]);
$user = $u->fetch(PDO::FETCH_ASSOC);

// Recent orders
$recent = $pdo->prepare("
  SELECT o.id, o.status, o.total, o.shipping_method, o.created_at, u.full_name AS seller
  FROM orders o
  LEFT JOIN users u ON u.id = o.seller_id
  WHERE o.buyer_id = ?
  ORDER BY o.created_at DESC
  LIMIT 8
");
$recent->execute([$uid]);
$rows = $recent->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">My Dashboard</h1>
  <div class="d-flex gap-2">
    <a class="btn btn-sm btn-outline-primary" href="<?= base_url('orders.php') ?>">My Orders</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('account/profile.php') ?>">Edit Profile</a>
  </div>
</div>

<?php if ($ok): ?><div class="alert alert-success"><?= $ok ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= $err ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-md-8">
    <div class="card h-100">
      <div class="card-header">Recent Orders</div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-sm mb-0 align-middle">
            <thead><tr><th>#</th><th>Seller</th><th>Status</th><th>Shipping</th><th class="text-end">Total</th><th>When</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($rows as $o): ?>
                <tr>
                  <td><?= (int)$o['id'] ?></td>
                  <td><?= htmlspecialchars($o['seller'] ?? '—') ?></td>
                  <td><span class="badge bg-secondary"><?= htmlspecialchars($o['status']) ?></span></td>
                  <td><?= htmlspecialchars($o['shipping_method'] ?? '—') ?></td>
                  <td class="text-end">₱<?= number_format((float)$o['total'],2) ?></td>
                  <td><?= htmlspecialchars($o['created_at']) ?></td>
                  <td>
                    <a class="btn btn-sm btn-outline-primary" href="<?= base_url('order.php') . '?id=' . (int)$o['id'] ?>">View</a>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$rows): ?><tr><td colspan="7" class="text-muted">You have no orders yet.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card mb-3">
      <div class="card-header">Orders Summary</div>
      <div class="card-body">
        <div class="row text-center">
          <?php foreach (['pending','confirmed','packed','shipped','delivered','cancelled'] as $k):
            $key='s_'.$k; $v=(int)($S[$key] ?? 0); ?>
            <div class="col-4 mb-2">
              <div class="small text-muted"><?= ucfirst($k) ?></div>
              <div class="h5 mb-0"><?= $v ?></div>
            </div>
          <?php endforeach; ?>
          <div class="col-12 mt-2">
            <div class="small text-muted">Total</div>
            <div class="h5 mb-0"><?= (int)($S['s_total'] ?? 0) ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Default Shipping</div>
      <div class="card-body">
        <div class="mb-1"><strong><?= htmlspecialchars($user['full_name'] ?? '') ?></strong></div>
        <div class="text-muted small mb-2"><?= htmlspecialchars($user['phone'] ?? '') ?></div>
        <div><?= nl2br(htmlspecialchars($user['default_address'] ?? '—')) ?></div>
        <a class="btn btn-sm btn-outline-secondary mt-2" href="<?= base_url('account/profile.php') ?>">Edit</a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
