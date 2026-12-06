<?php
declare(strict_types=1);

/**
 * Handler logika halaman Reset Password:
 * memvalidasi identitas akun (nama / email / no_hp), kecocokan password baru,
 * dan memperbarui hash kata_sandi pada tabel `user` melalui PDO.
 */

$identifier = '';
$errors     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $identifier      = trim((string) ($_POST['identifier'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($identifier === '') {
        $errors['identifier'] = 'Nama, email, atau nomor handphone wajib diisi.';
    }

    if ($password === '') {
        $errors['password'] = 'Password baru wajib diisi.';
    } elseif (mb_strlen($password) < 6) {
        $errors['password'] = 'Password baru minimal 6 karakter.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Password baru maksimal 72 karakter.';
    }

    if ($passwordConfirm === '') {
        $errors['password_confirm'] = 'Konfirmasi password baru wajib diisi.';
    } elseif ($password !== '' && !hash_equals($password, $passwordConfirm)) {
        $errors['password_confirm'] = 'Konfirmasi password baru tidak sama dengan password baru.';
    }

    // Pembatasan percobaan reset: maksimal 5 kali gagal per 5 menit.
    $attempts = $_SESSION['_reset_attempts'] ?? ['count' => 0, 'since' => time()];
    $locked   = $attempts['count'] >= 5 && (time() - (int) $attempts['since']) < 300;

    if ($locked) {
        $errors['umum'] = 'Terlalu banyak percobaan reset password. Silakan coba lagi dalam beberapa menit.';
    } elseif (!$errors) {
        try {
            $normalizedPhone = normalize_phone($identifier);
            $statement       = db()->prepare(
                'SELECT id_user, nama
                 FROM `user`
                 WHERE nama = ? OR email = ? OR no_hp = ?
                 LIMIT 1'
            );
            $statement->execute([
                $identifier,
                strtolower($identifier),
                $normalizedPhone !== '' ? $normalizedPhone : $identifier,
            ]);
            $user = $statement->fetch();

            if ($user) {
                $update = db()->prepare('UPDATE `user` SET kata_sandi = ? WHERE id_user = ?');
                $update->execute([
                    password_hash($password, PASSWORD_DEFAULT),
                    (int) $user['id_user'],
                ]);

                unset($_SESSION['_reset_attempts'], $_SESSION['_login_attempts']);
                session_regenerate_id(true);

                flash_set('success', 'Password berhasil diperbarui! Silakan masuk menggunakan password baru Anda.');
                redirect('login.php');
            }

            usleep(350000);

            $attempts['count'] = (int) $attempts['count'] + 1;
            if ($attempts['count'] === 1) {
                $attempts['since'] = time();
            }
            $_SESSION['_reset_attempts'] = $attempts;

            $errors['identifier'] = 'Akun tidak ditemukan. Periksa kembali nama, email, atau nomor handphone Anda.';
        } catch (PDOException $e) {
            error_log('Gagal memproses reset password: ' . $e->getMessage());
            $errors['umum'] = 'Terjadi gangguan pada server. Silakan coba beberapa saat lagi.';
        }
    }
}
