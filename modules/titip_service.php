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
