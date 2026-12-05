<?php
declare(strict_types=1);

$user   = auth_user();
$userId = (int) $user['id_user'];

require_once __DIR__ . '/titip_service.php';


$errors    = [];
$loadError = null;
$products  = [];

try {
    $productStmt = db()->prepare(
        'SELECT id_produk, nama_produk FROM produk WHERE id_user = ? ORDER BY nama_produk ASC'
    );
    $productStmt->execute([$userId]);
    $products = $productStmt->fetchAll();
} catch (PDOException $e) {
    error_log('Gagal memuat produk user #' . $userId . ' di halaman titip: ' . $e->getMessage());
    $loadError = 'Daftar produk gagal dimuat. Muat ulang halaman untuk mencoba lagi.';
}

$form = [
    'id_penitipan'    => 0,
    'id_produk'       => $products ? (string) $products[0]['id_produk'] : 'new',
    'produk_baru'     => '',
    'nama_lokasi'     => '',
    'tautan_maps'     => '',
    'tanggal'         => date('Y-m-d'),
    'jumlah'          => '',
    'satuan'          => '',
    'harga_satuan'    => '',
    'status'          => 'dititip',
    'tanggal_diambil' => date('Y-m-d'),
];

/* -------------------------------------------------------------------------
 * Proses simpan / tandai diambil / hapus
 * ---------------------------------------------------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $action       = post_str('action');
    $returnParams = [
        'status'  => post_str('return_status'),
        'q'       => post_str('return_q'),
        'tanggal' => post_str('return_tanggal'),
        'page'    => (int) post_str('return_page'),
    ];
    $returnUrl = titip_build_url($returnParams);

    if ($action === 'delete') {
        $idHapus = (int) post_str('id_penitipan');

        if ($idHapus <= 0) {
            flash_set('error', 'Data penitipan yang ingin dihapus tidak ditemukan.');
            redirect($returnUrl);
        }

        try {
            $pdo = db();
            $pdo->beginTransaction();

            $ownStmt = $pdo->prepare(
                'SELECT id_penitipan FROM penitipan WHERE id_penitipan = ? AND id_user = ? LIMIT 1'
            );
            $ownStmt->execute([$idHapus, $userId]);

            if (!$ownStmt->fetch()) {
                $pdo->rollBack();
                flash_set('error', 'Data penitipan tidak ditemukan atau bukan milik akun ini.');
                redirect($returnUrl);
            }

            $deleteTx = $pdo->prepare('DELETE FROM transaksi WHERE id_penitipan = ? AND id_user = ?');
            $deleteTx->execute([$idHapus, $userId]);

            $deleteStmt = $pdo->prepare('DELETE FROM penitipan WHERE id_penitipan = ? AND id_user = ?');
            $deleteStmt->execute([$idHapus, $userId]);

            $pdo->commit();
            flash_set('success', 'Catatan titip jualan berhasil dihapus.');
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal menghapus penitipan #' . $idHapus . ' user #' . $userId . ': ' . $e->getMessage());
            flash_set('error', 'Catatan titip jualan gagal dihapus. Silakan coba lagi.');
        }

        redirect($returnUrl);
    }

    if ($action === 'mark_taken') {
        $idAmbil = (int) post_str('id_penitipan');

        if ($idAmbil <= 0) {
            flash_set('error', 'Data penitipan tidak ditemukan.');
            redirect($returnUrl);
        }

        try {
            $pdo = db();
            $pdo->beginTransaction();

            $rowStmt = $pdo->prepare(
                'SELECT id_penitipan, nama_produk, nama_lokasi, tanggal, jumlah, satuan, harga_total, status
                 FROM penitipan
                 WHERE id_penitipan = ? AND id_user = ?
                 LIMIT 1'
            );
            $rowStmt->execute([$idAmbil, $userId]);
            $row = $rowStmt->fetch();

            if (!$row) {
                $pdo->rollBack();
                flash_set('error', 'Data penitipan tidak ditemukan atau bukan milik akun ini.');
                redirect($returnUrl);
            }

            $today          = date('Y-m-d');
            $tanggalDiambil = $today >= (string) $row['tanggal'] ? $today : (string) $row['tanggal'];

            $updateStatus = $pdo->prepare(
                "UPDATE penitipan
                 SET status = 'diambil', tanggal_diambil = ?
                 WHERE id_penitipan = ? AND id_user = ?"
            );
            $updateStatus->execute([$tanggalDiambil, $idAmbil, $userId]);

            $keterangan = mb_substr(
                'Penitipan ' . $row['nama_produk'] . ' - ' . $row['nama_lokasi']
                . ' (' . titip_format_jumlah((float) $row['jumlah']) . ' ' . $row['satuan'] . ')',
                0,
                255
            );
            $nominalDb = number_format((float) $row['harga_total'], 2, '.', '');

            titip_sync_transaksi($pdo, $userId, $idAmbil, 'diambil', $tanggalDiambil, $keterangan, $nominalDb);

            $pdo->commit();
            flash_set('success', 'Status titipan diubah menjadi Diambil dan otomatis masuk ke kas.');
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal menandai diambil penitipan #' . $idAmbil . ' user #' . $userId . ': ' . $e->getMessage());
            flash_set('error', 'Status titipan gagal diperbarui. Silakan coba lagi.');
        }

        redirect($returnUrl);
    }

    $form['id_penitipan']    = (int) post_str('id_penitipan');
    $form['id_produk']       = post_str('id_produk');
    $form['produk_baru']     = trim(post_str('produk_baru'));
    $form['nama_lokasi']     = trim(post_str('nama_lokasi'));
    $form['tautan_maps']     = trim(post_str('tautan_maps'));
    $form['tanggal']         = trim(post_str('tanggal'));
    $form['jumlah']          = str_replace(',', '.', trim(post_str('jumlah')));
    $form['satuan']          = trim(post_str('satuan'));
    $form['harga_satuan']    = str_replace(',', '.', trim(post_str('harga_satuan')));
    $form['status']          = post_str('status');
    $form['tanggal_diambil'] = trim(post_str('tanggal_diambil'));

    $idProduk   = 0;
    $namaProduk = '';

    if ($form['id_produk'] === 'new' || $form['id_produk'] === '') {
        $namaProduk    = $form['produk_baru'];
        $panjangProduk = mb_strlen($namaProduk);

        if ($namaProduk === '') {
            $errors['produk'] = 'Pilih produk atau isi nama produk baru.';
        } elseif ($panjangProduk < 2 || $panjangProduk > 100) {
            $errors['produk'] = 'Nama produk baru harus terdiri dari 2 sampai 100 karakter.';
        }
    } else {
        $idProduk  = (int) $form['id_produk'];
        $produkSah = false;

        foreach ($products as $product) {
            if ((int) $product['id_produk'] === $idProduk) {
                $produkSah  = true;
                $namaProduk = (string) $product['nama_produk'];
                break;
            }
        }

        if (!$produkSah) {
            $errors['produk'] = 'Produk yang dipilih tidak valid untuk akun ini.';
        }
    }

    $lokasiLength = mb_strlen($form['nama_lokasi']);
    if ($form['nama_lokasi'] === '') {
        $errors['nama_lokasi'] = 'Nama lokasi atau mitra wajib diisi.';
    } elseif ($lokasiLength < 2 || $lokasiLength > 150) {
        $errors['nama_lokasi'] = 'Nama lokasi harus terdiri dari 2 sampai 150 karakter.';
    }

    $mapsUrlDb = null;
    if ($form['tautan_maps'] !== '') {
        if (mb_strlen($form['tautan_maps']) > 500) {
            $errors['tautan_maps'] = 'Tautan Google Maps maksimal 500 karakter.';
        } else {
            $safeMaps = titip_safe_maps_url($form['tautan_maps']);
            if ($safeMaps === null) {
                $errors['tautan_maps'] = 'Tautan Maps harus berupa URL valid (diawali http:// atau https://).';
            } else {
                $mapsUrlDb = $safeMaps;
            }
        }
    }

    $tanggalObj = DateTimeImmutable::createFromFormat('!Y-m-d', $form['tanggal']);
    if (!$tanggalObj || $tanggalObj->format('Y-m-d') !== $form['tanggal']) {
        $errors['tanggal'] = 'Tanggal titip tidak valid.';
    } elseif ($form['tanggal'] > date('Y-m-d')) {
        $errors['tanggal'] = 'Tanggal titip tidak boleh melebihi hari ini.';
    }

    $jumlah = 0.0;
    if (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/', $form['jumlah'])) {
        $errors['jumlah'] = 'Jumlah harus berupa angka positif, maksimal 2 angka desimal.';
    } else {
        $jumlah = (float) $form['jumlah'];
        if ($jumlah <= 0) {
            $errors['jumlah'] = 'Jumlah harus lebih dari 0.';
        }
    }

    $satuanLength = mb_strlen($form['satuan']);
    if ($form['satuan'] === '') {
        $errors['satuan'] = 'Satuan wajib diisi. Contoh: pcs, bungkus, pack.';
    } elseif ($satuanLength > 20) {
        $errors['satuan'] = 'Satuan maksimal 20 karakter.';
    } elseif (!preg_match('/^[\p{L}\p{N} .\/-]+$/u', $form['satuan'])) {
        $errors['satuan'] = 'Satuan hanya boleh berisi huruf, angka, spasi, titik, garis miring, dan tanda hubung.';
    }

    $hargaSatuan = 0.0;
    if (!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $form['harga_satuan'])) {
        $errors['harga_satuan'] = 'Harga satuan harus berupa angka positif, maksimal 2 angka desimal.';
    } else {
        $hargaSatuan = (float) $form['harga_satuan'];
        if ($hargaSatuan <= 0) {
            $errors['harga_satuan'] = 'Harga satuan harus lebih dari 0.';
        }
    }

    if (!in_array($form['status'], ['dititip', 'diambil'], true)) {
        $errors['status'] = 'Status harus dipilih antara Dititip atau Diambil.';
    }

    $tanggalDiambilDb = null;
    if ($form['status'] === 'diambil') {
        if ($form['tanggal_diambil'] === '') {
            $form['tanggal_diambil'] = date('Y-m-d');
        }

        $diambilObj = DateTimeImmutable::createFromFormat('!Y-m-d', $form['tanggal_diambil']);
        if (!$diambilObj || $diambilObj->format('Y-m-d') !== $form['tanggal_diambil']) {
            $errors['tanggal_diambil'] = 'Tanggal diambil tidak valid.';
        } elseif ($form['tanggal_diambil'] > date('Y-m-d')) {
            $errors['tanggal_diambil'] = 'Tanggal diambil tidak boleh melebihi hari ini.';
        } elseif (!isset($errors['tanggal']) && $form['tanggal_diambil'] < $form['tanggal']) {
            $errors['tanggal_diambil'] = 'Tanggal diambil tidak boleh lebih awal dari tanggal titip.';
        } else {
            $tanggalDiambilDb = $form['tanggal_diambil'];
        }
    }

    $hargaTotal = 0.0;
    if (!$errors) {
        $hargaTotal = round($jumlah * $hargaSatuan, 2);
        if ($hargaTotal > 9999999999999.99) {
            $errors['umum'] = 'Total penitipan terlalu besar. Periksa kembali jumlah dan harga satuan.';
        }
    }

    if (!$errors && $form['id_penitipan'] > 0) {
        try {
            $ownStmt = db()->prepare(
                'SELECT id_penitipan FROM penitipan WHERE id_penitipan = ? AND id_user = ? LIMIT 1'
            );
            $ownStmt->execute([$form['id_penitipan'], $userId]);
            if (!$ownStmt->fetch()) {
                $errors['umum'] = 'Data penitipan yang ingin diubah tidak ditemukan.';
            }
        } catch (PDOException $e) {
            error_log('Gagal memeriksa kepemilikan penitipan #' . $form['id_penitipan'] . ': ' . $e->getMessage());
            $errors['umum'] = 'Data penitipan tidak dapat diperiksa saat ini. Silakan coba lagi.';
        }
    }

    if (!$errors) {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            if ($idProduk === 0) {
                $findProduct = $pdo->prepare(
                    'SELECT id_produk, nama_produk FROM produk WHERE id_user = ? AND nama_produk = ? LIMIT 1'
                );
                $findProduct->execute([$userId, $namaProduk]);
                $existingProduct = $findProduct->fetch();

                if ($existingProduct) {
                    $idProduk   = (int) $existingProduct['id_produk'];
                    $namaProduk = (string) $existingProduct['nama_produk'];
                } else {
                    $insertProduct = $pdo->prepare('INSERT INTO produk (id_user, nama_produk) VALUES (?, ?)');
                    $insertProduct->execute([$userId, $namaProduk]);
                    $idProduk = (int) $pdo->lastInsertId();
                }
            }

            $jumlahDb   = number_format($jumlah, 2, '.', '');
            $hargaDb    = number_format($hargaSatuan, 2, '.', '');
            $totalDb    = number_format($hargaTotal, 2, '.', '');
            $keterangan = mb_substr(
                'Penitipan ' . $namaProduk . ' - ' . $form['nama_lokasi']
                . ' (' . titip_format_jumlah($jumlah) . ' ' . $form['satuan'] . ')',
                0,
                255
            );

            if ($form['id_penitipan'] > 0) {
                $updateStmt = $pdo->prepare(
                    'UPDATE penitipan
                     SET id_produk = ?, nama_produk = ?, nama_lokasi = ?, tautan_maps = ?, tanggal = ?,
                         jumlah = ?, satuan = ?, status = ?, harga_satuan = ?, harga_total = ?, tanggal_diambil = ?
                     WHERE id_penitipan = ? AND id_user = ?'
                );
                $updateStmt->execute([
                    $idProduk,
                    $namaProduk,
                    $form['nama_lokasi'],
                    $mapsUrlDb,
                    $form['tanggal'],
                    $jumlahDb,
                    $form['satuan'],
                    $form['status'],
                    $hargaDb,
                    $totalDb,
                    $tanggalDiambilDb,
                    $form['id_penitipan'],
                    $userId,
                ]);

                $idPenitipan = $form['id_penitipan'];
            } else {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO penitipan
                     (id_user, id_produk, nama_produk, nama_lokasi, tautan_maps, tanggal, jumlah, satuan, status, harga_satuan, harga_total, tanggal_diambil)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insertStmt->execute([
                    $userId,
                    $idProduk,
                    $namaProduk,
                    $form['nama_lokasi'],
                    $mapsUrlDb,
                    $form['tanggal'],
                    $jumlahDb,
                    $form['satuan'],
                    $form['status'],
                    $hargaDb,
                    $totalDb,
                    $tanggalDiambilDb,
                ]);

                $idPenitipan = (int) $pdo->lastInsertId();
            }

            $tanggalKas = $tanggalDiambilDb ?? $form['tanggal'];
            titip_sync_transaksi($pdo, $userId, $idPenitipan, $form['status'], $tanggalKas, $keterangan, $totalDb);

            $pdo->commit();

            $saveReturnParams = $returnParams;
            if (
                isset($saveReturnParams['status'])
                && $saveReturnParams['status'] !== ''
                && $saveReturnParams['status'] !== $form['status']
            ) {
                $saveReturnParams['status'] = $form['status'];
                $saveReturnParams['page']   = 1;
            }

            if ($form['id_penitipan'] > 0) {
                $msg = $form['status'] === 'diambil'
                    ? 'Catatan titip jualan diperbarui dan kas masuk otomatis disesuaikan.'
                    : 'Catatan titip jualan berhasil diperbarui.';
            } else {
                $msg = $form['status'] === 'diambil'
                    ? 'Titip jualan dicatat sebagai Diambil dan otomatis masuk ke kas.'
                    : 'Catatan titip jualan berhasil disimpan.';
            }

            flash_set('success', $msg);
            redirect(titip_build_url($saveReturnParams));
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal menyimpan penitipan user #' . $userId . ': ' . $e->getMessage());
            $errors['umum'] = 'Catatan titip jualan gagal disimpan. Periksa kembali data lalu coba lagi.';
        }
    }
} else {
    $editId = (int) get_str('edit');

    if ($editId > 0) {
        try {
            $editStmt = db()->prepare(
                'SELECT id_penitipan, id_produk, nama_lokasi, tautan_maps, tanggal, jumlah, satuan, status, harga_satuan, tanggal_diambil
                 FROM penitipan
                 WHERE id_penitipan = ? AND id_user = ?
                 LIMIT 1'
            );
            $editStmt->execute([$editId, $userId]);
            $editRow = $editStmt->fetch();

            if (!$editRow) {
                flash_set('error', 'Data titip jualan yang ingin diubah tidak ditemukan.');
                redirect('titip.php');
            }

            $form = [
                'id_penitipan'    => (int) $editRow['id_penitipan'],
                'id_produk'       => (string) $editRow['id_produk'],
                'produk_baru'     => '',
                'nama_lokasi'     => (string) $editRow['nama_lokasi'],
                'tautan_maps'     => (string) ($editRow['tautan_maps'] ?? ''),
                'tanggal'         => (string) $editRow['tanggal'],
                'jumlah'          => titip_format_input_number((string) $editRow['jumlah']),
                'satuan'          => (string) $editRow['satuan'],
                'harga_satuan'    => titip_format_input_number((string) $editRow['harga_satuan']),
                'status'          => (string) $editRow['status'],
                'tanggal_diambil' => (string) ($editRow['tanggal_diambil'] ?: date('Y-m-d')),
            ];
        } catch (PDOException $e) {
            error_log('Gagal memuat penitipan #' . $editId . ' user #' . $userId . ': ' . $e->getMessage());
            flash_set('error', 'Data titip jualan tidak dapat dimuat saat ini. Silakan coba lagi.');
            redirect('titip.php');
        }
    }
}

$isEditing      = $form['id_penitipan'] > 0;
$openTitipModal = $isEditing || ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errors));

/* -------------------------------------------------------------------------
 * Filter, statistik, dan daftar penitipan
 * ---------------------------------------------------------------------- */

$q            = trim(get_str('q'));
$filterStatus = get_str('status');
if (!in_array($filterStatus, ['dititip', 'diambil'], true)) {
    $filterStatus = '';
}

$filterTanggal = trim(get_str('tanggal'));
if ($filterTanggal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterTanggal)) {
    $filterTanggal = '';
}

require __DIR__ . '/titip_query.php';
