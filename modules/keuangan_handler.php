<?php
declare(strict_types=1);

/**
 * Handler logika halaman Keuangan:
 * helper format/URL, proses CRUD transaksi manual, filter, ringkasan kas, dan daftar transaksi.
 */

$user   = auth_user();
$userId = (int) $user['id_user'];

/** Format angka desimal dari database untuk isian input type="number". */
function keuangan_format_input_number(string $value): string
{
    if (!str_contains($value, '.')) {
        return $value;
    }

    return rtrim(rtrim($value, '0'), '.');
}

/** Label kategori yang ramah pengguna. */
function keuangan_kategori_label(string $kategori): string
{
    return match ($kategori) {
        'pembelian'            => 'Pembelian Bahan',
        'penitipan'            => 'Titip Jualan',
        'operasional'          => 'Operasional',
        'penjualan'            => 'Penjualan Langsung',
        'modal'                => 'Modal / Tambah Kas',
        'lain-lain', 'lainnya' => 'Lain-lain',
        default                => ucfirst($kategori),
    };
}

/** Bangun URL kembali ke keuangan.php dengan parameter filter yang sudah divalidasi. */
function keuangan_build_url(array $params): string
{
    $clean = [];

    if (isset($params['jenis']) && in_array($params['jenis'], ['masuk', 'keluar'], true)) {
        $clean['jenis'] = $params['jenis'];
    }
    if (isset($params['sumber']) && in_array($params['sumber'], ['manual', 'otomatis'], true)) {
        $clean['sumber'] = $params['sumber'];
    }
    if (isset($params['q']) && is_string($params['q']) && trim($params['q']) !== '') {
        $clean['q'] = trim($params['q']);
    }
    if (
        isset($params['tanggal'])
        && is_string($params['tanggal'])
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($params['tanggal']))
    ) {
        $clean['tanggal'] = trim($params['tanggal']);
    }
    if (isset($params['page']) && (int) $params['page'] > 1) {
        $clean['page'] = (int) $params['page'];
    }
    if (isset($params['edit']) && (int) $params['edit'] > 0) {
        $clean['edit'] = (int) $params['edit'];
    }

    return $clean ? 'keuangan.php?' . http_build_query($clean) : 'keuangan.php';
}

$allowedKategori = [
    'operasional' => 'Operasional',
    'penjualan'   => 'Penjualan Langsung',
    'modal'       => 'Modal / Tambah Kas',
    'lain-lain'   => 'Lain-lain',
];

$errors    = [];
$loadError = null;

$form = [
    'id_transaksi' => 0,
    'jenis'        => 'keluar',
    'kategori'     => 'operasional',
    'tanggal'      => date('Y-m-d'),
    'keterangan'   => '',
    'nominal'      => '',
];

