<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? null)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Permintaan tidak valid, silakan coba lagi.'];
    header('Location: index.php');
    exit;
}

$name = trim((string) ($_POST['name'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$priceRaw = trim((string) ($_POST['price'] ?? ''));
$id = isset($_POST['id']) ? (string) $_POST['id'] : null;

if ($name === '' || $description === '') {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Nama dan deskripsi wajib diisi.'];
    header('Location: index.php');
    exit;
}

$price = ($priceRaw === '') ? null : max(0, (int) $priceRaw);

$items = load_menu();

try {
    $uploadedPath = handle_image_upload($_FILES['image'] ?? []);
} catch (RuntimeException $e) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => $e->getMessage()];
    header('Location: index.php' . ($id ? '?edit=' . urlencode($id) : ''));
    exit;
}

if ($id) {
    // Edit existing item
    $found = false;
    foreach ($items as &$item) {
        if ($item['id'] === $id) {
            $item['name'] = $name;
            $item['description'] = $description;
            $item['price'] = $price;
            if ($uploadedPath) {
                $item['image'] = $uploadedPath;
            }
            $found = true;
            break;
        }
    }
    unset($item);
    if (!$found) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Menu tidak ditemukan.'];
        header('Location: index.php');
        exit;
    }
    $message = 'Menu berhasil diperbarui.';
} else {
    // New item — image is required by the form, but double-check server-side
    if (!$uploadedPath) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Foto menu wajib diupload.'];
        header('Location: index.php');
        exit;
    }
    $items[] = [
        'id' => generate_item_id($name),
        'name' => $name,
        'description' => $description,
        'price' => $price,
        'image' => $uploadedPath,
    ];
    $message = 'Menu baru berhasil ditambahkan.';
}

if (!save_menu($items)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Gagal menyimpan data menu ke server.'];
    header('Location: index.php');
    exit;
}

$_SESSION['flash'] = ['type' => 'success', 'message' => $message];
header('Location: index.php');
exit;
