<?php
declare(strict_types=1);

/**
 * Query data halaman Bahan & Perlengkapan:
 * daftar produk, statistik pembelian, data mode edit, dan daftar pembelian terpaginasi.
 */

$produkList = [];
$rows       = [];
$totalRows  = 0;
$perPage    = 10;
$totalPages = 1;
$startPage  = 1;
$endPage    = 1;
$stats      = ['bulan_ini' => 0.0, 'total_belanja' => 0.0, 'total_bahan' => 0, 'total_perlengkapan' => 0, 'total_item' => 0];

try {
    $stmtProduk = $pdo->prepare(
        'SELECT p.id_produk, p.nama_produk, COUNT(pb.id_pembelian) AS jumlah_item
         FROM produk p
         LEFT JOIN pembelian pb ON pb.id_produk = p.id_produk AND pb.id_user = p.id_user
         WHERE p.id_user = ?
         GROUP BY p.id_produk, p.nama_produk
         ORDER BY p.nama_produk ASC'
    );
    $stmtProduk->execute([$userId]);
    $produkList = $stmtProduk->fetchAll();

    $stmtStats = $pdo->prepare(
        "SELECT COALESCE(SUM(CASE WHEN DATE_FORMAT(tanggal, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') THEN harga_total ELSE 0 END), 0) AS bulan_ini,
                COALESCE(SUM(harga_total), 0) AS total_belanja,
                SUM(CASE WHEN jenis = 'bahan' THEN 1 ELSE 0 END) AS total_bahan,
                SUM(CASE WHEN jenis = 'perlengkapan' THEN 1 ELSE 0 END) AS total_perlengkapan,
                COUNT(*) AS total_item
         FROM pembelian
         WHERE id_user = ?"
    );
    $stmtStats->execute([$userId]);
    if ($statRow = $stmtStats->fetch()) {
        $stats = [
            'bulan_ini'          => (float) $statRow['bulan_ini'],
            'total_belanja'      => (float) $statRow['total_belanja'],
            'total_bahan'        => (int) $statRow['total_bahan'],
            'total_perlengkapan' => (int) $statRow['total_perlengkapan'],
            'total_item'         => (int) $statRow['total_item'],
        ];
    }

    $editId = (int) ($_GET['edit'] ?? 0);
    if ($editId > 0 && $activeModal === '') {
        $stmtEdit = $pdo->prepare(
            'SELECT id_pembelian, id_produk, tanggal, nama_barang, jenis, jumlah, satuan, harga_satuan, harga_total
             FROM pembelian
             WHERE id_pembelian = ? AND id_user = ?
             LIMIT 1'
        );
        $stmtEdit->execute([$editId, $userId]);
        if ($editRow = $stmtEdit->fetch()) {
            $activeModal   = 'pembelian';
            $formPembelian = [
                'id_pembelian' => (int) $editRow['id_pembelian'],
                'id_produk'    => (int) $editRow['id_produk'],
                'produk_baru'  => '',
                'nama_barang'  => (string) $editRow['nama_barang'],
                'jenis'        => (string) $editRow['jenis'],
                'tanggal'      => (string) $editRow['tanggal'],
                'jumlah'       => rtrim(rtrim((string) $editRow['jumlah'], '0'), '.'),
                'satuan'       => (string) $editRow['satuan'],
                'harga_satuan' => rtrim(rtrim((string) $editRow['harga_satuan'], '0'), '.'),
                'harga_total'  => rtrim(rtrim((string) $editRow['harga_total'], '0'), '.'),
            ];
        }
    }

    $editProdukId = (int) ($_GET['edit_produk'] ?? 0);
    if ($editProdukId > 0 && $activeModal === '') {
        $stmtEditP = $pdo->prepare('SELECT id_produk, nama_produk FROM produk WHERE id_produk = ? AND id_user = ? LIMIT 1');
        $stmtEditP->execute([$editProdukId, $userId]);
        if ($editPRow = $stmtEditP->fetch()) {
            $activeModal = 'produk';
            $formProduk  = [
                'id_produk'   => (int) $editPRow['id_produk'],
                'nama_produk' => (string) $editPRow['nama_produk'],
            ];
        }
    }

    $where  = ['pb.id_user = ?'];
    $params = [$userId];
    if ($filterJenis !== '') {
        $where[]  = 'pb.jenis = ?';
        $params[] = $filterJenis;
    }
    if ($q !== '') {
        $where[]  = '(pb.nama_barang LIKE ? OR p.nama_produk LIKE ?)';
        $like     = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if ($filterTanggal !== '') {
        $where[]  = 'pb.tanggal = ?';
        $params[] = $filterTanggal;
    }
    $whereSql = implode(' AND ', $where);

    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM pembelian pb LEFT JOIN produk p ON p.id_produk = pb.id_produk WHERE $whereSql");
    $stmtCount->execute($params);
    $totalRows  = (int) $stmtCount->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    $page       = min($page, $totalPages);
    $offset     = ($page - 1) * $perPage;
    $startPage  = max(1, $page - 2);
    $endPage    = min($totalPages, $page + 2);

    $stmtList = $pdo->prepare(
        "SELECT pb.id_pembelian, pb.id_produk, pb.tanggal, pb.nama_barang, pb.jenis, pb.jumlah, pb.satuan, pb.harga_satuan, pb.harga_total, p.nama_produk
         FROM pembelian pb
         LEFT JOIN produk p ON p.id_produk = pb.id_produk
         WHERE $whereSql
         ORDER BY pb.tanggal DESC, pb.id_pembelian DESC
         LIMIT $perPage OFFSET $offset"
    );
    $stmtList->execute($params);
    $rows = $stmtList->fetchAll();
} catch (PDOException $e) {
    error_log('Gagal memuat data bahan & perlengkapan: ' . $e->getMessage());
    $loadError = 'Terjadi gangguan saat memuat data pembelian. Silakan coba beberapa saat lagi.';
}

$tabUrl     = static fn(string $jenis): string => bahan_build_url(['jenis' => $jenis, 'q' => $q, 'tanggal' => $filterTanggal]);
$pageUrl    = static fn(int $targetPage): string => bahan_build_url(array_merge($filterParams, ['page' => $targetPage]));
$iconEdit   = '<img src="assets/img/icons/edit.png" alt="Edit" width="16" height="16">';
$iconDelete = '<img src="assets/img/icons/hapus.png" alt="Hapus" width="16" height="16">';
