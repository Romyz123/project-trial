<?php
// PUBLIC: no auth guard here
$page_title = 'Home';
require_once __DIR__ . '/partials/header.php';  // brings in config ($pdo) + Bootstrap + base_url()

$q        = trim($_GET['q'] ?? '');
$catParam = $_GET['category'] ?? '';

// fetch categories (only those that have at least 1 approved, active product)
$catSql = "
  SELECT c.id, c.name, COUNT(p.id) AS cnt
  FROM categories c
  LEFT JOIN products p ON p.category_id = c.id AND p.status='approved' AND p.is_active=1
  GROUP BY c.id, c.name
  HAVING cnt > 0
  ORDER BY c.name ASC
";
$cats = pdo()->query($catSql)->fetchAll(PDO::FETCH_ASSOC);


function getProductsForCategory(PDO $pdo, int $catId, int $limit = 8): array {
  $sql = "
    SELECT p.id,p.sku,p.name,p.price,p.stock,
           (SELECT url FROM product_images i WHERE i.product_id=p.id AND i.is_primary=1 LIMIT 1) AS img
    FROM products p
    WHERE p.category_id = ? AND p.status='approved' AND p.is_active=1
    ORDER BY p.created_at DESC
    LIMIT $limit
  ";
  $st = $pdo->prepare($sql);
  $st->execute([$catId]);
  return $st->fetchAll();
}

// If user searches or selects a specific category, show a single grid
$showSingleGrid = ($q !== '' || ctype_digit($catParam));

// Build WHERE for single-grid mode
$where = ["p.is_active=1", "p.status='approved'"];
$args  = [];
if ($q !== '') { $where[] = "(p.name LIKE ? OR p.sku LIKE ?)"; $args[]="%$q%"; $args[]="%$q%"; }
if (ctype_digit($catParam)) { $where[] = "p.category_id=?"; $args[]=(int)$catParam; }
$whereSql = 'WHERE ' . implode(' AND ', $where);

$singleRows = [];
if ($showSingleGrid) {
  $sql = "
    SELECT p.id,p.sku,p.name,p.price,p.stock,c.name AS category,
           (SELECT url FROM product_images i WHERE i.product_id=p.id AND i.is_primary=1 LIMIT 1) AS img
    FROM products p
    LEFT JOIN categories c ON c.id=p.category_id
    $whereSql
    ORDER BY p.created_at DESC
    LIMIT 48
  ";
  $st = $pdo->prepare($sql);
  $st->execute($args);
  $singleRows = $st->fetchAll();
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Auto Spare Parts</h1>
  <form class="d-flex gap-2" method="get">
    <input class="form-control" name="q" placeholder="Search name / SKU" value="<?= htmlspecialchars($q) ?>">
    <select class="form-select" name="category">
      <option value="">All Categories</option>
      <?php foreach ($cats as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= ($catParam!=='' && (int)$catParam===(int)$c['id'])?'selected':'' ?>>
          <?= htmlspecialchars($c['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-primary">Apply</button>
    <a class="btn btn-outline-secondary" href="<?= base_url('index.php') ?>">Clear</a>
  </form>
</div>

<?php if ($showSingleGrid): ?>
  <?php if (!$singleRows): ?>
    <div class="alert alert-info">No products found.</div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach($singleRows as $r): ?>
        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
          <div class="card h-100">
            <?php if (!empty($r['img'])): ?>
              <img src="<?= htmlspecialchars($r['img']) ?>" class="card-img-top" alt="">
            <?php else: ?>
              <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="aspect-ratio:4/3;">No Image</div>
            <?php endif; ?>
            <div class="card-body">
              <div class="text-muted small">SKU: <?= htmlspecialchars($r['sku']) ?></div>
              <h5 class="card-title mb-1"><?= htmlspecialchars($r['name']) ?></h5>
              <div class="small text-muted mb-2">Category: <?= htmlspecialchars($r['category'] ?? '—') ?></div>
              <div class="fw-bold mb-2">₱<?= number_format((float)$r['price'], 2) ?></div>
              <span class="badge <?= ((int)$r['stock']>0)?'bg-success':'bg-danger' ?>">
                <?= ((int)$r['stock']>0)?'In stock':'Out of stock' ?>
              </span>

              <div class="d-flex gap-2 mt-2">
                <a class="btn btn-sm btn-primary"
                   href="<?= base_url('product.php') . '?id=' . (int)$r['id'] ?>">
                  View
                </a>
                <?php if ((int)$r['stock'] > 0): ?>
                  <form method="post"
                        action="<?= base_url('product.php') . '?id=' . (int)$r['id'] ?>"
                        class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="qty" value="1">
                    <button class="btn btn-sm btn-outline-primary">Add to Cart</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php else: ?>
  <!-- ALL PRODUCTS BY CATEGORY (sections) -->
  <?php if (!$cats): ?>
    <div class="alert alert-info">No categories with approved products yet.</div>
  <?php endif; ?>

  <?php foreach ($cats as $c): $items = getProductsForCategory($pdo, (int)$c['id'], 8); ?>
    <div class="d-flex justify-content-between align-items-center mt-4 mb-2">
      <h2 class="h5 mb-0"><?= htmlspecialchars($c['name']) ?></h2>
      <a class="btn btn-sm btn-outline-primary" href="<?= base_url('index.php') . '?category=' . (int)$c['id'] ?>">View all</a>
    </div>
    <?php if (!$items): ?>
      <div class="text-muted small">No approved products in this category yet.</div>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach($items as $r): ?>
          <div class="col-12 col-sm-6 col-md-4 col-lg-3">
            <div class="card h-100">
              <?php if (!empty($r['img'])): ?>
                <img src="<?= htmlspecialchars($r['img']) ?>" class="card-img-top" alt="">
              <?php else: ?>
                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="aspect-ratio:4/3;">No Image</div>
              <?php endif; ?>
              <div class="card-body">
                <div class="text-muted small">SKU: <?= htmlspecialchars($r['sku']) ?></div>
                <h5 class="card-title mb-1"><?= htmlspecialchars($r['name']) ?></h5>
                <div class="fw-bold mb-2">₱<?= number_format((float)$r['price'], 2) ?></div>
                <span class="badge <?= ((int)$r['stock']>0)?'bg-success':'bg-danger' ?>">
                  <?= ((int)$r['stock']>0)?'In stock':'Out of stock' ?>
                </span>

                <div class="d-flex gap-2 mt-2">
                  <a class="btn btn-sm btn-primary"
                     href="<?= base_url('product.php') . '?id=' . (int)$r['id'] ?>">
                    View
                  </a>
                  <?php if ((int)$r['stock'] > 0): ?>
                    <form method="post"
                          action="<?= base_url('product.php') . '?id=' . (int)$r['id'] ?>"
                          class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="qty" value="1">
                      <button class="btn btn-sm btn-outline-primary">Add to Cart</button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
