<?php
declare(strict_types=1);

/**
 * Handler logika halaman Bahan & Perlengkapan:
 * helper URL/format, inisialisasi filter, serta aksi CRUD pembelian dan produk.
 */

$user   = auth_user();
$userId = (int) $user['id_user'];
$pdo    = db();

/** Bangun URL bahan.php sambil mempertahankan filter aktif. */
function bahan_build_url(array $params): string
{
    $filtered = array_filter($params, static fn($v): bool => $v !== null && $v !== '' && $v !== 0);

    return $filtered ? 'bahan.php?' . http_build_query($filtered) : 'bahan.php';
}

/** Format jumlah desimal agar angka bulat tidak menampilkan .00. */
function bahan_format_jumlah(float $jumlah): string
{
    if (abs($jumlah - round($jumlah)) < 0.00001) {
        return number_format($jumlah, 0, ',', '.');
    }

    return rtrim(rtrim(number_format($jumlah, 2, ',', '.'), '0'), ',');
}

/** Render hidden inputs untuk mempertahankan filter saat POST. */
function bahan_return_fields(string $jenis, string $q, string $tanggal, int $page): string
{
    return '<input type="hidden" name="return_jenis" value="' . e($jenis) . '">'
        . '<input type="hidden" name="return_q" value="' . e($q) . '">'
        . '<input type="hidden" name="return_tanggal" value="' . e($tanggal) . '">'
        . '<input type="hidden" name="return_page" value="' . $page . '">';
}

$errors      = [];
$loadError   = null;
$activeModal = '';

$filterJenis   = in_array($_GET['jenis'] ?? '', ['bahan', 'perlengkapan'], true) ? (string) $_GET['jenis'] : '';
$q             = trim((string) ($_GET['q'] ?? ''));
$filterTanggal = trim((string) ($_GET['tanggal'] ?? ''));
if ($filterTanggal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterTanggal)) {
    $filterTanggal = '';
}
$page         = max(1, (int) ($_GET['page'] ?? 1));
$filterParams = ['jenis' => $filterJenis, 'q' => $q, 'tanggal' => $filterTanggal];

