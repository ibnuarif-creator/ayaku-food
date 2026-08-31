<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? null)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Permintaan tidak valid, silakan coba lagi.'];
    header('Location: index.php');
    exit;
}

try {
    $uploadedPath = handle_image_upload($_FILES['hero_image'] ?? []);
} catch (RuntimeException $e) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => $e->getMessage()];
    header('Location: index.php');
    exit;
}

if (!$uploadedPath) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Pilih foto terlebih dahulu.'];
    header('Location: index.php');
    exit;
}

$settings = load_settings();
$settings['hero_image'] = $uploadedPath;

if (!save_settings($settings)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Gagal menyimpan foto hero.'];
    header('Location: index.php');
    exit;
}

$_SESSION['flash'] = ['type' => 'success', 'message' => 'Foto hero berhasil diperbarui.'];
header('Location: index.php');
exit;
