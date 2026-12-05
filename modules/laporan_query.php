<?php
declare(strict_types=1);

/**
 * Filter dan query PDO untuk halaman Laporan Jualan.
 * Tiga jenis laporan: bahan (tabel pembelian), titip (tabel penitipan), keuangan (tabel transaksi).
 * Seluruh query memakai prepared statement dan selalu dibatasi pada id_user pemilik.
 */

const LAPORAN_JENIS = [
    'bahan'    => ['judul' => 'Laporan Bahan & Perlengkapan', 'tombol' => 'Bahan & Perlengkapan', 'slug' => 'bahan-perlengkapan'],
    'titip'    => ['judul' => 'Laporan Titip Jualan',         'tombol' => 'Titip Jualan',         'slug' => 'titip-jualan'],
    'keuangan' => ['judul' => 'Laporan Keuangan',             'tombol' => 'Keuangan',             'slug' => 'keuangan'],
];

/** Batas baris rincian agar PDF tetap ringan; ringkasan selalu dihitung dari seluruh data. */
const LAPORAN_MAX_BARIS = 2000;

function laporan_tanggal_valid(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $value);

    return $date !== false && $date->format('Y-m-d') === $value;
}

/**
 * Baca dan bersihkan filter dari $_POST / $_GET sesuai jenis laporan.
 *
 * @return array{filter: array<string, mixed>, errors: list<string>}
 */
