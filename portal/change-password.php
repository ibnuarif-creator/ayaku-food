<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_login();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Sesi kedaluwarsa, silakan coba lagi.';
    } else {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $config = load_admin_config();

        if (!$config || !password_verify($current, $config['password_hash'])) {
            $error = 'Password saat ini salah.';
        } elseif (strlen($new) < 8) {
            $error = 'Password baru minimal 8 karakter.';
        } elseif ($new !== $confirm) {
            $error = 'Konfirmasi password baru tidak cocok.';
        } else {
            save_admin_config($config['username'], password_hash($new, PASSWORD_DEFAULT));
            $success = 'Password berhasil diganti.';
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
<title>Ganti Password — Ayaku Food</title>
<link rel="stylesheet" href="portal.css">
</head>
<body class="portal-app">
  <header class="portal-header">
    <div><h1>Ganti Password</h1></div>
    <nav class="portal-header__nav">
      <a href="index.php">← Kembali ke Kelola Menu</a>
      <a href="logout.php">Keluar</a>
    </nav>
  </header>

  <main class="portal-main">
    <section class="portal-card portal-card--narrow">
      <?php if ($error): ?><p class="flash flash--error"><?= e($error) ?></p><?php endif; ?>
      <?php if ($success): ?><p class="flash flash--success"><?= e($success) ?></p><?php endif; ?>

      <form method="post" class="menu-form" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

        <label>Password Saat Ini
          <input type="password" name="current_password" required autocomplete="current-password">
        </label>
        <label>Password Baru
          <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
        </label>
        <label>Konfirmasi Password Baru
          <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
        </label>

        <div class="menu-form__actions">
          <button type="submit" class="btn-primary">Simpan Password Baru</button>
        </div>
      </form>
    </section>
  </main>
</body>
</html>
