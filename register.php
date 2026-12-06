<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_guest();

$nama     = '';
$email    = '';
$no_hp    = '';
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $nama     = trim((string) ($_POST['nama'] ?? ''));
    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $no_hp    = trim((string) ($_POST['no_hp'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    // Normalisasi nomor handphone: +62 / 62 menjadi 0.
    $no_hp = preg_replace('/[\s\-().]/', '', $no_hp) ?? '';
    if (str_starts_with($no_hp, '+62')) {
        $no_hp = '0' . substr($no_hp, 3);
    } elseif (str_starts_with($no_hp, '62')) {
        $no_hp = '0' . substr($no_hp, 2);
    }

    // Validasi nama
    $panjangNama = mb_strlen($nama);
    if ($nama === '') {
        $errors['nama'] = 'Nama wajib diisi.';
    } elseif ($panjangNama < 3 || $panjangNama > 100) {
        $errors['nama'] = 'Nama harus terdiri dari 3 sampai 100 karakter.';
    } elseif (!preg_match("/^[\p{L}\p{N} .,'\-]+$/u", $nama)) {
        $errors['nama'] = 'Nama hanya boleh berisi huruf, angka, spasi, titik, koma, dan tanda hubung.';
    }

    // Validasi email
    if ($email === '') {
        $errors['email'] = 'Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors['email'] = 'Format email tidak valid.';
    }

    // Validasi nomor handphone
    if ($no_hp === '') {
        $errors['no_hp'] = 'Nomor handphone wajib diisi.';
    } elseif (!preg_match('/^08[0-9]{7,13}$/', $no_hp)) {
        $errors['no_hp'] = 'Nomor handphone tidak valid. Contoh: 081234567890.';
    }

    // Validasi password
    if ($password === '') {
        $errors['password'] = 'Password wajib diisi.';
    } elseif (mb_strlen($password) < 6) {
        $errors['password'] = 'Password minimal 6 karakter.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Password maksimal 72 karakter.';
    }

    // Pastikan nama, email, dan nomor handphone belum dipakai akun lain.
    if (!$errors) {
        try {
            $cek = db()->prepare('SELECT nama, email, no_hp FROM `user` WHERE nama = ? OR email = ? OR no_hp = ? LIMIT 1');
            $cek->execute([$nama, $email, $no_hp]);
            $duplikat = $cek->fetch();

            if ($duplikat) {
                if (mb_strtolower($duplikat['nama']) === mb_strtolower($nama)) {
                    $errors['nama'] = 'Nama ini sudah terdaftar. Gunakan nama lain.';
                }
                if ($duplikat['email'] === $email) {
                    $errors['email'] = 'Email ini sudah terdaftar. Silakan masuk.';
                }
                if ($duplikat['no_hp'] === $no_hp) {
                    $errors['no_hp'] = 'Nomor handphone ini sudah terdaftar.';
                }
            }
        } catch (PDOException $e) {
            error_log('Gagal memeriksa duplikasi pendaftaran: ' . $e->getMessage());
            $errors['umum'] = 'Terjadi kesalahan saat memproses pendaftaran. Silakan coba lagi.';
        }
    }

    if (!$errors) {
        try {
            $insert = db()->prepare(
                'INSERT INTO `user` (nama, email, no_hp, kata_sandi) VALUES (?, ?, ?, ?)'
            );
            $insert->execute([
                $nama,
                $email,
                $no_hp,
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            flash_set('success', 'Pendaftaran berhasil! Silakan masuk menggunakan akun baru Anda.');

            redirect('login.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors['umum'] = 'Nama, email, atau nomor handphone sudah terdaftar.';
            } else {
                error_log('Gagal menyimpan pendaftaran akun baru: ' . $e->getMessage());
                $errors['umum'] = 'Terjadi kesalahan saat menyimpan akun. Silakan coba lagi.';
            }
        }
    }
}

$pageTitle = 'Daftar';
require __DIR__ . '/includes/head.php';
?>
<main class="auth-wrap">
    <section class="auth-card auth-card--register" aria-labelledby="register-title">
        <h1 class="auth-title" id="register-title">Form Pendaftaran</h1>

        <form method="post" action="register.php" novalidate>
            <?= csrf_field() ?>

            <?php if ($errors): ?>
                <div class="alert alert-error" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="field">
                <label for="nama">Nama</label>
                <input
                    type="text"
                    id="nama"
                    name="nama"
                    value="<?= e($nama) ?>"
                    maxlength="100"
                    autocomplete="name"
                    placeholder="Budi Santoso"
                    autofocus
                    required
                >
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($email) ?>"
                    maxlength="150"
                    autocomplete="email"
                    placeholder="nama@email.com"
                    required
                >
            </div>

            <div class="field">
                <label for="no_hp">Nomor Handphone</label>
                <input
                    type="tel"
                    id="no_hp"
                    name="no_hp"
                    value="<?= e($no_hp) ?>"
                    maxlength="20"
                    inputmode="tel"
                    autocomplete="tel"
                    placeholder="081234567890"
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
                        minlength="6"
                        maxlength="72"
                        autocomplete="new-password"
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

            <button type="submit" class="btn-primary">Daftar</button>

            <p class="auth-switch">Sudah Punya Akun ? <a href="login.php">Masuk Disini</a></p>
        </form>
    </section>
</main>
<script src="assets/js/app.js"></script>
<?php require __DIR__ . '/includes/foot.php'; ?>
