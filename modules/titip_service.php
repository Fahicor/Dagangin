<?php
declare(strict_types=1);

/** Format angka jumlah tanpa nol desimal yang tidak perlu. */
function titip_format_jumlah(float $value): string
{
    $formatted = number_format($value, 2, ',', '.');

    return rtrim(rtrim($formatted, '0'), ',');
}

/** Format angka desimal dari database untuk isian input type="number". */
function titip_format_input_number(string $value): string
{
    if (!str_contains($value, '.')) {
        return $value;
    }

    return rtrim(rtrim($value, '0'), '.');
}

/** Validasi skema URL Google Maps agar hanya menerima http/https. */
function titip_safe_maps_url(?string $url): ?string
{
    $trimmed = trim((string) $url);
    if ($trimmed === '' || !filter_var($trimmed, FILTER_VALIDATE_URL)) {
        return null;
    }

    $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }

    return $trimmed;
}

/** Bangun URL kembali ke titip.php dengan parameter filter yang sudah divalidasi. */
function titip_build_url(array $params): string
{
    $clean = [];

    if (isset($params['status']) && in_array($params['status'], ['dititip', 'diambil'], true)) {
        $clean['status'] = $params['status'];
    }
    if (isset($params['q']) && is_string($params['q']) && trim($params['q']) !== '') {
        $clean['q'] = trim($params['q']);
    }
    if (
        isset($params['bulan'])
        && is_string($params['bulan'])
        && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', trim($params['bulan']))
    ) {
        $clean['bulan'] = trim($params['bulan']);
    }
    if (isset($params['page']) && (int) $params['page'] > 1) {
        $clean['page'] = (int) $params['page'];
    }
    if (isset($params['edit']) && (int) $params['edit'] > 0) {
        $clean['edit'] = (int) $params['edit'];
    }

    return $clean ? 'titip.php?' . http_build_query($clean) : 'titip.php';
}

/** Sinkronkan catatan kas masuk otomatis di tabel transaksi untuk penitipan berstatus diambil. */
function titip_sync_transaksi(
    PDO $pdo,
    int $userId,
    int $idPenitipan,
    string $status,
    string $tanggalKas,
    string $keterangan,
    string $nominalDb
): void {
    if ($status !== 'diambil') {
        $deleteTx = $pdo->prepare('DELETE FROM transaksi WHERE id_penitipan = ? AND id_user = ?');
        $deleteTx->execute([$idPenitipan, $userId]);

        return;
    }

    $txCheck = $pdo->prepare(
        'SELECT id_transaksi FROM transaksi WHERE id_penitipan = ? AND id_user = ? LIMIT 1'
    );
    $txCheck->execute([$idPenitipan, $userId]);
    $existingTx = $txCheck->fetch();

    if ($existingTx) {
        $updateTx = $pdo->prepare(
            "UPDATE transaksi
             SET tanggal = ?, jenis = 'masuk', kategori = 'penitipan', keterangan = ?, nominal = ?, sumber = 'otomatis'
             WHERE id_transaksi = ? AND id_user = ?"
        );
        $updateTx->execute([
            $tanggalKas,
            $keterangan,
            $nominalDb,
            (int) $existingTx['id_transaksi'],
            $userId,
        ]);
    } else {
        $insertTx = $pdo->prepare(
            "INSERT INTO transaksi (id_user, tanggal, jenis, kategori, keterangan, nominal, sumber, id_penitipan)
             VALUES (?, ?, 'masuk', 'penitipan', ?, ?, 'otomatis', ?)"
        );
        $insertTx->execute([$userId, $tanggalKas, $keterangan, $nominalDb, $idPenitipan]);
    }
}

/** Hapus data penitipan beserta transaksi otomatis terkait. */
function titip_handle_delete(int $userId, int $idHapus, string $returnUrl): never
{
    if ($idHapus <= 0) {
        flash_set('error', 'Data penitipan yang ingin dihapus tidak ditemukan.');
        redirect($returnUrl);
    }

    try {
        $pdo = db();
        $pdo->beginTransaction();

        $ownStmt = $pdo->prepare('SELECT id_penitipan FROM penitipan WHERE id_penitipan = ? AND id_user = ? LIMIT 1');
        $ownStmt->execute([$idHapus, $userId]);
        if (!$ownStmt->fetch()) {
            $pdo->rollBack();
            flash_set('error', 'Data penitipan tidak ditemukan atau bukan milik akun ini.');
            redirect($returnUrl);
        }

        $pdo->prepare('DELETE FROM transaksi WHERE id_penitipan = ? AND id_user = ?')->execute([$idHapus, $userId]);
        $pdo->prepare('DELETE FROM penitipan WHERE id_penitipan = ? AND id_user = ?')->execute([$idHapus, $userId]);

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

/** Tandai penitipan sebagai diambil dan sinkronkan kas masuk otomatis. */
function titip_handle_mark_taken(int $userId, int $idAmbil, string $returnUrl): never
{
    if ($idAmbil <= 0) {
        flash_set('error', 'Data penitipan tidak ditemukan.');
        redirect($returnUrl);
    }

    try {
        $pdo = db();
        $pdo->beginTransaction();

        $rowStmt = $pdo->prepare(
            'SELECT id_penitipan, nama_produk, nama_lokasi, tanggal, jumlah, satuan, harga_total
             FROM penitipan WHERE id_penitipan = ? AND id_user = ? LIMIT 1'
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

        $pdo->prepare("UPDATE penitipan SET status = 'diambil', tanggal_diambil = ? WHERE id_penitipan = ? AND id_user = ?")
            ->execute([$tanggalDiambil, $idAmbil, $userId]);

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

/** Muat data penitipan untuk mode edit pada modal. */
function titip_load_edit(int $userId, int $editId): array
{
    try {
        $editStmt = db()->prepare(
            'SELECT id_penitipan, id_produk, nama_lokasi, tautan_maps, tanggal, jumlah, satuan, status, harga_satuan, tanggal_diambil
             FROM penitipan WHERE id_penitipan = ? AND id_user = ? LIMIT 1'
        );
        $editStmt->execute([$editId, $userId]);
        $editRow = $editStmt->fetch();
        if (!$editRow) {
            flash_set('error', 'Data titip jualan yang ingin diubah tidak ditemukan.');
            redirect('titip.php');
        }

        return [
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
