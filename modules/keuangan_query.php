<?php
declare(strict_types=1);

/**
 * Query data halaman Keuangan:
 * filter aktif, ringkasan kas masuk/keluar, daftar transaksi terpaginasi, dan URL navigasi.
 */

$q           = trim(get_str('q'));
$filterJenis = get_str('jenis');
if (!in_array($filterJenis, ['masuk', 'keluar'], true)) {
    $filterJenis = '';
}

$filterSumber = get_str('sumber');
if (!in_array($filterSumber, ['manual', 'otomatis'], true)) {
    $filterSumber = '';
}

$filterTanggal = trim(get_str('tanggal'));
if ($filterTanggal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterTanggal)) {
    $filterTanggal = '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !$isEditing && $filterJenis !== '') {
    $form['jenis'] = $filterJenis;
    if ($filterJenis === 'masuk') {
        $form['kategori'] = 'penjualan';
    }
}

$stats = [
    'total_item'   => 0,
    'count_masuk'  => 0,
    'count_keluar' => 0,
    'total_masuk'  => 0,
    'total_keluar' => 0,
    'bulan_masuk'  => 0,
    'bulan_keluar' => 0,
];

try {
    $statsStmt = db()->prepare(
        "SELECT
            COUNT(*) AS total_item,
            COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN 1 ELSE 0 END), 0) AS count_masuk,
            COALESCE(SUM(CASE WHEN jenis = 'keluar' THEN 1 ELSE 0 END), 0) AS count_keluar,
            COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE 0 END), 0) AS total_masuk,
            COALESCE(SUM(CASE WHEN jenis = 'keluar' THEN nominal ELSE 0 END), 0) AS total_keluar,
            COALESCE(SUM(CASE WHEN jenis = 'masuk' AND tanggal >= ? THEN nominal ELSE 0 END), 0) AS bulan_masuk,
            COALESCE(SUM(CASE WHEN jenis = 'keluar' AND tanggal >= ? THEN nominal ELSE 0 END), 0) AS bulan_keluar
         FROM transaksi
         WHERE id_user = ?"
    );
    $awalBulanIni = date('Y-m-01');
    $statsStmt->execute([$awalBulanIni, $awalBulanIni, $userId]);
    $fetchedStats = $statsStmt->fetch();
    if (is_array($fetchedStats)) {
        $stats = $fetchedStats;
    }
} catch (PDOException $e) {
    error_log('Gagal memuat ringkasan keuangan user #' . $userId . ': ' . $e->getMessage());
    $loadError = $loadError ?? 'Ringkasan keuangan gagal dimuat. Silakan muat ulang halaman.';
}

$saldoKas = (float) $stats['total_masuk'] - (float) $stats['total_keluar'];

$where  = ['t.id_user = :id_user'];
$params = [':id_user' => $userId];

if ($q !== '') {
    $where[]          = '(t.keterangan LIKE :q_ket OR t.kategori LIKE :q_kat)';
    $params[':q_ket'] = '%' . $q . '%';
    $params[':q_kat'] = '%' . $q . '%';
}

if ($filterJenis !== '') {
    $where[]          = 't.jenis = :jenis';
    $params[':jenis'] = $filterJenis;
}

if ($filterSumber !== '') {
    $where[]           = 't.sumber = :sumber';
    $params[':sumber'] = $filterSumber;
}

if ($filterTanggal !== '') {
    $where[]            = 't.tanggal = :tanggal';
    $params[':tanggal'] = $filterTanggal;
}

$whereSql = implode(' AND ', $where);

$perPage    = 12;
$page       = max(1, (int) get_str('page'));
$totalRows  = 0;
$totalPages = 1;
$rows       = [];

try {
    $countStmt = db()->prepare('SELECT COUNT(*) FROM transaksi t WHERE ' . $whereSql);
    $countStmt->execute($params);
    $totalRows  = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    $page       = min($page, $totalPages);
    $offset     = ($page - 1) * $perPage;

    $listStmt = db()->prepare(
        'SELECT t.id_transaksi, t.tanggal, t.jenis, t.kategori, t.keterangan, t.nominal, t.sumber,
                t.id_pembelian, t.id_penitipan
         FROM transaksi t
         WHERE ' . $whereSql . '
         ORDER BY t.tanggal DESC, t.id_transaksi DESC
         LIMIT :limit OFFSET :offset'
    );

    foreach ($params as $key => $value) {
        $listStmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $rows = $listStmt->fetchAll();
} catch (PDOException $e) {
    error_log('Gagal memuat daftar transaksi user #' . $userId . ': ' . $e->getMessage());
    $loadError = $loadError ?? 'Daftar transaksi gagal dimuat. Silakan muat ulang halaman.';
}

$filterParams = array_filter(
    [
        'q'       => $q,
        'jenis'   => $filterJenis,
        'sumber'  => $filterSumber,
        'tanggal' => $filterTanggal,
    ],
    static fn (string $value): bool => $value !== ''
);

$pageUrl = static function (int $targetPage) use ($filterParams): string {
    return keuangan_build_url(array_merge($filterParams, ['page' => $targetPage]));
};

$tabUrl = static function (string $jenis) use ($q, $filterSumber, $filterTanggal): string {
    return keuangan_build_url([
        'jenis'   => $jenis,
        'sumber'  => $filterSumber,
        'q'       => $q,
        'tanggal' => $filterTanggal,
    ]);
};

$startPage = max(1, $page - 2);
$endPage   = min($totalPages, $startPage + 4);
$startPage = max(1, $endPage - 4);

$storeName = user_store_name($user);
$firstName = explode(' ', trim((string) $user['nama']))[0] ?: (string) $user['nama'];
$initials  = user_initials((string) $user['nama']);
$logoUrl   = user_logo_url($user);
