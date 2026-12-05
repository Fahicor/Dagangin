<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_auth();
require __DIR__ . '/modules/laporan_handler.php';

$pageTitle  = 'Laporan Jualan';
$bodyClass  = 'app-body';
$pageStyles = ['assets/css/app-core.css', 'assets/css/laporan.css'];
$activeMenu = 'laporan';

$f = $filter;
$pilihan = static fn(string $nilai, string $saatIni): string => $nilai === $saatIni ? ' selected' : '';

require __DIR__ . '/includes/head.php';
?>
<div class="overlay" data-overlay></div>

<div class="app-shell">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="app-content">
        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <div class="layout">
            <main class="main">
                <?php if ($success = flash_get('success')): ?>
                    <div class="alert alert-success" role="status"><?= e($success) ?></div>
                <?php endif; ?>

                <?php if ($flashError = flash_get('error')): ?>
                    <div class="alert alert-error" role="alert"><?= e($flashError) ?></div>
                <?php endif; ?>

                <?php if ($errors): ?>
                    <div class="alert alert-error" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($loadError !== null): ?>
                    <div class="alert alert-error" role="alert"><?= e($loadError) ?></div>
                <?php endif; ?>

                <?php if ($autoUnduh !== null): ?>
                    <p class="laporan-auto">
                        Unduhan dimulai otomatis. Jika belum mulai,
                        <a href="laporan.php?unduh=<?= e(rawurlencode($autoUnduh)) ?>" data-auto-unduh>klik di sini untuk mengunduh</a>.
                    </p>
                <?php endif; ?>

                <div class="page-head">
                    <div>
                        <h1 class="page-title">Laporan Jualan</h1>
                        <p class="page-sub">Pilih jenis laporan, atur filter, lalu cetak sebagai PDF.</p>
                    </div>
                </div>

                <section class="laporan-cards" aria-label="Pilih jenis laporan">
                    <?php foreach (LAPORAN_JENIS as $kunci => $meta): ?>
                        <article class="laporan-card<?= $jenis === $kunci ? ' is-active' : '' ?>">
                            <h2 class="laporan-card__title">Cetak Laporan<br><?= e($meta['tombol']) ?></h2>
                            <a
                                class="btn-app-primary laporan-card__btn"
                                href="laporan.php?jenis=<?= e($kunci) ?>#panel-filter"
                                <?php if ($jenis === $kunci): ?>aria-current="true"<?php endif; ?>
                            >Cetak PDF</a>
                        </article>
                    <?php endforeach; ?>
                </section>

                <?php if ($jenis !== ''): ?>
                    <section class="panel laporan-filter" id="panel-filter" aria-label="Filter <?= e(LAPORAN_JENIS[$jenis]['judul']) ?>">
                        <div class="panel__head">
                            <h2 class="panel__title">Filter <?= e(LAPORAN_JENIS[$jenis]['judul']) ?></h2>
                            <span class="panel__hint">Kosongkan filter untuk menampilkan semua data</span>
                        </div>

                        <form method="post" action="laporan.php#panel-filter" class="laporan-form" data-laporan-form>
                            <?= csrf_field() ?>
                            <input type="hidden" name="jenis" value="<?= e($jenis) ?>">

                            <div class="laporan-form__grid">
                                <label class="laporan-field">
                                    <span>Dari tanggal</span>
                                    <input type="date" name="dari" value="<?= e((string) ($f['dari'] ?? '')) ?>" class="filter-control">
                                </label>
                                <label class="laporan-field">
                                    <span>Sampai tanggal</span>
                                    <input type="date" name="sampai" value="<?= e((string) ($f['sampai'] ?? '')) ?>" class="filter-control">
                                </label>

                                <?php if ($jenis === 'bahan'): ?>
                                    <label class="laporan-field">
                                        <span>Jenis</span>
                                        <select name="tipe" class="filter-control">
                                            <option value="">Semua</option>
                                            <option value="bahan"<?= $pilihan('bahan', (string) $f['tipe']) ?>>Bahan</option>
                                            <option value="perlengkapan"<?= $pilihan('perlengkapan', (string) $f['tipe']) ?>>Perlengkapan</option>
                                        </select>
                                    </label>
                                <?php elseif ($jenis === 'titip'): ?>
                                    <label class="laporan-field">
                                        <span>Status</span>
                                        <select name="status" class="filter-control">
                                            <option value="">Semua</option>
                                            <option value="dititip"<?= $pilihan('dititip', (string) $f['status']) ?>>Dititip</option>
                                            <option value="diambil"<?= $pilihan('diambil', (string) $f['status']) ?>>Diambil</option>
                                        </select>
                                    </label>
                                <?php else: ?>
                                    <label class="laporan-field">
                                        <span>Jenis transaksi</span>
                                        <select name="tipe" class="filter-control">
                                            <option value="">Semua</option>
                                            <option value="masuk"<?= $pilihan('masuk', (string) $f['tipe']) ?>>Pemasukan</option>
                                            <option value="keluar"<?= $pilihan('keluar', (string) $f['tipe']) ?>>Pengeluaran</option>
                                        </select>
                                    </label>
                                    <label class="laporan-field">
                                        <span>Sumber</span>
                                        <select name="sumber" class="filter-control">
                                            <option value="">Semua</option>
                                            <option value="manual"<?= $pilihan('manual', (string) $f['sumber']) ?>>Manual</option>
                                            <option value="otomatis"<?= $pilihan('otomatis', (string) $f['sumber']) ?>>Otomatis</option>
                                        </select>
                                    </label>
                                <?php endif; ?>

                                <?php if ($jenis !== 'keuangan'): ?>
                                    <label class="laporan-field">
                                        <span>Produk terkait</span>
                                        <select name="produk" class="filter-control">
                                            <option value="0">Semua produk</option>
                                            <?php foreach ($daftarProduk as $produk): ?>
                                                <option value="<?= (int) $produk['id_produk'] ?>"<?= (int) $f['produk'] === (int) $produk['id_produk'] ? ' selected' : '' ?>><?= e((string) $produk['nama_produk']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                <?php endif; ?>

                                <?php if ($jenis === 'bahan'): ?>
                                    <label class="laporan-field laporan-field--wide">
                                        <span>Kata kunci nama barang</span>
                                        <input type="text" name="q" value="<?= e((string) $f['q']) ?>" maxlength="100" placeholder="Contoh: melon, cup" class="filter-control" autocomplete="off">
                                    </label>
                                <?php elseif ($jenis === 'titip'): ?>
                                    <label class="laporan-field laporan-field--wide">
                                        <span>Lokasi / mitra</span>
                                        <input type="text" name="lokasi" value="<?= e((string) $f['lokasi']) ?>" maxlength="150" placeholder="Contoh: warung, kantin" class="filter-control" autocomplete="off">
                                    </label>
                                <?php else: ?>
                                    <label class="laporan-field laporan-field--wide">
                                        <span>Kategori / keterangan</span>
                                        <input type="text" name="kategori" value="<?= e((string) $f['kategori']) ?>" maxlength="100" placeholder="Contoh: pembelian, operasional" class="filter-control" autocomplete="off">
                                    </label>
                                <?php endif; ?>
                            </div>

                            <div class="laporan-form__actions">
                                <button type="submit" name="aksi" value="cari" class="btn-app-ghost">Cari</button>
                                <button type="submit" name="aksi" value="cetak" class="btn-app-primary">Cetak PDF</button>
                                <a class="filter-reset" href="laporan.php?jenis=<?= e($jenis) ?>#panel-filter">Reset</a>
                            </div>
                        </form>
                    </section>
                <?php endif; ?>

                <?php if ($hasil !== null): ?>
                    <section class="panel laporan-hasil" id="hasil" aria-label="Hasil pencarian">
                        <div class="panel__head">
                            <h2 class="panel__title">Hasil Pencarian</h2>
                            <span class="panel__hint"><?= e($hasil['periode']) ?></span>
                        </div>
                        <div class="panel__body">
                            <p class="laporan-hasil__ket"><?= e($hasil['keterangan']) ?></p>

                            <dl class="laporan-ringkasan">
                                <?php foreach ($hasil['ringkasan'] as [$label, $nilai]): ?>
                                    <div class="laporan-ringkasan__item">
                                        <dt><?= e($label) ?></dt>
                                        <dd><?= e((string) $nilai) ?></dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>

                            <ul class="laporan-chips" aria-label="Filter aktif">
                                <?php foreach ($hasil['filter'] as [$label, $nilai]): ?>
                                    <li><?= e($label) ?>: <strong><?= e((string) $nilai) ?></strong></li>
                                <?php endforeach; ?>
                            </ul>

                            <?php if ($hasil['jumlah'] === 0): ?>
                                <p class="laporan-kosong">Tidak ada data yang cocok. Ubah filter lalu coba lagi.</p>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <section class="panel laporan-riwayat" id="riwayat" aria-label="Daftar file laporan yang sudah diunduh">
                    <div class="panel__head">
                        <h2 class="panel__title">Daftar File yang Sudah Diunduh</h2>
                        <span class="panel__hint"><?= count($riwayat) ?> file</span>
                    </div>

                    <?php if ($riwayat === []): ?>
                        <p class="laporan-kosong laporan-kosong--pad">Belum ada laporan yang diunduh. Pilih jenis laporan di atas lalu klik Cetak PDF.</p>
                    <?php else: ?>
                        <div class="ledger-wrap">
                            <table class="ledger-table laporan-tabel">
                                <thead>
                                    <tr>
                                        <th>Nama File</th>
                                        <th>Jenis Laporan</th>
                                        <th>Periode &amp; Ringkasan</th>
                                        <th>Waktu Unduh</th>
                                        <th class="is-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($riwayat as $item): ?>
                                        <tr>
                                            <td class="laporan-nama"><?= e((string) $item['file']) ?></td>
                                            <td><span class="laporan-badge laporan-badge--<?= e((string) $item['jenis']) ?>"><?= e((string) ($item['judul'] ?? $item['jenis'])) ?></span></td>
                                            <td>
                                                <?= e((string) ($item['periode'] ?? '-')) ?>
                                                <span class="laporan-sub"><?= e((string) ($item['ringkasan'] ?? '')) ?></span>
                                            </td>
                                            <td class="ledger-date"><?= e(tanggal_indonesia((string) $item['waktu']) . ', ' . date('H:i', (int) strtotime((string) $item['waktu']))) ?> WIB</td>
                                            <td class="is-right">
                                                <div class="laporan-aksi">
                                                    <a class="btn-app-primary btn-app-primary--sm" href="laporan.php?unduh=<?= e(rawurlencode((string) $item['file'])) ?>">Unduh</a>
                                                    <form method="post" action="laporan.php#riwayat" class="row-delete" data-confirm="Hapus file laporan &quot;<?= e((string) $item['file']) ?>&quot;?">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="aksi" value="hapus">
                                                        <input type="hidden" name="file" value="<?= e((string) $item['file']) ?>">
                                                        <button type="submit" class="row-btn row-btn--danger" title="Hapus laporan" aria-label="Hapus laporan <?= e((string) $item['file']) ?>">
                                                            <img src="assets/img/icons/hapus.png" alt="Hapus" width="16" height="16">
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>
</div>

<div class="toast" data-toast role="status" aria-live="polite"></div>

<script src="assets/js/app.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php require __DIR__ . '/includes/foot.php'; ?>
