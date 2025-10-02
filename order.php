<?php
// public/order.php  (Customer order detail + Cancel + Messages)
$page_title = 'Order';
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/lib/notify.php';     // <-- for email/log notifications
require_role(4, 'auth/login.php');            // customer only

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) go('orders.php');

// Handle CANCEL or MESSAGE (POST multiplexer)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_post_csrf();
  $act = $_POST['act'] ?? '';

  if ($act === 'cancel') {
    $buyerId = (int)($_SESSION['uid'] ?? 0);
    try {
      $pdo->beginTransaction();
      // Lock the order row
      $q = $pdo->prepare("SELECT id,status FROM orders WHERE id=? AND buyer_id=? FOR UPDATE");
      $q->execute([$id, $buyerId]);
      $ord = $q->fetch(PDO::FETCH_ASSOC);

      if (!$ord) { $pdo->rollBack(); flash_set('ok','Order not found.'); go('orders.php'); }
      if ($ord['status'] !== 'pending') {
        $pdo->rollBack(); flash_set('ok','Only pending orders can be cancelled.'); go('order.php?id='.$id);
      }

      // Return stock
      $it = $pdo->prepare("SELECT product_id, qty FROM order_items WHERE order_id=?");
      $it->execute([$id]);
      $items = $it->fetchAll(PDO::FETCH_ASSOC);

      $upd = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id=?");
      foreach ($items as $row) $upd->execute([(int)$row['qty'], (int)$row['product_id']]);

      // Mark cancelled
      $pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=?")->execute([$id]);

      $pdo->commit();
      flash_set('ok','Order cancelled. Items returned to stock.');
      go('order.php?id='.$id);
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      flash_set('ok','Could not cancel order. Please try again.');
      go('order.php?id='.$id);
    }
  }

  if ($act === 'msg_send') {
    $me  = (int)($_SESSION['uid'] ?? 0);
    $txt = trim($_POST['message'] ?? '');
    if ($me && $txt !== '' && mb_strlen($txt) <= 2000) {
      $pdo->prepare("INSERT INTO order_messages (order_id, sender_id, body) VALUES (?,?,?)")
          ->execute([$id, $me, $txt]);
      // notify the other party
      notify_new_message($pdo, $id, $me, $txt);
      flash_set('ok','Message sent.');
      go('order.php?id='.$id);
    } else {
      flash_set('ok','Message must be 1–2000 characters.');
      go('order.php?id='.$id);
    }
  }
}

// Load order + items (customer must own it)
$q = $pdo->prepare("
  SELECT o.*, s.full_name AS seller_name
  FROM orders o
  LEFT JOIN users s ON s.id = o.seller_id
  WHERE o.id=? AND o.buyer_id=?
  LIMIT 1
");
$q->execute([$id, (int)($_SESSION['uid'] ?? 0)]);
$o = $q->fetch(PDO::FETCH_ASSOC);
if (!$o) go('orders.php');

$items = $pdo->prepare("SELECT sku,name,qty,price FROM order_items WHERE order_id=? ORDER BY id");
$items->execute([$id]);
$items = $items->fetchAll(PDO::FETCH_ASSOC);

// Fetch messages thread
try {
  $msgs = $pdo->prepare("
    SELECT m.body, m.created_at, u.full_name, u.id AS uid
    FROM order_messages m
    JOIN users u ON u.id = m.sender_id
    WHERE m.order_id = ?
    ORDER BY m.created_at ASC
  ");
  $msgs->execute([$id]);
  $msgs = $msgs->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
  $msgs = [];
}

$flash = flash_get('ok');
$meId  = (int)($_SESSION['uid'] ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Order #<?= (int)$o['id'] ?></h1>
  <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('orders.php') ?>">← My Orders</a>
</div>

<?php if ($flash): ?><div class="alert alert-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Items</div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-sm mb-0 align-middle">
            <thead><tr><th>SKU</th><th>Name</th><th class="text-end">Price</th><th class="text-end">Qty</th><th class="text-end">Line</th></tr></thead>
            <tbody>
              <?php foreach ($items as $it): $line=(float)$it['price']*(int)$it['qty']; ?>
                <tr>
                  <td><?= htmlspecialchars($it['sku']) ?></td>
                  <td><?= htmlspecialchars($it['name']) ?></td>
                  <td class="text-end">₱<?= number_format((float)$it['price'],2) ?></td>
                  <td class="text-end"><?= (int)$it['qty'] ?></td>
                  <td class="text-end">₱<?= number_format($line,2) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$items): ?><tr><td colspan="5" class="text-muted">No items.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Summary</div>
      <div class="card-body">
        <div class="mb-2"><strong>Status:</strong>
          <span class="badge bg-secondary"><?= htmlspecialchars($o['status']) ?></span>
        </div>

        <?php if ($o['status']==='pending'): ?>
          <form method="post" class="mb-3" onsubmit="return confirm('Cancel this order?')">
            <?= csrf_field() ?>
            <input type="hidden" name="act" value="cancel">
            <button class="btn btn-outline-danger btn-sm">Cancel order</button>
          </form>
        <?php endif; ?>

        <div class="mb-2"><strong>Seller:</strong> <?= htmlspecialchars($o['seller_name'] ?? '—') ?></div>
        <div class="mb-2"><strong>Shipping:</strong> <?= htmlspecialchars($o['shipping_method'] ?? '—') ?></div>
        <div class="mb-2"><strong>Tracking:</strong> <?= htmlspecialchars($o['shipping_tracking'] ?? '—') ?></div>
        <div class="mb-2"><strong>Address:</strong><br><?= nl2br(htmlspecialchars($o['shipping_address'] ?? '')) ?></div>

        <hr>
        <div class="d-flex justify-content-between"><span>Subtotal</span><span>₱<?= number_format((float)$o['subtotal'],2) ?></span></div>
        <div class="d-flex justify-content-between"><span>Shipping</span><span>₱<?= number_format((float)$o['shipping_fee'],2) ?></span></div>
        <div class="d-flex justify-content-between fw-bold"><span>Total</span><span>₱<?= number_format((float)$o['total'],2) ?></span></div>
        <div class="text-muted small mt-2"><?= htmlspecialchars($o['created_at']) ?></div>
      </div>
    </div>
  </div>
</div>

<!-- Messages (customer) -->
<div class="card mt-3">
  <div class="card-header">Messages with Seller</div>
  <div class="card-body">
    <?php if (!$msgs): ?>
      <div class="text-muted small mb-2">No messages yet.</div>
    <?php else: ?>
      <div class="mb-3" style="max-height:280px;overflow:auto;border:1px solid #eee;border-radius:.25rem;padding:.5rem;">
        <?php foreach ($msgs as $m): ?>
          <?php $isMe = ((int)$m['uid'] === $meId); ?>
          <div class="mb-2">
            <div class="small <?= $isMe ? 'text-primary' : 'text-muted' ?>">
              <strong><?= $isMe ? 'You' : htmlspecialchars($m['full_name'] ?: 'Seller') ?></strong>
              <span class="ms-2"><?= htmlspecialchars($m['created_at']) ?></span>
            </div>
            <div><?= nl2br(htmlspecialchars($m['body'])) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" class="d-flex gap-2">
      <?= csrf_field() ?>
      <input type="hidden" name="act" value="msg_send">
      <input class="form-control" name="message" maxlength="2000" placeholder="Type a message to the seller…" required>
      <button class="btn btn-primary">Send</button>
    </form>
    <div class="form-text">Max 2000 characters.</div>
  </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
