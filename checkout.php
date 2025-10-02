<?php
$page_title = 'Checkout';
require_once __DIR__ . '/partials/header.php';
require_role(4, 'auth/login.php'); // customer only

// ---- Cart ----
$cart  = $_SESSION['cart'] ?? null;
$items = $cart['items'] ?? [];
if (!$cart || !$items) { flash_set('ok','Your cart is empty.'); go('cart.php'); }

$sellerId = (int)($cart['seller_id'] ?? 0);

// If cart didn't capture seller_id, derive it from the first product id
if ($sellerId <= 0) {
  $firstPid = (int)array_key_first($items);
  if ($firstPid > 0) {
    try {
      $r = $pdo->prepare("SELECT seller_id FROM products WHERE id=?");
      $r->execute([$firstPid]);
      $sellerId = (int)($r->fetchColumn() ?: 0);
    } catch (Throwable $e) {
      $sellerId = 0;
    }
  }
}

// ---- Seller shipping methods (fallback to Standard if none) ----
$methods = [];
try {
  $sm = $pdo->prepare("SELECT id, name, fee FROM seller_shipping_methods WHERE seller_id=? AND is_active=1 ORDER BY name");
  $sm->execute([$sellerId]);
  $methods = $sm->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
  $methods = [];
}
if (!$methods) { $methods = [['id'=>0,'name'=>'Standard','fee'=>0]]; }

// ---- Seller QR payment (if active) ----
$qr = null;
try {
  $q = $pdo->prepare("
    SELECT label, qr_url, instructions
    FROM seller_payment_qr
    WHERE seller_id=? AND is_active=1
    LIMIT 1
  ");
  $q->execute([$sellerId]);
  $qr = $q->fetch(PDO::FETCH_ASSOC) ?: null;
  // Basic sanity: need a non-empty, loadable URL string
  if (!$qr || trim((string)$qr['qr_url']) === '') $qr = null;
} catch (Throwable $e) {
  $qr = null;
}

// ---- Form defaults ----
$errors = [];
$ship_id    = (string)$methods[0]['id'];
$address    = '';
$pay_method = 'COD';  // COD | BANK | QR
$pay_ref_qr   = '';
$pay_ref_bank = '';

// ---- Handle submit ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_post_csrf();

  $ship_id    = $_POST['shipping_method'] ?? (string)$methods[0]['id'];
  $address    = trim($_POST['shipping_address'] ?? '');
  $pay_method = $_POST['payment_method'] ?? 'COD';
  $pay_method = in_array($pay_method, ['COD','BANK','QR'], true) ? $pay_method : 'COD';

  // take reference from the relevant input only
  $pay_ref_qr   = trim($_POST['payment_ref_qr']   ?? '');
  $pay_ref_bank = trim($_POST['payment_ref_bank'] ?? '');

  if ($address === '' || strlen($address) < 6) $errors[] = 'Enter a valid shipping address.';
  if (strlen($pay_ref_qr) > 120)   $pay_ref_qr   = substr($pay_ref_qr, 0, 120);
  if (strlen($pay_ref_bank) > 120) $pay_ref_bank = substr($pay_ref_bank, 0, 120);
  if ($pay_method === 'QR' && $qr && $pay_ref_qr === '') $errors[] = 'Enter your QR payment reference.';

  // Re-read products from DB to compute amounts safely
  $ids = array_map('intval', array_keys($items));
  if (!$ids) { $errors[] = 'Cart is empty.'; }
  else {
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $q  = $pdo->prepare("SELECT id, price, name, sku, seller_id, stock FROM products WHERE id IN ($ph)");
    $q->execute($ids);
    $dbp = [];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) $dbp[(int)$row['id']] = $row;

    $subtotal = 0; $sellerCheck = null;
    foreach ($items as $pid => $it) {
      $pid = (int)$pid;
      if (!isset($dbp[$pid])) { $errors[] = 'A product in your cart no longer exists.'; break; }
      if ($sellerCheck === null) $sellerCheck = (int)$dbp[$pid]['seller_id'];
      if ($sellerCheck !== (int)$dbp[$pid]['seller_id']) { $errors[] = 'Cart has mixed sellers. Clear and try again.'; break; }
      $qty = min((int)$it['qty'], (int)$dbp[$pid]['stock']);
      if ($qty <= 0) { $errors[] = 'A product is out of stock.'; break; }
      $subtotal += (float)$dbp[$pid]['price'] * $qty;
    }
  }

  // Resolve shipping
  $ship_name = 'Standard'; $ship_fee = 0.0;
  foreach ($methods as $m) {
    if ((string)$m['id'] === (string)$ship_id) { $ship_name = $m['name']; $ship_fee = (float)$m['fee']; break; }
  }

  if (!$errors) {
    $total = $subtotal + $ship_fee;

    // Select the right reference to store
    $store_ref = null;
    if ($pay_method === 'QR'   && $qr   && $pay_ref_qr   !== '') $store_ref = $pay_ref_qr;
    if ($pay_method === 'BANK' &&           $pay_ref_bank !== '') $store_ref = $pay_ref_bank;

    $pdo->beginTransaction();
    try {
      // Create order
      $ins = $pdo->prepare("
        INSERT INTO orders
          (buyer_id, seller_id, status, subtotal, shipping_method, shipping_fee, total,
           shipping_tracking, shipping_address, payment_method, payment_ref)
        VALUES
          (?,        ?,         'pending', ?,       ?,               ?,           ?,
           NULL,     ?,              ?,              ?)
      ");
      $ins->execute([
        (int)$_SESSION['uid'], $sellerId,
        $subtotal, $ship_name, $ship_fee, $total,
        $address, $pay_method, $store_ref
      ]);
      $oid = (int)$pdo->lastInsertId();

      // Items + reduce stock
      foreach ($items as $pid => $it) {
        $p   = $dbp[(int)$pid];
        $qty = min((int)$it['qty'], (int)$p['stock']);
        $pdo->prepare("INSERT INTO order_items (order_id,product_id,sku,name,qty,price) VALUES (?,?,?,?,?,?)")
            ->execute([$oid, (int)$pid, $p['sku'], $p['name'], $qty, (float)$p['price']]);
        $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id=?")
            ->execute([$qty, (int)$pid]);
      }

      $pdo->commit();
      unset($_SESSION['cart']);
      flash_set('ok', 'Order placed! Reference #'.$oid);
      go('orders.php');
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $errors[] = 'DB error: ' . $e->getMessage();
    }
  }
}

