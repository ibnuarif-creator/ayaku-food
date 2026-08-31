<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_login();

$items = load_menu();
$settings = load_settings();
$editItem = null;
if (isset($_GET['edit'])) {
    foreach ($items as $it) {
        if ($it['id'] === $_GET['edit']) {
            $editItem = $it;
            break;
        }
    }
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Kelola Menu — Ayaku Food</title>
<link rel="stylesheet" href="portal.css">
</head>
<body class="portal-app">
  <header class="portal-header">
    <div>
      <h1>Kelola Menu — Ayaku Food</h1>
      <p>Masuk sebagai <strong><?= e($_SESSION['admin_username'] ?? '') ?></strong></p>
    </div>
    <nav class="portal-header__nav">
      <a href="change-password.php">Ganti Password</a>
      <a href="logout.php">Keluar</a>
      <a href="../index.html" target="_blank" rel="noopener">Lihat Situs ↗</a>
    </nav>
  </header>

  <main class="portal-main">
    <?php if ($flash): ?>
      <p class="flash flash--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></p>
    <?php endif; ?>

    <section class="portal-card">
      <h2>Foto Hero (Beranda)</h2>
      <p class="portal-card__hint">Foto besar di sebelah kanan halaman Beranda.</p>
      <form method="post" action="save-settings.php" enctype="multipart/form-data" class="menu-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <img src="<?= e(admin_image_src($settings['hero_image'])) ?>" alt="" class="menu-form__preview menu-form__preview--wide">
        <label>Ganti Foto
          <input type="file" name="hero_image" accept="image/jpeg,image/png,image/webp" required>
        </label>
        <div class="menu-form__actions">
          <button type="submit" class="btn-primary">Simpan Foto Hero</button>
        </div>
      </form>
    </section>

    <section class="portal-card">
      <h2><?= $editItem ? 'Edit Menu' : 'Tambah Menu Baru' ?></h2>
      <form method="post" action="save.php" enctype="multipart/form-data" class="menu-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <?php if ($editItem): ?>
          <input type="hidden" name="id" value="<?= e($editItem['id']) ?>">
        <?php endif; ?>

        <label>Nama Menu
          <input type="text" name="name" required maxlength="80" value="<?= e($editItem['name'] ?? '') ?>">
        </label>

        <label>Deskripsi Singkat
          <textarea name="description" required maxlength="200" rows="2"><?= e($editItem['description'] ?? '') ?></textarea>
        </label>

        <label>Harga (kosongkan jika ingin tampil &ldquo;Hubungi Kami&rdquo;)
          <input type="number" name="price" min="0" step="500" value="<?= e($editItem['price'] ?? '') ?>">
        </label>

        <label>Foto Menu <?= $editItem ? '(kosongkan jika tidak ingin mengganti)' : '' ?>
          <input type="file" name="image" accept="image/jpeg,image/png,image/webp" <?= $editItem ? '' : 'required' ?>>
        </label>

        <?php if ($editItem): ?>
          <img src="<?= e(admin_image_src($editItem['image'])) ?>" alt="" class="menu-form__preview">
        <?php endif; ?>

        <div class="menu-form__actions">
          <button type="submit" class="btn-primary"><?= $editItem ? 'Simpan Perubahan' : 'Tambah Menu' ?></button>
          <?php if ($editItem): ?>
            <a href="index.php" class="btn-secondary">Batal</a>
          <?php endif; ?>
        </div>
      </form>
    </section>

    <section class="portal-card">
      <h2>Daftar Menu (<?= count($items) ?>)</h2>
      <div class="menu-list">
        <?php foreach ($items as $item): ?>
          <div class="menu-list__row">
            <img src="<?= e(admin_image_src($item['image'])) ?>" alt="">
            <div class="menu-list__info">
              <strong><?= e($item['name']) ?></strong>
              <span><?= e($item['description']) ?></span>
              <span class="menu-list__price"><?= $item['price'] !== null ? 'Rp' . number_format((float) $item['price'], 0, ',', '.') : 'Hubungi Kami' ?></span>
            </div>
            <div class="menu-list__actions">
              <a href="index.php?edit=<?= urlencode($item['id']) ?>" class="btn-secondary">Edit</a>
              <form method="post" action="delete.php" onsubmit="return confirm('Hapus menu ini?');">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= e($item['id']) ?>">
                <button type="submit" class="btn-danger">Hapus</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if (!$items): ?>
          <p>Belum ada menu. Tambahkan lewat form di atas.</p>
        <?php endif; ?>
      </div>
    </section>
  </main>
</body>
</html>
