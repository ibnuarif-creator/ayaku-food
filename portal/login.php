<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$isSetup = !admin_configured();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Sesi kedaluwarsa, silakan coba lagi.';
    } elseif ($isSetup) {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');

        if ($username === '' || strlen($username) < 3) {
            $error = 'Username minimal 3 karakter.';
        } elseif (strlen($password) < 8) {
            $error = 'Password minimal 8 karakter.';
        } elseif ($password !== $confirm) {
            $error = 'Konfirmasi password tidak cocok.';
        } else {
            save_admin_config($username, password_hash($password, PASSWORD_DEFAULT));
            log_in_user($username);
            header('Location: index.php');
            exit;
        }
    } else {
        $ip = client_ip();
        if (is_locked_out($ip)) {
            $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam 15 menit.';
        } else {
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $config = load_admin_config();

            if ($config && hash_equals(strtolower($config['username']), strtolower($username)) && password_verify($password, $config['password_hash'])) {
                clear_attempts($ip);
                log_in_user($username);
                header('Location: index.php');
                exit;
            }
            register_failed_attempt($ip);
            $error = 'Username atau password salah.';
        }
    }
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= $isSetup ? 'Setup Akun' : 'Masuk' ?> — Ayaku Food</title>
<link rel="stylesheet" href="portal.css">
</head>
<body class="portal-auth">
  <main class="auth-card">
    <h1><?= $isSetup ? 'Buat Akun Pengelola' : 'Masuk ke Pengelola Konten' ?></h1>
    <p class="auth-sub">
      <?= $isSetup
        ? 'Ini adalah akses pertama kali. Buat username &amp; password untuk mengelola menu.'
        : 'Khusus tim internal Ayaku Food.' ?>
    </p>

    <?php if ($error): ?>
      <p class="auth-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" class="auth-form" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

      <label>Username
        <input type="text" name="username" required <?= $isSetup ? 'minlength="3"' : '' ?> autocomplete="username">
      </label>

      <label>Password
        <input type="password" name="password" required <?= $isSetup ? 'minlength="8"' : '' ?> autocomplete="<?= $isSetup ? 'new-password' : 'current-password' ?>">
      </label>

      <?php if ($isSetup): ?>
        <label>Konfirmasi Password
          <input type="password" name="confirm" required minlength="8" autocomplete="new-password">
        </label>
      <?php endif; ?>

      <button type="submit" class="btn-primary"><?= $isSetup ? 'Buat Akun & Masuk' : 'Masuk' ?></button>
    </form>

    <a href="../index.html" class="btn-secondary auth-back">← Kembali ke Halaman Utama</a>
  </main>
</body>
</html>