$formPembelian = [
    'id_pembelian' => 0,
    'id_produk'    => 0,
    'produk_baru'  => '',
    'nama_barang'  => '',
    'jenis'        => 'bahan',
    'tanggal'      => date('Y-m-d'),
    'jumlah'       => '',
    'satuan'       => '',
    'harga_satuan' => '',
    'harga_total'  => '',
];
$formProduk = ['id_produk' => 0, 'nama_produk' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action       = (string) ($_POST['action'] ?? '');
    $returnParams = [
        'jenis'   => (string) ($_POST['return_jenis'] ?? $filterJenis),
        'q'       => trim((string) ($_POST['return_q'] ?? $q)),
        'tanggal' => trim((string) ($_POST['return_tanggal'] ?? $filterTanggal)),
        'page'    => max(1, (int) ($_POST['return_page'] ?? $page)),
    ];

    if ($action === 'save_pembelian') {
        $activeModal  = 'pembelian';
        $idPembelian  = (int) ($_POST['id_pembelian'] ?? 0);
        $idProdukPost = (string) ($_POST['id_produk'] ?? '');
        $produkBaru   = trim((string) ($_POST['produk_baru'] ?? ''));
        $namaBarang   = trim((string) ($_POST['nama_barang'] ?? ''));
        $jenis        = (string) ($_POST['jenis'] ?? 'bahan');
        $tanggal      = trim((string) ($_POST['tanggal'] ?? ''));
        $jumlahRaw    = str_replace(',', '.', trim((string) ($_POST['jumlah'] ?? '')));
        $satuan       = trim((string) ($_POST['satuan'] ?? 'pcs'));
        $hargaParsed  = parse_harga_input((string) ($_POST['harga_satuan'] ?? ''));
        $totalParsed  = parse_harga_input((string) ($_POST['harga_total'] ?? ''));

        $formPembelian = [
            'id_pembelian' => $idPembelian,
            'id_produk'    => $idProdukPost === 'new' ? 'new' : (int) $idProdukPost,
            'produk_baru'  => $idProdukPost === 'new' ? $produkBaru : '',
            'nama_barang'  => $namaBarang,
            'jenis'        => $jenis,
            'tanggal'      => $tanggal,
            'jumlah'       => (string) ($_POST['jumlah'] ?? ''),
            'satuan'       => $satuan,
            'harga_satuan' => (string) ($_POST['harga_satuan'] ?? ''),
            'harga_total'  => (string) ($_POST['harga_total'] ?? ''),
        ];

        if ($idProdukPost === 'new' && ($produkBaru === '' || mb_strlen($produkBaru) > 100)) {
            $errors[] = 'Nama produk baru wajib diisi (maksimal 100 karakter).';
        } elseif ($idProdukPost !== 'new' && (int) $idProdukPost <= 0) {
            $errors[] = 'Pilih produk terkait atau buat produk baru.';
        }
        if ($namaBarang === '' || mb_strlen($namaBarang) > 100) {
            $errors[] = 'Nama barang wajib diisi (maksimal 100 karakter).';
        }
        if (!in_array($jenis, ['bahan', 'perlengkapan'], true)) {
            $errors[] = 'Jenis pembelian tidak valid.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $errors[] = 'Tanggal pembelian tidak valid.';
        }
        $jumlah = is_numeric($jumlahRaw) ? (float) $jumlahRaw : 0.0;
        if ($jumlah <= 0) {
            $errors[] = 'Jumlah pembelian harus lebih dari 0.';
        }
        if ($satuan === '' || mb_strlen($satuan) > 20) {
            $errors[] = 'Satuan wajib diisi (maksimal 20 karakter).';
        }
        $hargaSatuan  = $hargaParsed !== null ? $hargaParsed : -1.0;
        $hargaTotalIn = $totalParsed !== null ? $totalParsed : -1.0;
        if ($hargaSatuan < 0 && $hargaTotalIn >= 0 && $jumlah > 0) {
            $hargaSatuan = round($hargaTotalIn / $jumlah, 2);
        }
        if ($hargaSatuan < 0) {
            $errors[] = 'Harga satuan / total wajib diisi salah satunya';
        }

        if (!$errors) {
            $hargaTotal = ($hargaTotalIn >= 0 && abs(($jumlah * $hargaSatuan) - $hargaTotalIn) <= 1.0)
                ? round($hargaTotalIn, 2)
                : round($jumlah * $hargaSatuan, 2);
            try {
                $pdo->beginTransaction();
                if ($idProdukPost === 'new') {
                    $cek = $pdo->prepare('SELECT id_produk FROM produk WHERE id_user = ? AND nama_produk = ? LIMIT 1');
                    $cek->execute([$userId, $produkBaru]);
                    $found = $cek->fetch();
                    if ($found) {
                        $idProdukFinal = (int) $found['id_produk'];
                    } else {
                        $pdo->prepare('INSERT INTO produk (id_user, nama_produk) VALUES (?, ?)')->execute([$userId, $produkBaru]);
                        $idProdukFinal = (int) $pdo->lastInsertId();
                    }
                } else {
                    $idProdukFinal = (int) $idProdukPost;
                    $cek = $pdo->prepare('SELECT id_produk FROM produk WHERE id_produk = ? AND id_user = ? LIMIT 1');
                    $cek->execute([$idProdukFinal, $userId]);
                    if (!$cek->fetch()) {
                        throw new RuntimeException('Produk terkait tidak ditemukan.');
                    }
                }

                $ketKas = mb_substr('Pembelian ' . ($jenis === 'perlengkapan' ? 'perlengkapan' : 'bahan') . ': ' . $namaBarang, 0, 255);
                if ($idPembelian > 0) {
                    $pdo->prepare(
                        'UPDATE pembelian
                         SET id_produk = ?, tanggal = ?, nama_barang = ?, jenis = ?, jumlah = ?, satuan = ?, harga_satuan = ?, harga_total = ?
                         WHERE id_pembelian = ? AND id_user = ?'
                    )->execute([$idProdukFinal, $tanggal, $namaBarang, $jenis, $jumlah, $satuan, $hargaSatuan, $hargaTotal, $idPembelian, $userId]);
                    $pdo->prepare('UPDATE transaksi SET tanggal = ?, keterangan = ?, nominal = ? WHERE id_pembelian = ? AND id_user = ?')
                        ->execute([$tanggal, $ketKas, $hargaTotal, $idPembelian, $userId]);
                    flash_set('success', 'Catatan pembelian berhasil diperbarui.');
                } else {
                    $pdo->prepare(
                        'INSERT INTO pembelian (id_user, id_produk, tanggal, nama_barang, jenis, jumlah, satuan, harga_satuan, harga_total)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([$userId, $idProdukFinal, $tanggal, $namaBarang, $jenis, $jumlah, $satuan, $hargaSatuan, $hargaTotal]);
                    $newId = (int) $pdo->lastInsertId();
                    $pdo->prepare(
                        'INSERT INTO transaksi (id_user, tanggal, jenis, kategori, keterangan, nominal, sumber, id_pembelian)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([$userId, $tanggal, 'keluar', 'pembelian', $ketKas, $hargaTotal, 'otomatis', $newId]);
                    flash_set('success', 'Catatan pembelian berhasil disimpan dan dicatat ke kas keluar.');
                }
                $pdo->commit();
                redirect(bahan_build_url($returnParams));
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Gagal menyimpan pembelian: ' . $e->getMessage());
                $errors[] = 'Gagal menyimpan catatan pembelian. Silakan periksa data dan coba lagi.';
            }
        }
    } elseif ($action === 'delete_pembelian') {
        $idPembelian = (int) ($_POST['id_pembelian'] ?? 0);
        if ($idPembelian > 0) {
            try {
                $pdo->prepare('DELETE FROM pembelian WHERE id_pembelian = ? AND id_user = ?')->execute([$idPembelian, $userId]);
                flash_set('success', 'Catatan pembelian dan kas keluar terkait berhasil dihapus.');
            } catch (PDOException $e) {
                error_log('Gagal menghapus pembelian: ' . $e->getMessage());
                flash_set('error', 'Gagal menghapus catatan pembelian.');
            }
        }
        redirect(bahan_build_url($returnParams));
    } elseif ($action === 'save_produk') {
        $activeModal = 'produk';
        $idProduk    = (int) ($_POST['id_produk'] ?? 0);
        $namaProduk  = trim((string) ($_POST['nama_produk'] ?? ''));
        $formProduk  = ['id_produk' => $idProduk, 'nama_produk' => $namaProduk];

        if ($namaProduk === '' || mb_strlen($namaProduk) > 100) {
            $errors[] = 'Nama produk wajib diisi (maksimal 100 karakter).';
        } else {
            try {
                $cekDup = $pdo->prepare('SELECT id_produk FROM produk WHERE id_user = ? AND nama_produk = ? AND id_produk != ? LIMIT 1');
                $cekDup->execute([$userId, $namaProduk, $idProduk]);
                if ($cekDup->fetch()) {
                    $errors[] = 'Nama produk tersebut sudah terdaftar.';
                } elseif ($idProduk > 0) {
                    $pdo->prepare('UPDATE produk SET nama_produk = ? WHERE id_produk = ? AND id_user = ?')->execute([$namaProduk, $idProduk, $userId]);
                    flash_set('success', 'Nama produk berhasil diperbarui.');
                    redirect(bahan_build_url($returnParams));
                } else {
                    $pdo->prepare('INSERT INTO produk (id_user, nama_produk) VALUES (?, ?)')->execute([$userId, $namaProduk]);
                    flash_set('success', 'Produk baru berhasil ditambahkan.');
                    redirect(bahan_build_url($returnParams));
                }
            } catch (PDOException $e) {
                error_log('Gagal menyimpan produk: ' . $e->getMessage());
                $errors[] = 'Gagal menyimpan data produk.';
            }
        }
    } elseif ($action === 'delete_produk') {
        $idProduk = (int) ($_POST['id_produk'] ?? 0);
        if ($idProduk > 0) {
            try {
                $pdo->prepare('DELETE FROM produk WHERE id_produk = ? AND id_user = ?')->execute([$idProduk, $userId]);
                flash_set('success', 'Produk beserta catatan pembelian terkait berhasil dihapus.');
            } catch (PDOException $e) {
                error_log('Gagal menghapus produk: ' . $e->getMessage());
                flash_set('error', 'Gagal menghapus produk.');
            }
        }
        redirect(bahan_build_url($returnParams));
    }
}
