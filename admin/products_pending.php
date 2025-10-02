<?php
$page_title = 'Approvals';
require_once __DIR__ . '/../partials/header.php';
require_any_role([1,2], 'auth/login.php'); // Admin or Manager
require_once __DIR__ . '/../config/config.php';

$errors=[]; $ok='';

// Actions
if ($_SERVER['REQUEST_METHOD']==='POST') {
  require_post_csrf();
  $id = (int)($_POST['id'] ?? 0);
  $act= $_POST['action'] ?? '';
  if ($id>0 && in_array($act, ['approve','reject'], true)) {
    $status = $act==='approve' ? 'approved' : 'rejected';
    $pdo->prepare("UPDATE products SET status=? WHERE id=?")->execute([$status,$id]);
    $ok = "Product $status.";
  }
}

$rows = $pdo->query("
  SELECT p.id,p.sku,p.name,p.price,p.stock,p.created_at,u.full_name AS seller,
         c.name AS category,
         (SELECT url FROM product_images i WHERE i.product_id=p.id AND i.is_primary=1 LIMIT 1) AS img
  FROM products p
  LEFT JOIN users u ON u.id=p.seller_id
  LEFT JOIN categories c ON c.id=p.category_id
  WHERE p.status='pending'
  ORDER BY p.created_at ASC
  LIMIT 200
")->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Pending Products</h1>
  <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('admin/dashboard.php') ?>">← Dashboard</a>
</div>

<?php if ($ok): ?><div class="alert alert-success"><?= htmlspecialchars($ok) ?></div><?php endif; ?>
<?php foreach($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead><tr><th>ID</th><th>Image</th><th>SKU</th><th>Name</th><th>Seller</th><th>Category</th><th class="text-end">Price</th><th>Stock</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($rows as $r): ?>
        <tr>
          <td><?= (int)$r['id'] ?></td>
          <td style="width:80px"><?php if($r['img']): ?><img src="<?= htmlspecialchars($r['img']) ?>" style="width:64px;height:48px;object-fit:contain"><?php else: ?>—<?php endif; ?></td>
          <td><?= htmlspecialchars($r['sku']) ?></td>
          <td><?= htmlspecialchars($r['name']) ?></td>
          <td><?= htmlspecialchars($r['seller'] ?? '—') ?></td>
          <td><?= htmlspecialchars($r['category'] ?? '—') ?></td>
          <td class="text-end">₱<?= number_format((float)$r['price'],2) ?></td>
          <td><?= (int)$r['stock'] ?></td>
          <td class="d-flex gap-1">
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="approve"><button class="btn btn-sm btn-success">Approve</button></form>
            <form method="post" onsubmit="return confirm('Reject this product?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="reject"><button class="btn btn-sm btn-outline-secondary">Reject</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="9" class="text-muted">No pending products.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../partials/footer.php'; ?>
