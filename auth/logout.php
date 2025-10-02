<?php
require_once __DIR__ . '/../config/config.php';   // ✅ config FIRST
require_once __DIR__ . '/../lib/auth_guard.php';  // ✅ then guard

logout();
go('auth/login.php'); // now becomes /rico/public/auth/login.php