function laporan_baca_filter(string $jenis, array $src): array
{
    $str = static function (string $key) use ($src): string {
        $value = $src[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    };
    $pilih = static fn(string $value, array $allowed): string => in_array($value, $allowed, true) ? $value : '';

    $filter = ['dari' => $str('dari'), 'sampai' => $str('sampai')];
    $errors = [];

    foreach (['dari' => 'Tanggal awal', 'sampai' => 'Tanggal akhir'] as $key => $label) {
        if ($filter[$key] !== '' && !laporan_tanggal_valid($filter[$key])) {
            $errors[]     = $label . ' tidak valid.';
            $filter[$key] = '';
        }
    }

    if ($filter['dari'] !== '' && $filter['sampai'] !== '' && $filter['dari'] > $filter['sampai']) {
        $errors[] = 'Tanggal awal tidak boleh melebihi tanggal akhir.';
    }

    $teks = static fn(string $key, int $max): string => mb_substr($str($key), 0, $max);

    if ($jenis === 'bahan') {
        $filter['tipe']   = $pilih($str('tipe'), ['bahan', 'perlengkapan']);
        $filter['produk'] = max(0, (int) $str('produk'));
        $filter['q']      = $teks('q', 100);
    } elseif ($jenis === 'titip') {
        $filter['status'] = $pilih($str('status'), ['dititip', 'diambil']);
        $filter['produk'] = max(0, (int) $str('produk'));
        $filter['lokasi'] = $teks('lokasi', 150);
    } elseif ($jenis === 'keuangan') {
        $filter['tipe']     = $pilih($str('tipe'), ['masuk', 'keluar']);
        $filter['sumber']   = $pilih($str('sumber'), ['manual', 'otomatis']);
        $filter['kategori'] = $teks('kategori', 100);
    }

    return ['filter' => $filter, 'errors' => $errors];
}

/** Query string GET dari filter aktif (nilai kosong dibuang) untuk tautan PRG. */
function laporan_query_string(string $jenis, array $filter, bool $lihat): string
{
    $params = ['jenis' => $jenis] + $filter;
    if ($lihat) {
        $params['lihat'] = 1;
    }

    return http_build_query(array_filter($params, static fn($v): bool => $v !== '' && $v !== 0));
}

/** Daftar produk milik pengguna untuk dropdown filter. */
function laporan_daftar_produk(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT id_produk, nama_produk FROM produk WHERE id_user = ? ORDER BY nama_produk ASC');
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function laporan_nama_produk(PDO $pdo, int $userId, int $idProduk): string
{
    if ($idProduk <= 0) {
        return 'Semua produk';
    }
    $stmt = $pdo->prepare('SELECT nama_produk FROM produk WHERE id_produk = ? AND id_user = ? LIMIT 1');
    $stmt->execute([$idProduk, $userId]);
    $nama = $stmt->fetchColumn();

    return is_string($nama) && $nama !== '' ? $nama : 'Semua produk';
}

function laporan_periode(array $filter): string
{
    $dari   = (string) ($filter['dari'] ?? '');
    $sampai = (string) ($filter['sampai'] ?? '');

    return match (true) {
        $dari !== '' && $sampai !== '' => tanggal_indonesia($dari) . ' s/d ' . tanggal_indonesia($sampai),
        $dari !== ''                   => 'Mulai ' . tanggal_indonesia($dari),
        $sampai !== ''                 => 'Sampai dengan ' . tanggal_indonesia($sampai),
        default                        => 'Semua tanggal',
    };
}

/** Susun klausa WHERE + parameter. Alias tabel: p (pembelian/penitipan) atau t (transaksi). */
function laporan_bangun_where(string $jenis, int $userId, array $f): array
{
    $a      = $jenis === 'keuangan' ? 't' : 'p';
    $where  = [$a . '.id_user = :id_user'];
    $params = [':id_user' => $userId];
    $like   = static fn(string $s): string => '%' . addcslashes($s, '%_\\') . '%';

    if (($f['dari'] ?? '') !== '') {
        $where[]         = $a . '.tanggal >= :dari';
        $params[':dari'] = $f['dari'];
    }
    if (($f['sampai'] ?? '') !== '') {
        $where[]           = $a . '.tanggal <= :sampai';
        $params[':sampai'] = $f['sampai'];
    }

    if ($jenis === 'bahan') {
        if ($f['tipe'] !== '') {
            $where[]         = 'p.jenis = :tipe';
            $params[':tipe'] = $f['tipe'];
        }
        if ($f['produk'] > 0) {
            $where[]           = 'p.id_produk = :produk';
            $params[':produk'] = $f['produk'];
        }
        if ($f['q'] !== '') {
            $where[]       = 'p.nama_barang LIKE :q';
            $params[':q']  = $like($f['q']);
        }
    } elseif ($jenis === 'titip') {
        if ($f['status'] !== '') {
            $where[]           = 'p.status = :status';
            $params[':status'] = $f['status'];
        }
        if ($f['produk'] > 0) {
            $where[]           = 'p.id_produk = :produk';
            $params[':produk'] = $f['produk'];
        }
        if ($f['lokasi'] !== '') {
            $where[]           = 'p.nama_lokasi LIKE :lokasi';
            $params[':lokasi'] = $like($f['lokasi']);
        }
    } else {
        if ($f['tipe'] !== '') {
            $where[]         = 't.jenis = :tipe';
            $params[':tipe'] = $f['tipe'];
        }
        if ($f['sumber'] !== '') {
            $where[]           = 't.sumber = :sumber';
            $params[':sumber'] = $f['sumber'];
        }
        if ($f['kategori'] !== '') {
            $where[]          = '(t.kategori LIKE :kat OR t.keterangan LIKE :ket)';
            $params[':kat']   = $like($f['kategori']);
            $params[':ket']   = $like($f['kategori']);
        }
    }

    return [implode(' AND ', $where), $params];
}

/**
 * Ambil data nyata, ringkasan, label filter, dan keterangan singkat.
 *
 * @return array{rows: list<array>, jumlah: int, terpotong: bool, ringkasan: list<array{0:string,1:string}>,
 *               filter: list<array{0:string,1:string}>, periode: string, keterangan: string, ringkas: string}
 */
function laporan_ambil(PDO $pdo, int $userId, string $jenis, array $f): array
{
    [$whereSql, $params] = laporan_bangun_where($jenis, $userId, $f);
    $batas = LAPORAN_MAX_BARIS + 1;
    $periode = laporan_periode($f);
    $dalamPeriode = $periode === 'Semua tanggal' ? 'seluruh periode' : 'periode ' . $periode;

    if ($jenis === 'bahan') {
        $sumSql = "SELECT COUNT(*) AS jumlah, COALESCE(SUM(p.harga_total),0) AS total,
                COALESCE(SUM(CASE WHEN p.jenis='bahan' THEN p.harga_total ELSE 0 END),0) AS nilai_a,
                COALESCE(SUM(CASE WHEN p.jenis='perlengkapan' THEN p.harga_total ELSE 0 END),0) AS nilai_b,
                COALESCE(SUM(p.jenis='bahan'),0) AS n_a, COALESCE(SUM(p.jenis='perlengkapan'),0) AS n_b
            FROM pembelian p WHERE $whereSql";
        $rowSql = "SELECT p.tanggal, p.nama_barang, pr.nama_produk, p.jenis, p.jumlah, p.satuan, p.harga_satuan, p.harga_total
            FROM pembelian p LEFT JOIN produk pr ON pr.id_produk = p.id_produk
            WHERE $whereSql ORDER BY p.tanggal DESC, p.id_pembelian DESC LIMIT $batas";
    } elseif ($jenis === 'titip') {
        $sumSql = "SELECT COUNT(*) AS jumlah, COALESCE(SUM(p.harga_total),0) AS total,
                COALESCE(SUM(CASE WHEN p.status='dititip' THEN p.harga_total ELSE 0 END),0) AS nilai_a,
                COALESCE(SUM(CASE WHEN p.status='diambil' THEN p.harga_total ELSE 0 END),0) AS nilai_b,
                COALESCE(SUM(p.status='dititip'),0) AS n_a, COALESCE(SUM(p.status='diambil'),0) AS n_b
            FROM penitipan p WHERE $whereSql";
        $rowSql = "SELECT p.tanggal, p.nama_produk, p.nama_lokasi, p.status, p.jumlah, p.satuan, p.harga_satuan, p.harga_total
            FROM penitipan p WHERE $whereSql ORDER BY p.tanggal DESC, p.id_penitipan DESC LIMIT $batas";
    } else {
        $sumSql = "SELECT COUNT(*) AS jumlah, COALESCE(SUM(t.nominal),0) AS total,
                COALESCE(SUM(CASE WHEN t.jenis='masuk' THEN t.nominal ELSE 0 END),0) AS nilai_a,
                COALESCE(SUM(CASE WHEN t.jenis='keluar' THEN t.nominal ELSE 0 END),0) AS nilai_b,
                COALESCE(SUM(t.jenis='masuk'),0) AS n_a, COALESCE(SUM(t.jenis='keluar'),0) AS n_b
            FROM transaksi t WHERE $whereSql";
        $rowSql = "SELECT t.tanggal, t.jenis, t.kategori, t.keterangan, t.sumber, t.nominal
            FROM transaksi t WHERE $whereSql ORDER BY t.tanggal DESC, t.id_transaksi DESC LIMIT $batas";
    }

    $stmt = $pdo->prepare($sumSql);
    $stmt->execute($params);
    $s = $stmt->fetch() ?: [];
    $jumlah  = (int) ($s['jumlah'] ?? 0);
    $total   = (float) ($s['total'] ?? 0);
    $nilaiA  = (float) ($s['nilai_a'] ?? 0);
    $nilaiB  = (float) ($s['nilai_b'] ?? 0);
    $nA      = (int) ($s['n_a'] ?? 0);
    $nB      = (int) ($s['n_b'] ?? 0);

    $stmt = $pdo->prepare($rowSql);
    $stmt->execute($params);
    $rows      = $stmt->fetchAll();
    $terpotong = count($rows) > LAPORAN_MAX_BARIS;
    if ($terpotong) {
        $rows = array_slice($rows, 0, LAPORAN_MAX_BARIS);
    }

    $semua = static fn(string $v, array $map): string => $v === '' ? 'Semua' : ($map[$v] ?? $v);
    $kosong = static fn(string $v): string => $v === '' ? '-' : $v;

    if ($jenis === 'bahan') {
        $filterLabel = [
            ['Jenis', $semua($f['tipe'], ['bahan' => 'Bahan', 'perlengkapan' => 'Perlengkapan'])],
            ['Produk', laporan_nama_produk($pdo, $userId, (int) $f['produk'])],
            ['Kata kunci barang', $kosong($f['q'])],
        ];
        $ringkasan = [
            ['Jumlah catatan', $jumlah . ' catatan'],
            ['Total belanja', rupiah($total)],
            ['Belanja bahan', rupiah($nilaiA) . ' (' . $nA . ' catatan)'],
            ['Belanja perlengkapan', rupiah($nilaiB) . ' (' . $nB . ' catatan)'],
        ];
        $keterangan = "Ditemukan $jumlah catatan pembelian bahan & perlengkapan pada $dalamPeriode, dengan total belanja " . rupiah($total) . '.';
        $ringkas    = "$jumlah catatan, total belanja " . rupiah($total);
    } elseif ($jenis === 'titip') {
        $filterLabel = [
            ['Status', $semua($f['status'], ['dititip' => 'Dititip', 'diambil' => 'Diambil'])],
            ['Produk', laporan_nama_produk($pdo, $userId, (int) $f['produk'])],
            ['Lokasi / mitra', $kosong($f['lokasi'])],
        ];
        $ringkasan = [
            ['Jumlah catatan', $jumlah . ' catatan'],
            ['Total nilai titipan', rupiah($total)],
            ['Masih dititip', rupiah($nilaiA) . ' (' . $nA . ' catatan)'],
            ['Sudah diambil', rupiah($nilaiB) . ' (' . $nB . ' catatan)'],
        ];
        $keterangan = "Ditemukan $jumlah catatan titip jualan pada $dalamPeriode: $nA masih dititip dan $nB sudah diambil, dengan total nilai " . rupiah($total) . '.';
        $ringkas    = "$jumlah catatan, total nilai " . rupiah($total);
    } else {
        $saldo = $nilaiA - $nilaiB;
        $filterLabel = [
            ['Jenis transaksi', $semua($f['tipe'], ['masuk' => 'Pemasukan', 'keluar' => 'Pengeluaran'])],
            ['Sumber', $semua($f['sumber'], ['manual' => 'Manual', 'otomatis' => 'Otomatis'])],
            ['Kategori / keterangan', $kosong($f['kategori'])],
        ];
        $ringkasan = [
            ['Jumlah transaksi', $jumlah . ' transaksi'],
            ['Total pemasukan', rupiah($nilaiA) . ' (' . $nA . ' transaksi)'],
            ['Total pengeluaran', rupiah($nilaiB) . ' (' . $nB . ' transaksi)'],
            ['Saldo', ($saldo < 0 ? '-' : '') . rupiah(abs($saldo))],
        ];
        $keterangan = "Ditemukan $jumlah transaksi pada $dalamPeriode: pemasukan " . rupiah($nilaiA) . ', pengeluaran ' . rupiah($nilaiB)
            . ', saldo ' . ($saldo < 0 ? '-' : '') . rupiah(abs($saldo)) . '.';
        $ringkas = "$jumlah transaksi, saldo " . ($saldo < 0 ? '-' : '') . rupiah(abs($saldo));
    }

    return [
        'rows'       => $rows,
        'jumlah'     => $jumlah,
        'terpotong'  => $terpotong,
        'ringkasan'  => $ringkasan,
        'filter'     => $filterLabel,
        'periode'    => $periode,
        'keterangan' => $keterangan,
        'ringkas'    => $ringkas,
    ];
}
