<?php
declare(strict_types=1);

/**
 * Menyusun dokumen PDF laporan dari hasil laporan_ambil().
 * Membutuhkan: LaporanPdf (laporan_pdf.php), LAPORAN_JENIS dan helper di functions.php.
 */

const LAPORAN_HIJAU = [20, 119, 13];
const LAPORAN_BIRU  = [25, 77, 122];
const LAPORAN_TEKS  = [16, 41, 63];
const LAPORAN_REDUP = [91, 107, 122];

function laporan_angka(float|int|string $value): string
{
    return rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
}

function laporan_tgl(?string $date): string
{
    $ts = $date !== null && $date !== '' ? strtotime($date) : false;

    return $ts !== false ? date('d/m/Y', $ts) : '-';
}

function laporan_huruf_awal(string $value): string
{
    $value = trim(str_replace(['_', '-'], ' ', $value));

    return $value === '' ? '-' : mb_strtoupper(mb_substr($value, 0, 1)) . mb_substr($value, 1);
}

/**
 * Definisi kolom tabel rincian: [label, lebar, rata-kanan?].
 * Total lebar = 515 pt (lebar area isi A4 dengan margin 40 pt).
 */
function laporan_kolom(string $jenis): array
{
    return match ($jenis) {
        'bahan' => [
            ['No', 24, false], ['Tanggal', 56, false], ['Nama Barang', 112, false], ['Produk', 80, false],
            ['Jenis', 64, false], ['Jumlah', 55, true], ['Harga Satuan', 62, true], ['Harga Total', 62, true],
        ],
        'titip' => [
            ['No', 24, false], ['Tanggal', 56, false], ['Produk', 96, false], ['Lokasi / Mitra', 100, false],
            ['Status', 48, false], ['Jumlah', 56, true], ['Harga Satuan', 62, true], ['Harga Total', 73, true],
        ],
        default => [
            ['No', 24, false], ['Tanggal', 56, false], ['Jenis', 46, false], ['Kategori', 70, false],
            ['Keterangan', 169, false], ['Sumber', 50, false], ['Nominal', 100, true],
        ],
    };
}

/** Ubah satu baris database menjadi sel-sel teks sesuai kolom. */
function laporan_sel(string $jenis, array $r, int $no): array
{
    $jumlah = laporan_angka($r['jumlah'] ?? 0) . ' ' . (string) ($r['satuan'] ?? '');

    return match ($jenis) {
        'bahan' => [
            (string) $no, laporan_tgl($r['tanggal'] ?? null), (string) ($r['nama_barang'] ?? '-'),
            (string) ($r['nama_produk'] ?? '-'), laporan_huruf_awal((string) ($r['jenis'] ?? '')), trim($jumlah),
            rupiah($r['harga_satuan'] ?? 0), rupiah($r['harga_total'] ?? 0),
        ],
        'titip' => [
            (string) $no, laporan_tgl($r['tanggal'] ?? null), (string) ($r['nama_produk'] ?? '-'),
            (string) ($r['nama_lokasi'] ?? '-'), laporan_huruf_awal((string) ($r['status'] ?? '')), trim($jumlah),
            rupiah($r['harga_satuan'] ?? 0), rupiah($r['harga_total'] ?? 0),
        ],
        default => [
            (string) $no, laporan_tgl($r['tanggal'] ?? null),
            ($r['jenis'] ?? '') === 'masuk' ? 'Masuk' : 'Keluar',
            laporan_huruf_awal((string) ($r['kategori'] ?? '')), (string) ($r['keterangan'] ?? '-'),
            laporan_huruf_awal((string) ($r['sumber'] ?? '')),
            (($r['jenis'] ?? '') === 'masuk' ? '+ ' : '- ') . rupiah($r['nominal'] ?? 0),
        ],
    };
}

/**
 * Bangun PDF laporan dan kembalikan byte-nya.
 *
 * @param array $user   hasil auth_user()
 * @param array $data   hasil laporan_ambil()
 */