/* -------------------------------------------------------------------------
 * Proses simpan / hapus transaksi manual
 * ---------------------------------------------------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $action       = post_str('action');
    $returnParams = [
        'jenis'   => post_str('return_jenis'),
        'sumber'  => post_str('return_sumber'),
        'q'       => post_str('return_q'),
        'tanggal' => post_str('return_tanggal'),
        'page'    => (int) post_str('return_page'),
    ];
    $returnUrl = keuangan_build_url($returnParams);

    if ($action === 'delete') {
        $idHapus = (int) post_str('id_transaksi');

        if ($idHapus <= 0) {
            flash_set('error', 'Catatan transaksi yang ingin dihapus tidak ditemukan.');
            redirect($returnUrl);
        }

        try {
            $pdo = db();

            $checkStmt = $pdo->prepare(
                'SELECT id_transaksi, sumber FROM transaksi WHERE id_transaksi = ? AND id_user = ? LIMIT 1'
            );
            $checkStmt->execute([$idHapus, $userId]);
            $txRow = $checkStmt->fetch();

            if (!$txRow) {
                flash_set('error', 'Catatan transaksi tidak ditemukan atau bukan milik akun ini.');
                redirect($returnUrl);
            }

            if ($txRow['sumber'] !== 'manual') {
                flash_set('error', 'Transaksi otomatis hanya dapat dihapus melalui halaman Pembelian atau Titip Jualan.');
                redirect($returnUrl);
            }

            $deleteStmt = $pdo->prepare(
                "DELETE FROM transaksi WHERE id_transaksi = ? AND id_user = ? AND sumber = 'manual'"
            );
            $deleteStmt->execute([$idHapus, $userId]);

            flash_set('success', 'Catatan transaksi berhasil dihapus dari buku kas.');
        } catch (PDOException $e) {
            error_log('Gagal menghapus transaksi #' . $idHapus . ' user #' . $userId . ': ' . $e->getMessage());
            flash_set('error', 'Catatan transaksi gagal dihapus. Silakan coba lagi.');
        }

        redirect($returnUrl);
    }

    $form['id_transaksi'] = (int) post_str('id_transaksi');
    $form['jenis']        = post_str('jenis');
    $form['kategori']     = post_str('kategori');
    $form['tanggal']      = trim(post_str('tanggal'));
    $form['keterangan']   = trim(post_str('keterangan'));
    $form['nominal']      = trim(post_str('nominal'));

    if (!in_array($form['jenis'], ['masuk', 'keluar'], true)) {
        $errors['jenis'] = 'Jenis transaksi harus dipilih antara Pemasukan atau Pengeluaran.';
    }

    if (!array_key_exists($form['kategori'], $allowedKategori)) {
        $errors['kategori'] = 'Kategori transaksi tidak valid.';
    }

    $tanggalObj = DateTimeImmutable::createFromFormat('!Y-m-d', $form['tanggal']);
    if (!$tanggalObj || $tanggalObj->format('Y-m-d') !== $form['tanggal']) {
        $errors['tanggal'] = 'Tanggal transaksi tidak valid.';
    } elseif ($form['tanggal'] > date('Y-m-d')) {
        $errors['tanggal'] = 'Tanggal transaksi tidak boleh melebihi hari ini.';
    }

    $ketLength = mb_strlen($form['keterangan']);
    if ($form['keterangan'] === '') {
        $errors['keterangan'] = 'Keterangan transaksi wajib diisi.';
    } elseif ($ketLength < 2 || $ketLength > 255) {
        $errors['keterangan'] = 'Keterangan harus terdiri dari 2 sampai 255 karakter.';
    }

    $nominal = parse_harga_input($form['nominal']);
    if ($nominal === null) {
        $errors['nominal'] = 'Nominal harus berupa angka positif (contoh: 15000 atau 15.000).';
    } elseif ($nominal <= 0) {
        $errors['nominal'] = 'Nominal harus lebih dari 0.';
    } elseif ($nominal > 9999999999999.99) {
        $errors['nominal'] = 'Nominal terlalu besar.';
    } else {
        $form['nominal'] = keuangan_format_input_number(number_format($nominal, 2, '.', ''));
    }

    if (!$errors && $form['id_transaksi'] > 0) {
        try {
            $ownStmt = db()->prepare(
                'SELECT id_transaksi, sumber FROM transaksi WHERE id_transaksi = ? AND id_user = ? LIMIT 1'
            );
            $ownStmt->execute([$form['id_transaksi'], $userId]);
            $existingTx = $ownStmt->fetch();

            if (!$existingTx) {
                $errors['umum'] = 'Data transaksi yang ingin diubah tidak ditemukan.';
            } elseif ($existingTx['sumber'] !== 'manual') {
                $errors['umum'] = 'Transaksi otomatis hanya dapat diubah dari halaman Pembelian atau Titip Jualan.';
            }
        } catch (PDOException $e) {
            error_log('Gagal memeriksa kepemilikan transaksi #' . $form['id_transaksi'] . ': ' . $e->getMessage());
            $errors['umum'] = 'Data transaksi tidak dapat diperiksa saat ini. Silakan coba lagi.';
        }
    }

    if (!$errors) {
        try {
            $pdo       = db();
            $nominalDb = number_format($nominal, 2, '.', '');

            if ($form['id_transaksi'] > 0) {
                $updateStmt = $pdo->prepare(
                    "UPDATE transaksi
                     SET tanggal = ?, jenis = ?, kategori = ?, keterangan = ?, nominal = ?
                     WHERE id_transaksi = ? AND id_user = ? AND sumber = 'manual'"
                );
                $updateStmt->execute([
                    $form['tanggal'],
                    $form['jenis'],
                    $form['kategori'],
                    $form['keterangan'],
                    $nominalDb,
                    $form['id_transaksi'],
                    $userId,
                ]);
            } else {
                $insertStmt = $pdo->prepare(
                    "INSERT INTO transaksi (id_user, tanggal, jenis, kategori, keterangan, nominal, sumber, id_pembelian, id_penitipan)
                     VALUES (?, ?, ?, ?, ?, ?, 'manual', NULL, NULL)"
                );
                $insertStmt->execute([
                    $userId,
                    $form['tanggal'],
                    $form['jenis'],
                    $form['kategori'],
                    $form['keterangan'],
                    $nominalDb,
                ]);
            }

            $saveReturnParams = $returnParams;
            if (
                isset($saveReturnParams['jenis'])
                && $saveReturnParams['jenis'] !== ''
                && $saveReturnParams['jenis'] !== $form['jenis']
            ) {
                $saveReturnParams['jenis'] = $form['jenis'];
                $saveReturnParams['page']  = 1;
            }

            flash_set(
                'success',
                $form['id_transaksi'] > 0
                    ? 'Catatan transaksi berhasil diperbarui.'
                    : 'Transaksi berhasil dicatat ke buku kas.'
            );
            redirect(keuangan_build_url($saveReturnParams));
        } catch (PDOException $e) {
            error_log('Gagal menyimpan transaksi user #' . $userId . ': ' . $e->getMessage());
            $errors['umum'] = 'Transaksi gagal disimpan. Periksa kembali data lalu coba lagi.';
        }
    }
} else {
    $editId = (int) get_str('edit');

    if ($editId > 0) {
        try {
            $editStmt = db()->prepare(
                'SELECT id_transaksi, tanggal, jenis, kategori, keterangan, nominal, sumber
                 FROM transaksi
                 WHERE id_transaksi = ? AND id_user = ?
                 LIMIT 1'
            );
            $editStmt->execute([$editId, $userId]);
            $editRow = $editStmt->fetch();

            if (!$editRow) {
                flash_set('error', 'Catatan transaksi yang ingin diubah tidak ditemukan.');
                redirect('keuangan.php');
            }

            if ($editRow['sumber'] !== 'manual') {
                flash_set('error', 'Transaksi otomatis hanya dapat diubah melalui halaman sumbernya.');
                redirect('keuangan.php');
            }

            $kategoriEdit = (string) $editRow['kategori'];
            if (!array_key_exists($kategoriEdit, $allowedKategori)) {
                $kategoriEdit = 'lain-lain';
            }

            $form = [
                'id_transaksi' => (int) $editRow['id_transaksi'],
                'jenis'        => (string) $editRow['jenis'],
                'kategori'     => $kategoriEdit,
                'tanggal'      => (string) $editRow['tanggal'],
                'keterangan'   => (string) $editRow['keterangan'],
                'nominal'      => keuangan_format_input_number((string) $editRow['nominal']),
            ];
        } catch (PDOException $e) {
            error_log('Gagal memuat transaksi #' . $editId . ' user #' . $userId . ': ' . $e->getMessage());
            flash_set('error', 'Catatan transaksi tidak dapat dimuat saat ini. Silakan coba lagi.');
            redirect('keuangan.php');
        }
    }
}

$isEditing         = $form['id_transaksi'] > 0;
$openKeuanganModal = $isEditing || ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errors));

require __DIR__ . '/keuangan_query.php';
