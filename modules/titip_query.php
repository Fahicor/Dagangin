<?php
declare(strict_types=1);

$q            = trim(get_str('q'));
$filterStatus = get_str('status');
if (!in_array($filterStatus, ['dititip', 'diambil'], true)) {
    $filterStatus = '';
}

$filterTanggal = trim(get_str('tanggal'));
if ($filterTanggal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterTanggal)) {
    $filterTanggal = '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !$isEditing && $filterStatus !== '') {
    $form['status'] = $filterStatus;
}

$stats = [
    'total_item'          => 0,
    'total_dititip'       => 0,
    'total_diambil'       => 0,
    'nilai_dititip'       => 0,
    'nilai_diambil'       => 0,
    'bulan_ini'           => 0,
];

try {
    $statsStmt = db()->prepare(
        "SELECT
            COUNT(*) AS total_item,
            COALESCE(SUM(CASE WHEN status = 'dititip' THEN 1 ELSE 0 END), 0) AS total_dititip,
            COALESCE(SUM(CASE WHEN status = 'diambil' THEN 1 ELSE 0 END), 0) AS total_diambil,
            COALESCE(SUM(CASE WHEN status = 'dititip' THEN harga_total ELSE 0 END), 0) AS nilai_dititip,
            COALESCE(SUM(CASE WHEN status = 'diambil' THEN harga_total ELSE 0 END), 0) AS nilai_diambil,
            COALESCE(SUM(CASE WHEN tanggal >= ? THEN harga_total ELSE 0 END), 0) AS bulan_ini
         FROM penitipan
         WHERE id_user = ?"
    );
    $statsStmt->execute([date('Y-m-01'), $userId]);
    $fetchedStats = $statsStmt->fetch();
    if (is_array($fetchedStats)) {
        $stats = $fetchedStats;
    }
} catch (PDOException $e) {
    error_log('Gagal memuat statistik penitipan user #' . $userId . ': ' . $e->getMessage());
    $loadError = $loadError ?? 'Ringkasan titip jualan gagal dimuat. Silakan muat ulang halaman.';
}

$where  = ['p.id_user = :id_user'];
$params = [':id_user' => $userId];

if ($q !== '') {
    $where[]               = '(p.nama_produk LIKE :q_produk OR p.nama_lokasi LIKE :q_lokasi)';
    $params[':q_produk']   = '%' . $q . '%';
    $params[':q_lokasi']   = '%' . $q . '%';
}

if ($filterStatus !== '') {
    $where[]           = 'p.status = :status';
    $params[':status'] = $filterStatus;
}

if ($filterTanggal !== '') {
    $where[]             = 'p.tanggal = :tanggal';
    $params[':tanggal']  = $filterTanggal;
}

$whereSql = implode(' AND ', $where);

$perPage    = 10;
$page       = max(1, (int) get_str('page'));
$totalRows  = 0;
$totalPages = 1;
$rows       = [];

try {
    $countStmt = db()->prepare('SELECT COUNT(*) FROM penitipan p WHERE ' . $whereSql);
    $countStmt->execute($params);
    $totalRows  = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    $page       = min($page, $totalPages);
    $offset     = ($page - 1) * $perPage;

    $listStmt = db()->prepare(
        'SELECT p.id_penitipan, p.nama_produk, p.nama_lokasi, p.tautan_maps, p.tanggal,
                p.jumlah, p.satuan, p.status, p.harga_satuan, p.harga_total, p.tanggal_diambil
         FROM penitipan p
         WHERE ' . $whereSql . '
         ORDER BY p.tanggal DESC, p.id_penitipan DESC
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
    error_log('Gagal memuat daftar penitipan user #' . $userId . ': ' . $e->getMessage());
    $loadError = $loadError ?? 'Daftar titip jualan gagal dimuat. Silakan muat ulang halaman.';
}

$filterParams = array_filter(
    [
        'q'       => $q,
        'status'  => $filterStatus,
        'tanggal' => $filterTanggal,
    ],
    static fn (string $value): bool => $value !== ''
);

$pageUrl = static function (int $targetPage) use ($filterParams): string {
    return titip_build_url(array_merge($filterParams, ['page' => $targetPage]));
};

$tabUrl = static function (string $status) use ($q, $filterTanggal): string {
    return titip_build_url([
        'status'  => $status,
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
