<?php
declare(strict_types=1);

/**
 * Handler halaman Laporan Jualan.
 * Alur: kartu jenis -> panel filter -> Cari (ringkasan) / Cetak (PDF otomatis terunduh + masuk riwayat).
 * Riwayat unduhan disimpan sebagai berkas JSON per pengguna di uploads/laporan/ (tanpa mengubah skema database).
 */

require_once __DIR__ . '/laporan_query.php';
require_once __DIR__ . '/laporan_pdf.php';
require_once __DIR__ . '/laporan_dokumen.php';

const LAPORAN_MAX_RIWAYAT = 5;

function laporan_folder(): string
{
    $dir = dirname(__DIR__) . '/uploads/laporan';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    return $dir;
}

/** Hapus berkas PDF secara aman hanya di dalam direktori uploads/laporan/. */
function laporan_hapus_file(string $namaFile): void
{
    $safeName = basename($namaFile);
    if ($safeName === '' || !str_ends_with(strtolower($safeName), '.pdf')) {
        return;
    }

    $folder = realpath(laporan_folder());
    if ($folder === false) {
        return;
    }

    $target = $folder . DIRECTORY_SEPARATOR . $safeName;
    if (file_exists($target) && is_file($target)) {
        @unlink($target);
    }
}

/** @return list<array<string, mixed>> */
function laporan_riwayat_baca(int $userId): array
{
    $path = laporan_folder() . '/riwayat-u' . $userId . '.json';
    $json = is_file($path) ? @file_get_contents($path) : false;
    $list = is_string($json) ? json_decode($json, true) : null;
    if (!is_array($list)) {
        return [];
    }

    $valid = array_values(array_filter(
        $list,
        static fn($r): bool => is_array($r) && isset($r['file'], $r['jenis'], $r['waktu'])
    ));

    usort(
        $valid,
        static fn(array $a, array $b): int => (int) strtotime((string) $b['waktu']) <=> (int) strtotime((string) $a['waktu'])
    );

    return $valid;
}

function laporan_riwayat_simpan(int $userId, array $list): bool
{
    $path = laporan_folder() . '/riwayat-u' . $userId . '.json';

    return @file_put_contents($path, json_encode(array_values($list), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false;
}

/** Kirim PDF sebagai unduhan lalu hentikan eksekusi. */
function laporan_kirim_unduhan(string $path, string $namaFile): never
{
    $ukuran = (int) filesize($path);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $namaFile . '"');
    header('Content-Length: ' . $ukuran);
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

$user   = auth_user();
$userId = (int) ($user['id_user'] ?? 0);

$errors      = [];
$loadError   = null;
$hasil       = null;
$autoUnduh   = null;
$daftarProduk = [];

$jenis = '';
$kandidat = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['jenis'] ?? '') : ($_GET['jenis'] ?? '');
if (is_string($kandidat) && isset(LAPORAN_JENIS[$kandidat])) {
    $jenis = $kandidat;
}

// Baca riwayat, pastikan urut terbaru dan maksimal 5 entri aktif; hapus PDF berlebih.
$riwayat = laporan_riwayat_baca($userId);
if (count($riwayat) > LAPORAN_MAX_RIWAYAT) {
    foreach (array_slice($riwayat, LAPORAN_MAX_RIWAYAT) as $lama) {
        laporan_hapus_file((string) $lama['file']);
    }
    $riwayat = array_slice($riwayat, 0, LAPORAN_MAX_RIWAYAT);
    laporan_riwayat_simpan($userId, $riwayat);
}

// ---- Unduh ulang berkas milik sendiri (hanya yang tercatat di riwayat) ----
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['unduh'])) {
    $nama = is_string($_GET['unduh']) ? basename($_GET['unduh']) : '';
    foreach ($riwayat as $item) {
        $path = laporan_folder() . '/' . $nama;
        if ($nama !== '' && $item['file'] === $nama && is_file($path)) {
            laporan_kirim_unduhan($path, $nama);
        }
    }
    flash_set('error', 'File laporan tidak ditemukan atau sudah dihapus.');
    redirect('laporan.php');
}

