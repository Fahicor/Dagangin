<?php
declare(strict_types=1);

/**
 * Handler logika halaman Profile:
 * memuat detail akun, memvalidasi input, memproses unggah/hapus logo, dan memperbarui data user.
 */

$rootDir = dirname(__DIR__);
$user    = auth_user();
$userId  = (int) $user['id_user'];

// Ambil data lengkap akun termasuk kata_sandi untuk halaman edit profil.
$account = null;
try {
    $detailStmt = db()->prepare(
        'SELECT id_user, nama, nama_toko, logo_toko, lokasi_toko, email, no_hp, kata_sandi
         FROM `user`
         WHERE id_user = ?
         LIMIT 1'
    );
    $detailStmt->execute([$userId]);
    $account = $detailStmt->fetch();
} catch (PDOException $e) {
    error_log('Gagal memuat profil user #' . $userId . ': ' . $e->getMessage());
    flash_set('error', 'Data profil tidak dapat dimuat saat ini. Silakan coba lagi.');
    redirect('dashboard.php');
}

if (!$account) {
    redirect('logout.php');
}

$isLegacyHash  = true;
$nama          = (string) $account['nama'];
$email         = (string) $account['email'];
$no_hp         = (string) $account['no_hp'];
$nama_toko     = (string) ($account['nama_toko'] ?? '');
$lokasi_toko   = (string) ($account['lokasi_toko'] ?? '');
$currentLogo   = (string) ($account['logo_toko'] ?? '');
$passwordValue = '';
$errors        = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $nama        = trim((string) ($_POST['nama'] ?? ''));
    $email       = strtolower(trim((string) ($_POST['email'] ?? '')));
    $no_hp       = normalize_phone((string) ($_POST['no_hp'] ?? ''));
    $password    = (string) ($_POST['password'] ?? '');
    $nama_toko   = trim((string) ($_POST['nama_toko'] ?? ''));
    $lokasi_toko = trim((string) ($_POST['lokasi_toko'] ?? ''));
    $removeLogo  = isset($_POST['hapus_logo']) && $_POST['hapus_logo'] === '1';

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

    // Validasi nomor HP
    if ($no_hp === '') {
        $errors['no_hp'] = 'Nomor handphone wajib diisi.';
    } elseif (!preg_match('/^08[0-9]{7,13}$/', $no_hp)) {
        $errors['no_hp'] = 'Nomor handphone tidak valid. Contoh: 081234567890.';
    }

    // Validasi password (opsional saat edit profil; jika diisi wajib 6-72 karakter dan di-hash)
    $storedPass        = (string) $account['kata_sandi'];
    $newPasswordToSave = str_starts_with($storedPass, '$')
        ? $storedPass
        : password_hash($storedPass, PASSWORD_DEFAULT);
    if ($password !== '') {
        if (mb_strlen($password) < 6) {
            $errors['password'] = 'Password minimal 6 karakter.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Password maksimal 72 karakter.';
        } else {
            $newPasswordToSave = password_hash($password, PASSWORD_DEFAULT);
        }
        $passwordValue = $password;
    }

    // Validasi nama brand & lokasi brand
    if (mb_strlen($nama_toko) > 150) {
        $errors['nama_toko'] = 'Nama brand/toko maksimal 150 karakter.';
    }
    if (mb_strlen($lokasi_toko) > 255) {
        $errors['lokasi_toko'] = 'Lokasi brand maksimal 255 karakter.';
    }

    // Validasi duplikasi nama, email, dan no_hp terhadap akun lain
    if (!$errors) {
        try {
            $cek = db()->prepare(
                'SELECT nama, email, no_hp FROM `user` WHERE (nama = ? OR email = ? OR no_hp = ?) AND id_user <> ? LIMIT 1'
            );
            $cek->execute([$nama, $email, $no_hp, $userId]);
            $duplikat = $cek->fetch();

            if ($duplikat) {
                if (mb_strtolower((string) $duplikat['nama']) === mb_strtolower($nama)) {
                    $errors['nama'] = 'Nama ini sudah digunakan akun lain.';
                }
                if ((string) $duplikat['email'] === $email) {
                    $errors['email'] = 'Email ini sudah digunakan akun lain.';
                }
                if ((string) $duplikat['no_hp'] === $no_hp) {
                    $errors['no_hp'] = 'Nomor handphone ini sudah digunakan akun lain.';
                }
            }
        } catch (PDOException $e) {
            error_log('Gagal memeriksa duplikasi profil user #' . $userId . ': ' . $e->getMessage());
            $errors['umum'] = 'Terjadi kesalahan saat memeriksa data akun. Silakan coba lagi.';
        }
    }

    // Validasi & proses upload logo brand
    $newLogoRelative = $currentLogo !== '' ? $currentLogo : null;
    $uploadedTmp     = null;
    $uploadedTarget  = null;

    if (isset($_FILES['logo_toko']) && is_array($_FILES['logo_toko'])) {
        $fileError = (int) ($_FILES['logo_toko']['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($fileError !== UPLOAD_ERR_NO_FILE) {
            if ($fileError !== UPLOAD_ERR_OK) {
                $errors['logo_toko'] = 'Gagal mengunggah logo brand. Silakan coba lagi.';
            } else {
                $tmpPath  = (string) ($_FILES['logo_toko']['tmp_name'] ?? '');
                $fileSize = (int) ($_FILES['logo_toko']['size'] ?? 0);

                if ($fileSize <= 0 || $fileSize > 2 * 1024 * 1024) {
                    $errors['logo_toko'] = 'Ukuran logo maksimal 2 MB.';
                } else {
                    $finfo    = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $finfo->file($tmpPath) ?: '';
                    $allowed  = [
                        'image/png'  => 'png',
                        'image/jpeg' => 'jpg',
                        'image/webp' => 'webp',
                    ];

                    if (!isset($allowed[$mimeType]) || @getimagesize($tmpPath) === false) {
                        $errors['logo_toko'] = 'Format logo harus berupa gambar PNG, JPG, atau WEBP.';
                    } else {
                        $uploadDir = $rootDir . '/uploads/logos';
                        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                            $errors['logo_toko'] = 'Direktori penyimpanan logo tidak dapat dibuat.';
                        } else {
                            $fileName        = sprintf('brand_%d_%s.%s', $userId, bin2hex(random_bytes(6)), $allowed[$mimeType]);
                            $uploadedTmp     = $tmpPath;
                            $uploadedTarget  = $uploadDir . '/' . $fileName;
                            $newLogoRelative = 'uploads/logos/' . $fileName;
                        }
                    }
                }
            }
        }
    }

    if (!$errors && $uploadedTmp !== null && $uploadedTarget !== null) {
        if (!move_uploaded_file($uploadedTmp, $uploadedTarget)) {
            $errors['logo_toko'] = 'Gagal menyimpan file logo ke server.';
        }
    } elseif (!$errors && $removeLogo) {
        $newLogoRelative = null;
    }

    if (!$errors) {
        try {
            $updateStmt = db()->prepare(
                'UPDATE `user`
                 SET nama = ?, email = ?, no_hp = ?, kata_sandi = ?, nama_toko = ?, logo_toko = ?, lokasi_toko = ?
                 WHERE id_user = ?'
            );
            $updateStmt->execute([
                $nama,
                $email,
                $no_hp,
                $newPasswordToSave,
                $nama_toko !== '' ? $nama_toko : null,
                $newLogoRelative,
                $lokasi_toko !== '' ? $lokasi_toko : null,
                $userId,
            ]);

            // Hapus file logo lama jika diganti atau dihapus.
            if (
                $currentLogo !== ''
                && $currentLogo !== $newLogoRelative
                && str_starts_with($currentLogo, 'uploads/logos/')
            ) {
                $oldFullPath = $rootDir . '/' . $currentLogo;
                if (is_file($oldFullPath)) {
                    @unlink($oldFullPath);
                }
            }

            auth_user(true);
            flash_set('success', 'Profil dan identitas brand berhasil disimpan.');
            redirect('profile.php');
        } catch (PDOException $e) {
            if ($uploadedTarget !== null && is_file($uploadedTarget)) {
                @unlink($uploadedTarget);
            }
            error_log('Gagal memperbarui profil user #' . $userId . ': ' . $e->getMessage());
            $errors['umum'] = 'Terjadi kesalahan saat menyimpan perubahan profil. Silakan coba lagi.';
        }
    } elseif ($uploadedTarget !== null && is_file($uploadedTarget)) {
        @unlink($uploadedTarget);
    }
}

$storeName = user_store_name($user);
$firstName = explode(' ', trim((string) $user['nama']))[0] ?: (string) $user['nama'];
$initials  = user_initials((string) $user['nama']);
$logoUrl   = user_logo_url($user);
