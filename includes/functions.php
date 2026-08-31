<?php
declare(strict_types=1);

define('DATA_DIR', __DIR__ . '/../data');
define('MENU_FILE', DATA_DIR . '/menu.json');
define('SETTINGS_FILE', DATA_DIR . '/settings.json');
define('CONFIG_FILE', __DIR__ . '/admin_config.json');
define('ATTEMPTS_FILE', __DIR__ . '/login_attempts.json');
define('UPLOAD_DIR', __DIR__ . '/../images/menu-uploads');
define('UPLOAD_URL_PATH', 'images/menu-uploads/');

const MAX_UPLOAD_BYTES = 3 * 1024 * 1024; // 3MB
const ALLOWED_MIME = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCKOUT_SECONDS = 15 * 60;

/** Read menu items from data/menu.json (returns [] on missing/corrupt file). */
function load_menu(): array
{
    if (!is_file(MENU_FILE)) {
        return [];
    }
    $raw = file_get_contents(MENU_FILE);
    $data = json_decode((string) $raw, true);
    return is_array($data) ? $data : [];
}

/** Atomically write the menu items array back to data/menu.json. */
function save_menu(array $items): bool
{
    $json = json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return false;
    }
    $tmp = MENU_FILE . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, MENU_FILE);
}

/** Read site-wide settings (currently just the hero photo). */
function load_settings(): array
{
    if (!is_file(SETTINGS_FILE)) {
        return ['hero_image' => 'images/makanan.jpeg'];
    }
    $data = json_decode((string) file_get_contents(SETTINGS_FILE), true);
    return is_array($data) ? $data : ['hero_image' => 'images/makanan.jpeg'];
}

function save_settings(array $settings): bool
{
    $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    $tmp = SETTINGS_FILE . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, SETTINGS_FILE);
}

function generate_item_id(string $name): string
{
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
    if ($slug === '') {
        $slug = 'menu';
    }
    return $slug . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
}

/**
 * Validate and move an uploaded image into images/menu-uploads/.
 * Returns the relative web path on success, or null on failure (no file / invalid).
 * @throws RuntimeException on invalid upload (message is safe to show the admin).
 */
function handle_image_upload(array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // no file chosen — not an error, caller keeps existing image
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload gagal (kode error: ' . (int) $file['error'] . ').');
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Ukuran file maksimal 3MB.');
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        throw new RuntimeException('File yang diupload bukan gambar yang valid.');
    }
    $mime = $info['mime'] ?? '';
    if (!isset(ALLOWED_MIME[$mime])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $ext = ALLOWED_MIME[$mime];
    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Gagal menyimpan file gambar di server.');
    }
    chmod($dest, 0644);

    return UPLOAD_URL_PATH . $filename;
}

/* ---------------- Admin config (credentials) ---------------- */

function admin_configured(): bool
{
    return is_file(CONFIG_FILE);
}

function load_admin_config(): ?array
{
    if (!is_file(CONFIG_FILE)) {
        return null;
    }
    $data = json_decode((string) file_get_contents(CONFIG_FILE), true);
    return is_array($data) ? $data : null;
}

function save_admin_config(string $username, string $passwordHash): bool
{
    $json = json_encode([
        'username'      => $username,
        'password_hash' => $passwordHash,
        'updated_at'    => date('c'),
    ], JSON_PRETTY_PRINT);
    return file_put_contents(CONFIG_FILE, $json, LOCK_EX) !== false;
}

/* ---------------- Login rate limiting (per IP) ---------------- */

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

function is_locked_out(string $ip): bool
{
    $attempts = read_attempts();
    if (!isset($attempts[$ip])) {
        return false;
    }
    $entry = $attempts[$ip];
    if ($entry['count'] >= LOGIN_MAX_ATTEMPTS && (time() - $entry['last']) < LOGIN_LOCKOUT_SECONDS) {
        return true;
    }
    return false;
}

function register_failed_attempt(string $ip): void
{
    $attempts = read_attempts();
    if (!isset($attempts[$ip]) || (time() - $attempts[$ip]['last']) >= LOGIN_LOCKOUT_SECONDS) {
        $attempts[$ip] = ['count' => 0, 'last' => time()];
    }
    $attempts[$ip]['count']++;
    $attempts[$ip]['last'] = time();
    write_attempts($attempts);
}

function clear_attempts(string $ip): void
{
    $attempts = read_attempts();
    unset($attempts[$ip]);
    write_attempts($attempts);
}

function read_attempts(): array
{
    if (!is_file(ATTEMPTS_FILE)) {
        return [];
    }
    $data = json_decode((string) file_get_contents(ATTEMPTS_FILE), true);
    return is_array($data) ? $data : [];
}

function write_attempts(array $attempts): void
{
    file_put_contents(ATTEMPTS_FILE, json_encode($attempts), LOCK_EX);
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function e(?string $str): string
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

/**
 * Build an <img src> usable from inside /portal/ for a path stored relative to the
 * site root (e.g. "images/menu-uploads/x.jpg"). Absolute URLs pass through unchanged.
 */
function admin_image_src(?string $path): string
{
    $path = (string) $path;
    if ($path === '' || preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return '../' . $path;
}
