<?php
// public/product.php — product detail + Add to Cart + Reviews
$page_title = 'Product';
require_once __DIR__ . '/partials/header.php'; // brings $pdo, base_url(), csrf, session

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) go('index.php');

// Load product (only approved & active)
$st = $pdo->prepare("
  SELECT p.id, p.sku, p.name, p.description, p.price, p.stock, p.seller_id,
         (SELECT url FROM product_images i WHERE i.product_id=p.id AND i.is_primary=1 LIMIT 1) AS img
  FROM products p
  WHERE p.id=? AND p.status='approved' AND p.is_active=1
  LIMIT 1
");
$st->execute([$id]);
$prod = $st->fetch();
if (!$prod) { flash_set('ok','Product not found.'); go('index.php'); }

// ---------- Handle POST actions (add to cart / add review) ----------
if ($_SERVER['REQUEST_METHOD']==='POST') {
  require_post_csrf();

  // ADD TO CART
  if (isset($_POST['qty'])) {
    $qty = max(1, (int)$_POST['qty']);
    // Re-check stock from DB
    $chk = $pdo->prepare("SELECT id, sku, name, price, stock, seller_id FROM products WHERE id=? AND status='approved' AND is_active=1");
    $chk->execute([$id]);
    $p = $chk->fetch();
    if (!$p) { flash_set('ok','Product not available.'); go('index.php'); }

    if ($qty > (int)$p['stock']) $qty = (int)$p['stock'];
    if ($qty <= 0) { flash_set('ok','Out of stock.'); go('product.php?id='.$id); }

    // Cart is single-seller; enforce same seller
    $cart = $_SESSION['cart'] ?? ['seller_id'=> (int)$p['seller_id'], 'items'=> []];
    if (!isset($cart['seller_id'])) $cart['seller_id'] = (int)$p['seller_id'];
    if ((int)$cart['seller_id'] !== (int)$p['seller_id']) {
      flash_set('ok','Cart contains items from another seller. Please checkout or clear your cart first.');
      go('cart.php');
    }

    // Add/update line
    if (!isset($cart['items'][$id])) {
      $cart['items'][$id] = [
        'id'    => (int)$p['id'],
        'sku'   => $p['sku'],
        'name'  => $p['name'],
        'price' => (float)$p['price'],
        'qty'   => 0,
      ];
    }
    $cart['items'][$id]['qty'] += $qty;
    // Cap by stock
    if ($cart['items'][$id]['qty'] > (int)$p['stock']) $cart['items'][$id]['qty'] = (int)$p['stock'];

    $_SESSION['cart'] = $cart;
    flash_set('ok','Added to cart.');
    go('cart.php');
  }

  // ADD / UPDATE REVIEW (only customers who had a delivered order of this product)
  if (($_POST['act'] ?? '') === 'add_review') {
    $me = (int)($_SESSION['uid'] ?? 0);
    $role = (int)($_SESSION['role_id'] ?? 0);
    if (!$me || $role !== 4) {
      flash_set('ok','Please login as a customer to review.');
      go('auth/login.php');
    }

    $rating = (int)($_POST['rating'] ?? 0);
    $review = trim($_POST['review'] ?? '');
    if ($rating < 1 || $rating > 5) {
      flash_set('ok','Rating must be 1 to 5.');
      go('product.php?id='.$id);
    }
    if (mb_strlen($review) > 1000) {
      $review = mb_substr($review, 0, 1000);
    }

    // Verify: this buyer has at least one DELIVERED order that includes this product
    $q = $pdo->prepare("
      SELECT 1
      FROM order_items oi
      JOIN orders o ON o.id = oi.order_id
      WHERE oi.product_id = ? AND o.buyer_id = ? AND o.status = 'delivered'
      LIMIT 1
    ");
    $q->execute([$id, $me]);
    $canReview = (bool)$q->fetchColumn();

    if (!$canReview) {
      flash_set('ok','You can only review products you have received (delivered).');
      go('product.php?id='.$id);
    }

    // Upsert review (one per buyer per product)
    $ins = $pdo->prepare("
      INSERT INTO product_reviews (product_id, buyer_id, rating, review)
      VALUES (?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE
        rating = VALUES(rating),
        review = VALUES(review),
        created_at = CURRENT_TIMESTAMP
    ");
    $ins->execute([$id, $me, $rating, ($review !== '' ? $review : null)]);

    flash_set('ok','Thanks for your review!');
    go('product.php?id='.$id);
  }
}

// ---------- Ratings summary ----------
$avg = null; $rcount = 0;
try {
  $r = $pdo->prepare("SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS cnt FROM product_reviews WHERE product_id=?");
  $r->execute([$id]);
  if ($row = $r->fetch()) {
    $avg = $row['avg_rating'];
    $rcount = (int)$row['cnt'];
  }
} catch (Throwable $e) {
  // table might be missing during first run; show nothing
  $avg = null; $rcount = 0;
}

// Load recent reviews
$reviews = [];
if ($rcount > 0) {
  $rr = $pdo->prepare("
    SELECT pr.rating, pr.review, pr.created_at, u.full_name
    FROM product_reviews pr
    LEFT JOIN users u ON u.id = pr.buyer_id
    WHERE pr.product_id=?
    ORDER BY pr.created_at DESC
    LIMIT 10
  ");
  $rr->execute([$id]);
  $reviews = $rr->fetchAll();
}

$flash = flash_get('ok');
?>
<div class="row g-4">
  <div class="col-md-5">
    <?php if (!empty($prod['img'])): ?>
      <img class="img-fluid rounded border" src="<?= htmlspecialchars($prod['img']) ?>" alt="">
    <?php else: ?>
      <div class="bg-light border rounded d-flex align-items-center justify-content-center" style="aspect-ratio:4/3">No Image</div>
    <?php endif; ?>
  </div>

  <div class="col-md-7">
    <?php if ($flash): ?><div class="alert alert-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

    <h1 class="h4 mb-1"><?= htmlspecialchars($prod['name']) ?></h1>
    <div class="text-muted mb-2">SKU: <?= htmlspecialchars($prod['sku']) ?></div>

    <div class="d-flex align-items-center gap-2 mb-2">
      <div class="fs-5 fw-bold">₱<?= number_format((float)$prod['price'],2) ?></div>
      <?php if ($avg !== null): ?>
        <span class="badge text-bg-secondary">★ <?= htmlspecialchars($avg) ?> (<?= (int)$rcount ?>)</span>
      <?php endif; ?>
    </div>

    <div class="mb-3">
      <span class="badge <?= ((int)$prod['stock']>0)?'bg-success':'bg-danger' ?>">
        <?= ((int)$prod['stock']>0)?'In stock':'Out of stock' ?>
      </span>
    </div>

    <p class="mb-3"><?= nl2br(htmlspecialchars($prod['description'] ?? '')) ?></p>

    <?php if ((int)$prod['stock']>0): ?>
      <form method="post" class="d-flex gap-2" action="<?= base_url('product.php').'?id='.(int)$prod['id'] ?>">
        <?= csrf_field() ?>
        <input class="form-control" type="number" name="qty" min="1" max="<?= (int)$prod['stock'] ?>" value="1" style="max-width:120px">
        <button class="btn btn-primary">Add to Cart</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<hr class="my-4">

<!-- Reviews -->
<div class="row g-3">
  <div class="col-lg-6">
    <h2 class="h5">Customer Reviews</h2>
    <?php if (!$reviews): ?>
      <div class="text-muted small">No reviews yet.</div>
    <?php else: ?>
      <?php foreach ($reviews as $rv): ?>
        <div class="border rounded p-2 mb-2">
          <div class="small text-muted">
            <strong><?= htmlspecialchars($rv['full_name'] ?? 'Customer') ?></strong>
            • ★ <?= (int)$rv['rating'] ?>
            • <?= htmlspecialchars($rv['created_at']) ?>
          </div>
          <?php if (!empty($rv['review'])): ?>
            <div><?= nl2br(htmlspecialchars($rv['review'])) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="col-lg-6">
    <h2 class="h5">Write a Review</h2>
    <?php if (!empty($_SESSION['uid']) && (int)($_SESSION['role_id'] ?? 0) === 4): ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="act" value="add_review">
        <div class="mb-2">
          <label class="form-label">Rating</label>
          <select class="form-select" name="rating" required style="max-width:160px">
            <option value="">Choose…</option>
            <option value="5">★★★★★ (5)</option>
            <option value="4">★★★★☆ (4)</option>
            <option value="3">★★★☆☆ (3)</option>
            <option value="2">★★☆☆☆ (2)</option>
            <option value="1">★☆☆☆☆ (1)</option>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label">Review (optional)</label>
          <textarea class="form-control" name="review" maxlength="1000" rows="3" placeholder="Share your experience…"></textarea>
          <div class="form-text">Max 1000 characters.</div>
        </div>
        <button class="btn btn-outline-primary">Submit Review</button>
      </form>
      <div class="small text-muted mt-2">
        You can only review items you’ve received (order status “delivered”).
      </div>
    <?php else: ?>
      <div class="alert alert-info">
        Please <a href="<?= base_url('auth/login.php') ?>">login</a> as a customer to write a review.
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
