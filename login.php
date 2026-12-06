<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_guest();

$identifier = '';
$errors     = [];
$success    = flash_get('success');
$info       = isset($_GET['logout']) ? 'Anda telah keluar dari akun.' : flash_get('info');
$flashError = flash_get('error');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');

    if ($identifier === '') {
        $errors[] = 'Nama, email, atau nomor handphone wajib diisi.';
    }
    if ($password === '') {
        $errors[] = 'Password wajib diisi.';
    }

    // Pembatasan percobaan masuk: maksimal 5 kali gagal per 5 menit.
    $attempts = $_SESSION['_login_attempts'] ?? ['count' => 0, 'since' => time()];
    $locked   = $attempts['count'] >= 5 && (time() - (int) $attempts['since']) < 300;

    if ($locked) {
        $errors[] = 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam beberapa menit.';
    } elseif (!$errors) {
        try {
            $statement = db()->prepare(
                'SELECT id_user, nama, nama_toko, email, no_hp, kata_sandi
                 FROM `user`
                 WHERE nama = ? OR email = ? OR no_hp = ?
                 LIMIT 1'
            );
            $statement->execute([$identifier, strtolower($identifier), $identifier]);
            $user = $statement->fetch();

            $passwordValid = false;
            if ($user) {
                $storedPassword = (string) $user['kata_sandi'];

                if (str_starts_with($storedPassword, '$')) {
                    $passwordValid = password_verify($password, $storedPassword);
                    if ($passwordValid && password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
                        $rehash = db()->prepare('UPDATE `user` SET kata_sandi = ? WHERE id_user = ?');
                        $rehash->execute([password_hash($password, PASSWORD_DEFAULT), $user['id_user']]);
                    }
                } elseif (hash_equals($storedPassword, $password)) {
                    // Migrasi aman: akun lama plaintext otomatis di-hash saat berhasil masuk.
                    $passwordValid = true;
                    $upgrade = db()->prepare('UPDATE `user` SET kata_sandi = ? WHERE id_user = ?');
                    $upgrade->execute([password_hash($password, PASSWORD_DEFAULT), $user['id_user']]);
                }
            }

            if ($user && $passwordValid) {
                unset($_SESSION['_login_attempts']);
                session_regenerate_id(true);

                $_SESSION['user'] = [
                    'id_user'   => (int) $user['id_user'],
                    'nama'      => $user['nama'],
                    'nama_toko' => $user['nama_toko'],
                    'email'     => $user['email'],
                    'no_hp'     => $user['no_hp'],
                ];

                flash_set('success', 'Selamat datang kembali, ' . $user['nama'] . '!');
                redirect('dashboard.php');
            }

            usleep(350000); // perlambat percobaan tebak password

            $attempts['count'] = (int) $attempts['count'] + 1;
            if ($attempts['count'] === 1) {
                $attempts['since'] = time();
            }
            $_SESSION['_login_attempts'] = $attempts;

            $errors[] = 'Akun tidak ditemukan atau password salah.';
        } catch (PDOException $e) {
            error_log('Gagal memproses login: ' . $e->getMessage());
            $errors[] = 'Terjadi gangguan pada server. Silakan coba beberapa saat lagi.';
        }
    }
}

$pageTitle = 'Masuk';
require __DIR__ . '/includes/head.php';
?>
<main class="auth-wrap">
    <section class="auth-card" aria-labelledby="login-title">
        <header class="auth-brand">
            <img src="img/logo-dagangin.png" alt="Logo Dagangin" class="auth-logo" width="184" height="192">
            <h1 class="auth-wordmark" id="login-title">Dagangin</h1>
        </header>

        <form method="post" action="login.php" novalidate>
            <?= csrf_field() ?>

            <?php if ($errors): ?>
                <div class="alert alert-error" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php elseif ($success !== null): ?>
                <div class="alert alert-success" role="status"><?= e($success) ?></div>
            <?php elseif ($info !== null): ?>
                <div class="alert alert-info" role="status"><?= e($info) ?></div>
            <?php elseif ($flashError !== null): ?>
                <div class="alert alert-error" role="alert"><?= e($flashError) ?></div>
            <?php endif; ?>

            <div class="field">
                <label for="identifier">Nama / Email / No. Handphone</label>
                <input
                    type="text"
                    id="identifier"
                    name="identifier"
                    value="<?= e($identifier) ?>"
                    autocomplete="username"
                    autofocus
                    required
                >
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-with-action">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                    <button
                        type="button"
                        class="toggle-password"
                        data-target="password"
                        aria-controls="password"
                        aria-label="Tampilkan password"
                        aria-pressed="false"
                        title="Tampilkan password"
                    >
                        <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                            <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>
            </div>

            <p class="auth-hint">Lupa Password ? <a href="reset_password.php">Klik ini</a></p>

            <button type="submit" class="btn-primary">Masuk</button>

            <p class="auth-switch">Belum Punya Akun ? <a href="register.php">Daftar Disini</a></p>
        </form>
    </section>
</main>
<script src="assets/js/app.js"></script>
<?php require __DIR__ . '/includes/foot.php'; ?>
