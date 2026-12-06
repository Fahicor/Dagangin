<?php
declare(strict_types=1);

/**
 * Bootstrap aplikasi: konfigurasi DB, session, dan helper umum.
 * Semua halaman wajib meng-include file ini paling atas.
 */

require_once __DIR__ . '/../config/database.php';

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/** Escape output HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Redirect lalu hentikan eksekusi. */
function redirect(string $path): never
{
    header('Location: ' . $path, true, 302);
    exit;
}

/* -------------------------------------------------------------------------
 * CSRF
 * ---------------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $expected = (string) ($_SESSION['_csrf'] ?? '');
    $sent     = $_POST['_csrf'] ?? '';

    if ($expected === '' || !is_string($sent) || !hash_equals($expected, $sent)) {
        http_response_code(419);
        exit('Sesi formulir sudah kedaluwarsa. Silakan muat ulang halaman lalu coba lagi.');
    }
}

/* -------------------------------------------------------------------------
 * Flash message (pesan sekali tampil)
 * ---------------------------------------------------------------------- */

function flash_set(string $key, string $message): void
{
    $_SESSION['_flash'][$key] = $message;
}

function flash_get(string $key): ?string
{
    $message = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);

    return is_string($message) ? $message : null;
}

/* -------------------------------------------------------------------------
 * Autentikasi
 * ---------------------------------------------------------------------- */

/**
 * Pastikan kolom profil brand (`logo_toko`, `lokasi_toko`) tersedia pada tabel `user`.
 * Berjalan maksimal satu kali per sesi agar database langsung sinkron tanpa impor ulang manual.
 */
function ensure_user_profile_columns(): void
{
    if (!empty($_SESSION['_schema_user_profile_synced'])) {
        return;
    }

    try {
        $pdo = db();

        $hasLogo = (bool) $pdo->query("SHOW COLUMNS FROM `user` LIKE 'logo_toko'")->fetch();
        if (!$hasLogo) {
            $pdo->exec(
                "ALTER TABLE `user` ADD COLUMN `logo_toko` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Path logo toko/brand relatif dari root aplikasi' AFTER `nama_toko`"
            );
        }

        $hasLokasi = (bool) $pdo->query("SHOW COLUMNS FROM `user` LIKE 'lokasi_toko'")->fetch();
        if (!$hasLokasi) {
            $pdo->exec(
                "ALTER TABLE `user` ADD COLUMN `lokasi_toko` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Alamat atau lokasi brand/toko' AFTER `logo_toko`"
            );
        }

        $_SESSION['_schema_user_profile_synced'] = true;
    } catch (PDOException $e) {
        error_log('Gagal menyinkronkan kolom profil user: ' . $e->getMessage());
    }
}

/**
 * Data pengguna yang sedang masuk.
 * Session hanya menyimpan penanda, data terbaru selalu diambil dari tabel
 * `user` supaya nama, nama toko, logo, lokasi, dan kontak tidak pernah basi.
 *
 * @return array{id_user:int,nama:string,nama_toko:?string,logo_toko:?string,lokasi_toko:?string,email:string,no_hp:string}|null
 */
function auth_user(bool $refresh = false): ?array
{
    static $resolved = false;
    static $user     = null;

    if ($resolved && !$refresh) {
        return $user;
    }
    $resolved = true;

    $sessionUser = $_SESSION['user'] ?? null;
    if (!is_array($sessionUser)) {
        return $user = null;
    }

    // Kompatibilitas sesi lama yang masih memakai nama kolom `id_pengguna`.
    $idUser = (int) ($sessionUser['id_user'] ?? $sessionUser['id_pengguna'] ?? 0);
    if ($idUser <= 0) {
        unset($_SESSION['user']);

        return $user = null;
    }

    ensure_user_profile_columns();

    try {
        $statement = db()->prepare(
            'SELECT id_user, nama, nama_toko, logo_toko, lokasi_toko, email, no_hp FROM `user` WHERE id_user = ? LIMIT 1'
        );
        $statement->execute([$idUser]);
        $row = $statement->fetch();
    } catch (PDOException $e) {
        error_log('Gagal memuat data auth_user: ' . $e->getMessage());

        return $user = null;
    }

    // Akun sudah dihapus dari database: paksa keluar.
    if (!$row) {
        unset($_SESSION['user']);

        return $user = null;
    }

    $_SESSION['user'] = $user = [
        'id_user'     => (int) $row['id_user'],
        'nama'        => (string) $row['nama'],
        'nama_toko'   => $row['nama_toko'] !== null ? (string) $row['nama_toko'] : null,
        'logo_toko'   => $row['logo_toko'] !== null ? (string) $row['logo_toko'] : null,
        'lokasi_toko' => $row['lokasi_toko'] !== null ? (string) $row['lokasi_toko'] : null,
        'email'       => (string) $row['email'],
        'no_hp'       => (string) $row['no_hp'],
    ];

    return $user;
}