// Sidebar subtotal (display only)
$summarySubtotal = 0;
foreach ($items as $it) {
  $summarySubtotal += ((float)($it['price'] ?? 0)) * (int)$it['qty'];
}
?>
<div class="row">
  <div class="col-lg-7">
    <h1 class="h4 mb-3">Checkout</h1>
    <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

    <form method="post" class="row g-3" novalidate>
      <?= csrf_field() ?>

      <div class="col-12">
        <label class="form-label">Shipping Address</label>
        <textarea class="form-control" name="shipping_address" rows="3" required><?= htmlspecialchars($address) ?></textarea>
      </div>

      <div class="col-md-6">
        <label class="form-label">Shipping Method</label>
        <select class="form-select" name="shipping_method">
          <?php foreach ($methods as $m): ?>
            <option value="<?= htmlspecialchars((string)$m['id']) ?>" <?= ((string)$m['id']===$ship_id)?'selected':'' ?>>
              <?= htmlspecialchars($m['name']) ?> (₱<?= number_format((float)$m['fee'],2) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Payment -->
      <div class="col-12">
        <div class="card">
          <div class="card-header">Payment</div>
          <div class="card-body">
            <div class="form-check">
              <input class="form-check-input" type="radio" name="payment_method" id="pay_cod" value="COD" <?= $pay_method==='COD'?'checked':'' ?>>
              <label class="form-check-label" for="pay_cod">Cash on Delivery (COD)</label>
            </div>

            <div class="form-check mt-1">
              <input class="form-check-input" type="radio" name="payment_method" id="pay_bank" value="BANK" <?= $pay_method==='BANK'?'checked':'' ?>>
              <label class="form-check-label" for="pay_bank">Bank Transfer / e-Wallet</label>
            </div>

            <?php if ($qr): ?>
            <div class="form-check mt-1">
              <input class="form-check-input" type="radio" name="payment_method" id="pay_qr" value="QR" <?= $pay_method==='QR'?'checked':'' ?>>
              <label class="form-check-label" for="pay_qr"><?= htmlspecialchars($qr['label'] ?: 'QR Payment') ?></label>
            </div>

            <div id="qrWrap" class="mt-3 <?= $pay_method==='QR'?'':'d-none' ?>">
              <?php if (!empty($qr['qr_url'])): ?>
                <img src="<?= htmlspecialchars($qr['qr_url']) ?>" alt="QR" style="max-width:260px;height:auto;display:block;">
              <?php endif; ?>
              <?php if (!empty($qr['instructions'])): ?>
                <div class="small text-muted mt-2"><?= nl2br(htmlspecialchars($qr['instructions'])) ?></div>
              <?php endif; ?>
              <div class="mt-2">
                <label class="form-label">Payment reference (required for QR)</label>
                <input class="form-control" name="payment_ref_qr" id="payment_ref_qr" maxlength="120"
                       value="<?= htmlspecialchars($pay_ref_qr) ?>" placeholder="e.g., GCash Ref / last 4">
              </div>
            </div>
            <?php endif; ?>

            <div id="bankWrap" class="mt-2 <?= $pay_method==='BANK'?'':'d-none' ?>">
              <label class="form-label">Reference (optional)</label>
              <input class="form-control" name="payment_ref_bank" id="payment_ref_bank" maxlength="120"
                     value="<?= htmlspecialchars($pay_ref_bank) ?>" placeholder="e.g., GCash/Bank Ref #">
            </div>
          </div>
        </div>
      </div>

      <div class="col-12">
        <button class="btn btn-primary">Place Order</button>
        <a class="btn btn-outline-secondary" href="<?= base_url('cart.php') ?>">Back to Cart</a>
      </div>
    </form>
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Summary</div>
      <div class="card-body">
        <div class="d-flex justify-content-between"><span>Items</span><span><?= count($items) ?></span></div>
        <div class="d-flex justify-content-between"><span>Subtotal</span><span>₱<?= number_format($summarySubtotal,2) ?></span></div>
        <div class="text-muted small mt-2">Shipping fee depends on the method you select.</div>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  function sync() {
    const method = document.querySelector('input[name="payment_method"]:checked')?.value || 'COD';
    const qrWrap   = document.getElementById('qrWrap');
    const bankWrap = document.getElementById('bankWrap');
    const refQR    = document.getElementById('payment_ref_qr');
    const refBank  = document.getElementById('payment_ref_bank');

    if (qrWrap) {
      const show = (method === 'QR');
      qrWrap.classList.toggle('d-none', !show);
      if (refQR) refQR.disabled = !show;
    }
    if (bankWrap) {
      const show = (method === 'BANK');
      bankWrap.classList.toggle('d-none', !show);
      if (refBank) refBank.disabled = !show;
    }
  }
  document.addEventListener('change', function(e){
    if (e.target && e.target.name === 'payment_method') sync();
  });
  // initial
  sync();
})();
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
