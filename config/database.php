<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi database Dagangin (MySQL / MariaDB via Laragon).
 * Sesuaikan bila kredensial MySQL Anda berbeda.
 */
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'db_dagangin';
const DB_USER = 'root';
const DB_PASS = '';

/**
 * Mengembalikan satu koneksi PDO (singleton) untuk seluruh request.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('Koneksi database gagal: ' . $e->getMessage());
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Koneksi Database Gagal &middot; Dagangin</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>body{margin:0;font-family:system-ui,sans-serif;background:#f4f7f5;color:#1e293b;display:grid;place-items:center;min-height:100vh}.auth-card{max-width:440px;padding:24px;background:#fff;border:1px solid #d1d5db;border-radius:12px}.auth-title{margin:0 0 12px;font-size:20px}.alert-error{padding:12px;background:#fee2e2;color:#991b1b;border-radius:8px;font-size:14px}</style>
</head>
<body class="auth-body">
    <main class="auth-wrap">
        <section class="auth-card" role="alert">
            <h1 class="auth-title">Koneksi Gagal</h1>
            <div class="alert alert-error">
                Aplikasi tidak dapat terhubung ke layanan database saat ini. Pastikan layanan MySQL sudah berjalan dan konfigurasi database sudah sesuai.
            </div>
        </section>
    </main>
</body>
</html>
        <?php
        exit;
    }

    return $pdo;
}
