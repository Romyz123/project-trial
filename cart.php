<?php
// public/cart.php
$page_title = 'Cart';
require_once __DIR__ . '/partials/header.php';

$flash = flash_get('ok');

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_post_csrf();

  // Remove a single line?
  if (isset($_POST['remove_id'])) {
    $pid = (int)$_POST['remove_id'];
    unset($_SESSION['cart']['items'][$pid]);
    flash_set('ok', 'Item removed.');
    go('cart.php');
  }

  // Clear all?
  if (isset($_POST['action']) && $_POST['action'] === 'clear') {
    unset($_SESSION['cart']);
    flash_set('ok', 'Cart cleared.');
    go('cart.php');
  }

  // Update quantities
  if (isset($_POST['action']) && $_POST['action'] === 'update') {
    foreach (($_POST['qty'] ?? []) as $pid => $q) {
      $pid = (int)$pid;
      $q   = max(0, (int)$q);
      if ($q <= 0) {
        unset($_SESSION['cart']['items'][$pid]);
      } else {
        if (isset($_SESSION['cart']['items'][$pid])) {
          $_SESSION['cart']['items'][$pid]['qty'] = $q;
        }
      }
    }
    flash_set('ok', 'Cart updated.');
    go('cart.php');
  }
}

// Build display rows from DB (cart only stores qty)
$cartItems = $_SESSION['cart']['items'] ?? [];           // [product_id => ['qty'=>N]]
$ids       = array_map('intval', array_keys($cartItems));

$rows = [];
if ($ids) {
  $ph = implode(',', array_fill(0, count($ids), '?'));
  $q  = $pdo->prepare("SELECT id, sku, name, price, stock FROM products WHERE id IN ($ph) AND is_active=1 AND status='approved'");
  $q->execute($ids);
  $prod = [];
  foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $p) $prod[(int)$p['id']] = $p;

  // Merge session qty with DB details
  foreach ($cartItems as $pid => $it) {
    $pid = (int)$pid;
    if (!isset($prod[$pid])) {
      // Product was removed or disabled — skip it
      continue;
    }
    $p   = $prod[$pid];
    $qty = max(1, min((int)$it['qty'], (int)$p['stock']));   // cap by stock
    $rows[] = [
      'id'    => $pid,
      'sku'   => $p['sku'],
      'name'  => $p['name'],
      'price' => (float)$p['price'],
      'stock' => (int)$p['stock'],
      'qty'   => $qty,
      'line'  => (float)$p['price'] * $qty,
    ];
  }
}

$subtotal = 0.0; foreach ($rows as $r) $subtotal += $r['line'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Your Cart</h1>
  <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('index.php') ?>">← Continue shopping</a>
</div>

<?php if ($flash): ?><div class="alert alert-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

<?php if (!$rows): ?>
  <div class="alert alert-info">Your cart is empty.</div>
<?php else: ?>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update">

    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead>
          <tr>
            <th>SKU</th>
            <th>Name</th>
            <th class="text-end">Price</th>
            <th style="width:120px">Qty</th>
            <th class="text-end">Line</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['sku']) ?></td>
              <td><?= htmlspecialchars($r['name']) ?></td>
              <td class="text-end">₱<?= number_format($r['price'], 2) ?></td>
              <td>
                <input
                  class="form-control"
                  type="number"
                  name="qty[<?= (int)$r['id'] ?>]"
                  min="0"
                  max="<?= (int)$r['stock'] ?>"
                  value="<?= (int)$r['qty'] ?>">
              </td>
              <td class="text-end">₱<?= number_format($r['line'], 2) ?></td>
              <td>
                <!-- Use the SAME form; this button submits with remove_id -->
                <button
                  class="btn btn-sm btn-outline-danger"
                  name="remove_id"
                  value="<?= (int)$r['id'] ?>"
                  onclick="return confirm('Remove this item?')">
                  Remove
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
          <tr>
            <td colspan="4" class="text-end fw-semibold">Subtotal</td>
            <td class="text-end fw-semibold">₱<?= number_format($subtotal, 2) ?></td>
            <td></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="d-flex gap-2">
      <button class="btn btn-outline-primary">Update Cart</button>
      <a class="btn btn-primary" href="<?= base_url('checkout.php') ?>">Checkout</a>

      <!-- Clear uses the same form but different action -->
      <button
        class="btn btn-outline-secondary"
        name="action"
        value="clear"
        onclick="return confirm('Clear cart?')">
        Clear
      </button>
    </div>
  </form>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