$sumber = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$filter = [];
$filterErrors = [];
if ($jenis !== '') {
    ['filter' => $filter, 'errors' => $filterErrors] = laporan_baca_filter($jenis, $sumber);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $aksi = is_string($_POST['aksi'] ?? null) ? $_POST['aksi'] : 'cari';

    if ($aksi === 'hapus') {
        $namaHapus = is_string($_POST['file'] ?? null) ? basename($_POST['file']) : '';
        $baru      = [];
        $ditemukan = false;

        foreach ($riwayat as $item) {
            if ($namaHapus !== '' && $item['file'] === $namaHapus && !$ditemukan) {
                $ditemukan = true;
                continue;
            }
            $baru[] = $item;
        }

        if ($ditemukan) {
            laporan_hapus_file($namaHapus);
            laporan_riwayat_simpan($userId, $baru);
            flash_set('success', 'File laporan berhasil dihapus.');
        } else {
            flash_set('error', 'File laporan tidak ditemukan atau sudah dihapus.');
        }

        redirect('laporan.php#riwayat');
    }

    if ($jenis === '') {
        flash_set('error', 'Pilih jenis laporan terlebih dahulu.');
        redirect('laporan.php');
    }

    if ($filterErrors !== []) {
        $errors = $filterErrors;
    } elseif ($aksi === 'cetak') {
        try {
            $data  = laporan_ambil(db(), $userId, $jenis, $filter);
            $bytes = laporan_buat_pdf($user ?? [], $jenis, $data);

            $namaFile = 'laporan-' . LAPORAN_JENIS[$jenis]['slug'] . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.pdf';
            $path     = laporan_folder() . '/' . $namaFile;

            if (@file_put_contents($path, $bytes, LOCK_EX) === false) {
                throw new RuntimeException('Folder uploads/laporan tidak dapat ditulis.');
            }

            array_unshift($riwayat, [
                'file'      => $namaFile,
                'jenis'     => $jenis,
                'judul'     => LAPORAN_JENIS[$jenis]['judul'],
                'periode'   => $data['periode'],
                'ringkasan' => $data['ringkas'],
                'waktu'     => date('Y-m-d H:i:s'),
                'ukuran'    => strlen($bytes),
            ]);

            // Batasi maksimal 5 riwayat terbaru; hapus file PDF ke-6 dst secara otomatis.
            foreach (array_slice($riwayat, LAPORAN_MAX_RIWAYAT) as $lama) {
                laporan_hapus_file((string) $lama['file']);
            }
            $riwayat = array_slice($riwayat, 0, LAPORAN_MAX_RIWAYAT);
            laporan_riwayat_simpan($userId, $riwayat);

            $_SESSION['_laporan_auto'] = $namaFile;
            flash_set('success', LAPORAN_JENIS[$jenis]['judul'] . ' berhasil dibuat dan sedang diunduh.');
            redirect('laporan.php?' . laporan_query_string($jenis, $filter, true) . '#riwayat');
        } catch (Throwable $e) {
            error_log('Gagal membuat laporan ' . $jenis . ' user #' . $userId . ': ' . $e->getMessage());
            $errors[] = 'Laporan gagal dibuat. Silakan coba lagi beberapa saat.';
        }
    } else {
        redirect('laporan.php?' . laporan_query_string($jenis, $filter, true) . '#hasil');
    }
}

// ---- Tampilan: data pendukung, hasil pencarian, unduhan otomatis ----
if ($jenis !== '') {
    try {
        $daftarProduk = $jenis === 'keuangan' ? [] : laporan_daftar_produk(db(), $userId);
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['lihat']) && $filterErrors === []) {
            $hasil = laporan_ambil(db(), $userId, $jenis, $filter);
        }
    } catch (Throwable $e) {
        error_log('Gagal memuat data laporan ' . $jenis . ' user #' . $userId . ': ' . $e->getMessage());
        $loadError = 'Data laporan gagal dimuat. Pastikan layanan database berjalan lalu coba lagi.';
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $filterErrors !== []) {
        $errors = $filterErrors;
    }
}

$sesiAuto = $_SESSION['_laporan_auto'] ?? null;
unset($_SESSION['_laporan_auto']);
if (is_string($sesiAuto) && is_file(laporan_folder() . '/' . basename($sesiAuto))) {
    $autoUnduh = basename($sesiAuto);
}