function laporan_buat_pdf(array $user, string $jenis, array $data): string
{
    $root  = dirname(__DIR__);
    $meta  = LAPORAN_JENIS[$jenis];
    $judul = $meta['judul'];
    $pdf   = new LaporanPdf();
    $m     = 40.0;
    $lebar = LaporanPdf::W - 2 * $m;
    $batasBawah = LaporanPdf::H - 52;

    $namaToko = function_exists('user_store_name') ? user_store_name($user) : (string) ($user['nama'] ?? 'Dagangin');
    $alamat   = trim((string) ($user['lokasi_toko'] ?? ''));
    $pemilik  = trim((string) ($user['nama'] ?? ''));

    $adaDagangin = $pdf->loadImage('LogoDagangin', $root . '/img/logo-dagangin.png');
    $logoToko    = function_exists('user_logo_url') ? user_logo_url($user) : null;
    $adaToko     = $logoToko !== null && $pdf->loadImage('LogoToko', $root . '/' . $logoToko);

    // ---- Kop laporan (halaman pertama) ----
    $pdf->addPage();
    $y0   = 36.0;
    $ukur = 50.0;
    $adaToko     = $adaToko ?? false;
    $adaDagangin = $adaDagangin ?? false;
    $xKiri  = $m;
    $xKanan = LaporanPdf::W - $m - $ukur;
    // Kiri: logo toko (fallback: logo Dagangin bila logo toko belum ada)
    $kiriNama = $adaToko ? 'LogoToko' : ($adaDagangin ? 'LogoDagangin' : null);
    if ($kiriNama !== null) {
        $pdf->image($kiriNama, $xKiri, $y0, $ukur, $ukur);
    }
    // Kanan: logo Dagangin (tidak diulang bila sudah dipakai di kiri)
    $kananAda = $adaToko && $adaDagangin;
    if ($kananAda) {
        $pdf->image('LogoDagangin', $xKanan, $y0, $ukur, $ukur);
    }
    $xAwal  = $kiriNama !== null ? $xKiri + $ukur + 8 : $m;
    $xAkhir = $kananAda ? $xKanan - 8 : LaporanPdf::W - $m;
    $lebarTeks = $xAkhir - $xAwal;
    $xTengahTeks = $xAwal + $lebarTeks / 2;

    $barisAlamat = array_slice($pdf->wrap($alamat !== '' ? $alamat : 'Alamat belum diisi', $lebarTeks - 8, false, 9), 0, 2);
    $jumlahBaris = count($barisAlamat) + 1;
    // Tinggi blok: nama (cap ~11) + jarak 13 + baris berikutnya @11
    $tinggiBlok = 11 + 13 + ($jumlahBaris - 1) * 11;
    $yNama = $y0 + ($ukur - $tinggiBlok) / 2 + 11;
    if ($yNama < $y0 + 11) {
        $yNama = $y0 + 11;
    }
    $pdf->textCenter($xTengahTeks, $yNama, $namaToko, true, 15, LAPORAN_HIJAU);
    $yTeks = $yNama + 13;
    foreach ($barisAlamat as $baris) {
        $pdf->textCenter($xTengahTeks, $yTeks, $baris, false, 9, LAPORAN_TEKS);
        $yTeks += 11;
    }
    $pdf->textCenter($xTengahTeks, $yTeks, 'Pemilik: ' . ($pemilik !== '' ? $pemilik : '-'), false, 9, LAPORAN_TEKS);
    $y = max($y0 + $ukur, $yTeks + 4) + 6;
    $pdf->line($m, $y, LaporanPdf::W - $m, $y, LAPORAN_HIJAU, 1.8);
    $pdf->line($m, $y + 3, LaporanPdf::W - $m, $y + 3, LAPORAN_BIRU, 0.6);

    // ---- Judul & informasi ----
    $tengah = LaporanPdf::W / 2;
    $y += 28;
    $pdf->textCenter($tengah, $y, mb_strtoupper($judul), true, 13, LAPORAN_TEKS);
    $y += 15;
    $pdf->textCenter($tengah, $y, 'Periode: ' . $data['periode'], false, 9.5, LAPORAN_TEKS);
    $y += 12;
    $pdf->textCenter($tengah, $y, 'Dicetak pada ' . tanggal_indonesia() . ', ' . date('H:i') . ' WIB', false, 8.5, LAPORAN_REDUP);
    $y += 20;

    // ---- Filter aktif ----
    $pdf->text($m, $y, 'Filter aktif', true, 9.5, LAPORAN_BIRU);
    $y += 12;
    foreach ($data['filter'] as [$label, $nilai]) {
        $pdf->text($m + 6, $y, $label . ':', false, 8.5, LAPORAN_REDUP);
        $pdf->text($m + 120, $y, (string) $nilai, true, 8.5, LAPORAN_TEKS);
        $y += 11.5;
    }
    $y += 8;

    // ---- Ringkasan ----
    $pdf->text($m, $y, 'Ringkasan', true, 9.5, LAPORAN_BIRU);
    $y += 6;
    $tinggiKotak = 2 * 32 + 12;
    $pdf->rect($m, $y, $lebar, $tinggiKotak, [234, 245, 233], [190, 214, 190], 0.6);
    foreach ($data['ringkasan'] as $i => [$label, $nilai]) {
        $kolom = $i % 2;
        $baris = intdiv($i, 2);
        $x  = $m + 12 + $kolom * ($lebar / 2);
        $yy = $y + 18 + $baris * 32;
        $pdf->text($x, $yy, $label, false, 8, LAPORAN_REDUP);
        $pdf->text($x, $yy + 12, (string) $nilai, true, 9.5, LAPORAN_TEKS);
    }
    $y += $tinggiKotak + 20;

    // ---- Rincian data ----
    $kolom = laporan_kolom($jenis);
    $ukuranFont = 8.0;
    $tinggiBaris = 10.0;

    $header = static function (LaporanPdf $pdf, float &$y) use ($kolom, $m, $lebar): void {
        $pdf->rect($m, $y, $lebar, 18, LAPORAN_HIJAU);
        $x = $m;
        foreach ($kolom as [$label, $w, $kanan]) {
            if ($kanan) {
                $pdf->textRight($x + $w - 4, $y + 12, $label, true, 8, [255, 255, 255]);
            } else {
                $pdf->text($x + 4, $y + 12, $label, true, 8, [255, 255, 255]);
            }
            $x += $w;
        }
        $y += 18;
    };

    $halamanBaru = static function (LaporanPdf $pdf) use ($namaToko, $judul, $m): float {
        $pdf->addPage();
        $pdf->text($m, 40, $namaToko . ' - ' . $judul, true, 8.5, LAPORAN_REDUP);
        $pdf->line($m, 46, LaporanPdf::W - $m, 46, LAPORAN_HIJAU, 1);

        return 62.0;
    };

    $pdf->text($m, $y, 'Rincian Data', true, 9.5, LAPORAN_BIRU);
    $y += 8;

    if ($data['rows'] === []) {
        $pdf->text($m, $y + 14, 'Tidak ada data yang sesuai dengan filter yang dipilih.', false, 9, LAPORAN_REDUP);
    } else {
        $header($pdf, $y);
        foreach ($data['rows'] as $i => $row) {
            $sel   = laporan_sel($jenis, $row, $i + 1);
            $baris = [];
            $maks  = 1;
            foreach ($kolom as $k => [, $w]) {
                $baris[$k] = $pdf->wrap($sel[$k], $w - 8, false, $ukuranFont);
                $maks      = max($maks, count($baris[$k]));
            }
            $tinggi = $maks * $tinggiBaris + 6;

            if ($y + $tinggi > $batasBawah) {
                $y = $halamanBaru($pdf);
                $header($pdf, $y);
            }
            if ($i % 2 === 1) {
                $pdf->rect($m, $y, $lebar, $tinggi, [248, 251, 249]);
            }
            $x = $m;
            foreach ($kolom as $k => [, $w, $kanan]) {
                foreach ($baris[$k] as $n => $teks) {
                    $yTeks = $y + 9 + $n * $tinggiBaris;
                    if ($kanan) {
                        $pdf->textRight($x + $w - 4, $yTeks, $teks, false, $ukuranFont, LAPORAN_TEKS);
                    } else {
                        $pdf->text($x + 4, $yTeks, $teks, false, $ukuranFont, LAPORAN_TEKS);
                    }
                }
                $x += $w;
            }
            $y += $tinggi;
            $pdf->line($m, $y, $m + $lebar, $y, [225, 233, 228], 0.4);
        }
        if ($data['terpotong']) {
            $pdf->text($m, $y + 14, 'Catatan: rincian dibatasi ' . LAPORAN_MAX_BARIS . ' baris pertama. Ringkasan dihitung dari seluruh data.', false, 8, LAPORAN_REDUP);
        }
    }

    // ---- Footer & nomor halaman ----
    $total = $pdf->pageCount();
    for ($p = 0; $p < $total; $p++) {
        $pdf->gotoPage($p);
        $yf = LaporanPdf::H - 28;
        $pdf->line($m, $yf - 10, LaporanPdf::W - $m, $yf - 10, [215, 225, 219], 0.5);
        $pdf->text($m, $yf, 'Dagangin - ' . $judul, false, 7.5, LAPORAN_REDUP);
        $pdf->textRight(LaporanPdf::W - $m, $yf, 'Halaman ' . ($p + 1) . ' dari ' . $total, false, 7.5, LAPORAN_REDUP);
    }

    return $pdf->output();
}
