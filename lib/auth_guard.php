<?php
/**
 * lib/auth_guard.php
 * Sessions, auth helpers, role guards, CSRF, flash messages, image upload.
 *
 * Include on pages AFTER config:
 *   require_once __DIR__ . '/../config/config.php';
 *   require_once __DIR__ . '/../lib/auth_guard.php';
 */

/* ---------- Base URL + redirects (safe if already defined in config.php) ---------- */
if (!defined('BASE_URL')) { define('BASE_URL', ''); }

if (!function_exists('base_url')) {
  function base_url(string $p = ''): string {
    return rtrim(BASE_URL, '/') . '/' . ltrim($p, '/');
  }
}

if (!function_exists('abs_url')) {
  function abs_url(string $path = ''): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme.'://'.$host.'/'.trim(base_url($path), '/');
  }
}

if (!function_exists('go')) {
  function go(string $p): void { header('Location: ' . base_url($p)); exit; }
}

/* ---------- Session boot ---------- */
if (session_status() === PHP_SESSION_NONE) {
  $c = session_get_cookie_params();
  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => $c['path'],
    'domain'   => $c['domain'],
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
  if (empty($_SESSION['__init'])) { session_regenerate_id(true); $_SESSION['__init'] = true; }
}

/* ---------- Flash helpers ---------- */
if (!function_exists('flash_set')) {
  function flash_set(string $key, string $msg): void { $_SESSION['flash'][$key] = $msg; }
}
if (!function_exists('flash_get')) {
  function flash_get(string $key): ?string {
    if (!isset($_SESSION['flash'][$key])) return null;
    $m = $_SESSION['flash'][$key]; unset($_SESSION['flash'][$key]); return $m;
  }
}

/* ---------- Role & login guards ---------- */
if (!function_exists('require_login')) {
  function require_login(string $redirect = 'auth/login.php'): void {
    if (empty($_SESSION['uid'])) go($redirect);
  }
}
if (!function_exists('has_role')) {
  function has_role(int|array $roles): bool {
    $r = (int)($_SESSION['role_id'] ?? 0);
    if (is_array($roles)) { $roles = array_map('intval', $roles); return in_array($r, $roles, true); }
    return $r === (int)$roles;
  }
}
if (!function_exists('require_role')) {
  function require_role(int $role, string $redirect = '/'): void { require_login(); if (!has_role($role)) go($redirect); }
}
if (!function_exists('require_any_role')) {
  function require_any_role(array $roles, string $redirect = '/'): void { require_login(); if (!has_role($roles)) go($redirect); }
}

/* ---------- CSRF helpers ---------- */
if (!function_exists('csrf_token')) {
  function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
}
if (!function_exists('csrf_field')) {
  function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.htmlspecialchars(csrf_token(), ENT_QUOTES).'">'; }
}
if (!function_exists('require_post_csrf')) {
  function require_post_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
      if (!$ok) { http_response_code(400); exit('Bad CSRF'); }
    }
  }
}

/* ---------- Login / Logout ---------- */
if (!function_exists('on_successful_login')) {
  function on_successful_login(array $u): void {
    session_regenerate_id(true);
    $_SESSION['uid']      = (int)($u['id'] ?? 0);
    $_SESSION['name']     = $u['full_name'] ?? ($u['name'] ?? ($u['username'] ?? ''));
    $_SESSION['role_id']  = (int)($u['role_id'] ?? 0);
  }
}
if (!function_exists('logout')) {
  function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
      $p = session_get_cookie_params();
      setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
  }
}

/* ---------- Image upload (jpg/png/webp, ≤2MB) ---------- */
if (!function_exists('save_image_upload')) {
  function save_image_upload(?array $file): ?string {
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload error.');
    if ($file['size'] > 2*1024*1024) throw new RuntimeException('Image too large (max 2MB).');

    // Requires php_fileinfo enabled in php.ini
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);

    $ext = match ($mime) {
      'image/jpeg' => 'jpg',
      'image/png'  => 'png',
      'image/webp' => 'webp',
      default      => throw new RuntimeException('Invalid image type (jpg/png/webp only).')
    };

    $name  = bin2hex(random_bytes(8)) . '.' . $ext;
    $dest  = __DIR__ . '/../uploads/' . $name;         // FS path: public/uploads/...
    if (!move_uploaded_file($file['tmp_name'], $dest)) throw new RuntimeException('Failed to save file.');
    return base_url('uploads/' . $name);                // Public URL
  }
}
