<?php
// Load config first (defines BASE_URL & $pdo), then guard (sessions, csrf, helpers)
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/auth_guard.php';

$page_title = $page_title ?? 'Auto Spare Parts';
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title><?= htmlspecialchars($page_title) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="<?= base_url('index.php') ?>">Auto Spare Parts</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div id="mainNav" class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <!-- Always show Cart -->
        <li class="nav-item"><a class="nav-link" href="<?= base_url('cart.php') ?>">Cart</a></li>

        <?php if (!empty($_SESSION['uid'])): ?>
          <?php $role = (int)($_SESSION['role_id'] ?? 0); ?>

          <?php if ($role === 1): ?>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('admin/dashboard.php') ?>">Admin</a></li>
          <?php endif; ?>

          <?php if ($role === 2): ?>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('manager/dashboard.php') ?>">Manager</a></li>
          <?php endif; ?>

          <?php if ($role === 3): ?>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('seller/dashboard.php') ?>">Seller</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('seller/orders.php') ?>">Orders</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('seller/shipping_methods.php') ?>">Shipping</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('seller/payment_qr.php') ?>">Payments</a></li>
          <?php endif; ?>

          <?php if ($role === 4): ?>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('account/dashboard.php') ?>">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('orders.php') ?>">My Orders</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('account/profile.php') ?>">Profile</a></li>
          <?php endif; ?>

          <li class="nav-item"><a class="nav-link" href="<?= base_url('auth/logout.php') ?>">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= base_url('auth/login.php') ?>">Login</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= base_url('auth/register.php') ?>">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<div class="container my-4">
