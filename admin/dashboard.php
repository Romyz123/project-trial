<?php
$page_title = 'Admin Dashboard';
require_once __DIR__ . '/../partials/header.php';
require_role(1, 'auth/login.php'); // Admin only
require_once __DIR__ . '/../config/config.php';

// Metrics
$totalSellers     = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id=3")->fetchColumn();
$totalCustomers   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id=4")->fetchColumn();
$totalOrders      = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalIncome      = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status IN ('paid','shipped','delivered')")->fetchColumn();
$totalUniqueBuyer = (int)$pdo->query("SELECT COUNT(DISTINCT buyer_id) FROM orders")->fetchColumn();

$latest = $pdo->query("
  SELECT o.id, o.total, o.status, o.created_at,
         b.full_name AS buyer, s.full_name AS seller
  FROM orders o
  JOIN users b ON b.id=o.buyer_id
  JOIN users s ON s.id=o.seller_id
  ORDER BY o.created_at DESC
  LIMIT 5
")->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Admin Dashboard</h1>
  <div class="btn-group">
    <a class="btn btn-sm btn-outline-primary" href="<?= base_url('admin/users.php') ?>">Manage Users</a>
    <a class="btn btn-sm btn-outline-primary" href="<?= base_url('admin/products_pending.php') ?>">Product Approvals</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-muted">Sellers</div><div class="h4 mb-0"><?= $totalSellers ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-muted">Customers</div><div class="h4 mb-0"><?= $totalCustomers ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-muted">Orders</div><div class="h4 mb-0"><?= $totalOrders ?></div></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-muted">Income</div><div class="h4 mb-0">₱<?= number_format($totalIncome,2) ?></div></div></div></div>
</div>
<div class="card">
  <div class="card-header d-flex justify-content-between">
    <div>Latest Orders</div>
    <div class="text-muted small">Unique buyers: <?= $totalUniqueBuyer ?></div>
  </div>
  <div class="table-responsive">
    <table class="table table-sm mb-0">
      <thead><tr><th>#</th><th>Buyer</th><th>Seller</th><th>Status</th><th class="text-end">Total</th><th>Created</th></tr></thead>
      <tbody>
        <?php foreach ($latest as $o): ?>
          <tr>
            <td><?= (int)$o['id'] ?></td>
            <td><?= htmlspecialchars($o['buyer']) ?></td>
            <td><?= htmlspecialchars($o['seller']) ?></td>
            <td><span class="badge bg-secondary"><?= htmlspecialchars($o['status']) ?></span></td>
            <td class="text-end">₱<?= number_format((float)$o['total'],2) ?></td>
            <td><?= htmlspecialchars($o['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$latest): ?>
          <tr><td colspan="6" class="text-muted">No orders yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
