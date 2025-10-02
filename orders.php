<?php
$page_title = 'My Orders';
require_once __DIR__ . '/partials/header.php';   // loads config + guard

// Role-aware gate (customer only)
if (empty($_SESSION['uid'])) { go('auth/login.php'); }
$role = (int)($_SESSION['role_id'] ?? 0);
if ($role !== 4) {
  $dest = match ($role) {
    1 => 'admin/dashboard.php',
    2 => 'manager/dashboard.php',
    3 => 'seller/orders.php',
    default => 'index.php',
  };
  go($dest);
}

$flash = flash_get('ok');

$rows = $pdo->prepare("
  SELECT o.*, u.full_name AS seller
  FROM orders o
  LEFT JOIN users u ON u.id = o.seller_id
  WHERE o.buyer_id = ?
  ORDER BY o.created_at DESC
  LIMIT 200
");
$rows->execute([(int)($_SESSION['uid'] ?? 0)]);
$rows = $rows->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">My Orders</h1>
  <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('index.php') ?>">← Shop</a>
</div>

<?php if ($flash): ?><div class="alert alert-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead>
      <tr>
        <th>#</th><th>Seller</th><th>Status</th>
        <th>Shipping</th><th>Tracking</th>
        <th class="text-end">Total</th><th>When</th><th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $o): ?>
        <tr>
          <td><?= (int)$o['id'] ?></td>
          <td><?= htmlspecialchars($o['seller'] ?? '—') ?></td>
          <td><span class="badge bg-secondary"><?= htmlspecialchars($o['status']) ?></span></td>
          <td><?= htmlspecialchars($o['shipping_method'] ?? '—') ?></td>
          <td><?= htmlspecialchars($o['shipping_tracking'] ?? '—') ?></td>
          <td class="text-end">₱<?= number_format((float)$o['total'], 2) ?></td>
          <td><?= htmlspecialchars($o['created_at']) ?></td>
          <td>
          
            <td>
  <a class="btn btn-sm btn-outline-primary"
     href="<?= base_url('order.php') . '?id=' . (int)$o['id'] ?>">
    View
  </a>

  <?php if ($o['status']==='pending'): ?>
    <form method="post"
          action="<?= base_url('order.php') . '?id=' . (int)$o['id'] ?>"
          class="d-inline"
          onsubmit="return confirm('Cancel this order?')">
      <?= csrf_field() ?>
      <input type="hidden" name="act" value="cancel">
      <button class="btn btn-sm btn-outline-danger">Cancel</button>
    </form>
  <?php endif; ?>
</td>

          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="8" class="text-muted">No orders yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