function user_store_name(array $user): string
{
    $storeName = trim((string) ($user['nama_toko'] ?? ''));

    return $storeName !== '' ? $storeName : (string) ($user['nama'] ?? 'Dagangin');
}

function user_initials(string $name): string
{
    $nameParts = preg_split('/\s+/u', trim($name)) ?: [];

    return mb_strtoupper(
        mb_substr($nameParts[0] ?? 'D', 0, 1) . mb_substr($nameParts[1] ?? '', 0, 1)
    );
}

function user_logo_url(array $user): ?string
{
    $logo = trim((string) ($user['logo_toko'] ?? ''));
    if ($logo === '' || str_contains($logo, '..')) {
        return null;
    }

    $relative = ltrim(str_replace('\\', '/', $logo), '/');
    $fullPath = __DIR__ . '/../' . $relative;

    return is_file($fullPath) ? $relative : null;
}

function normalize_phone(string $phone): string
{
    $cleaned = preg_replace('/[\s\-().]/', '', trim($phone)) ?? '';
    if (str_starts_with($cleaned, '+62')) {
        $cleaned = '0' . substr($cleaned, 3);
    } elseif (str_starts_with($cleaned, '62')) {
        $cleaned = '0' . substr($cleaned, 2);
    }

    return $cleaned;
}

function is_logged_in(): bool
{
    return auth_user() !== null;
}

function require_guest(): void
{
    if (is_logged_in()) {
        redirect('dashboard.php');
    }
}

function require_auth(): void
{
    if (!is_logged_in()) {
        flash_set('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('login.php');
    }
}

/* -------------------------------------------------------------------------
 * Format
 * ---------------------------------------------------------------------- */

function rupiah(float|int|string $nominal): string
{
    return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
}

/**
 * Mengurai input harga/nominal dari user (mendukung format 15000, 15.000, maupun 15.000,50).
 * Mengembalikan null bila format tidak valid.
 */
function parse_harga_input(string $raw): ?float
{
    $cleaned = preg_replace('/^rp\s*/i', '', trim($raw)) ?? '';
    $cleaned = str_replace(' ', '', $cleaned);
    if ($cleaned === '') {
        return null;
    }

    if (str_contains($cleaned, ',')) {
        if (
            !preg_match('/^\d+(?:,\d{1,2})?$/', $cleaned)
            && !preg_match('/^\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$/', $cleaned)
        ) {
            return null;
        }
        $normalized = str_replace(['.', ','], ['', '.'], $cleaned);

        return (float) $normalized;
    }

    if (preg_match('/^\d{1,3}(?:\.\d{3})+$/', $cleaned)) {
        return (float) str_replace('.', '', $cleaned);
    }

    if (preg_match('/^\d+(?:\.\d{1,2})?$/', $cleaned)) {
        return (float) $cleaned;
    }

    return null;
}

/** Ambil nilai string dari POST/GET tanpa memicu warning bila bertipe array. */
function post_str(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
}

function get_str(string $key): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? $_GET[$key] : '';
}

/** Bulan dalam bahasa Indonesia, contoh: "Desember 2026". */
function tanggal_indonesia(?string $date = null): string
{
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    $ts = $date ? strtotime($date) : time();

    return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}
