<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? null)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Permintaan tidak valid, silakan coba lagi.'];
    header('Location: index.php');
    exit;
}

$id = (string) ($_POST['id'] ?? '');
$items = load_menu();
$remaining = [];
$removedImage = null;

foreach ($items as $item) {
    if ($item['id'] === $id) {
        $removedImage = $item['image'] ?? null;
        continue;
    }
    $remaining[] = $item;
}

if (count($remaining) === count($items)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Menu tidak ditemukan.'];
    header('Location: index.php');
    exit;
}

if (!save_menu($remaining)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Gagal menghapus menu.'];
    header('Location: index.php');
    exit;
}

// Best-effort cleanup of the uploaded file (only if it lives in our own uploads folder).
if ($removedImage && str_starts_with($removedImage, UPLOAD_URL_PATH)) {
    $path = __DIR__ . '/../' . $removedImage;
    if (is_file($path)) {
        @unlink($path);
    }
}

$_SESSION['flash'] = ['type' => 'success', 'message' => 'Menu berhasil dihapus.'];
header('Location: index.php');
exit;
