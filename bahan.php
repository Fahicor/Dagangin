<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_auth();
require __DIR__ . '/modules/bahan_handler.php';
require __DIR__ . '/modules/bahan_query.php';

$pageTitle  = 'Bahan & Perlengkapan';
$bodyClass  = 'app-body';
$pageStyles = ['assets/css/app-core.css', 'assets/css/bahan.css'];
$activeMenu = 'bahan';
require __DIR__ . '/includes/head.php';
?>
<div class="overlay" data-overlay></div>
<div class="app-shell">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="app-content">
        <?php require __DIR__ . '/includes/topbar.php'; ?>
        <div class="layout"><main class="main">
            <?php if ($success = flash_get('success')): ?><div class="alert alert-success" role="status"><?= e($success) ?></div><?php endif; ?>
            <?php if ($flashError = flash_get('error')): ?><div class="alert alert-error" role="alert"><?= e($flashError) ?></div><?php endif; ?>
            <?php if ($errors && $activeModal === ''): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <?php if ($loadError !== null): ?><div class="alert alert-error" role="alert"><?= e($loadError) ?></div><?php endif; ?>

            <div class="page-head">
                <div>
                    <h1 class="page-title">Bahan &amp; Perlengkapan</h1>
                    <p class="page-sub">Catat belanja bahan baku dan perlengkapan usaha. Setiap pembelian otomatis menjadi kas keluar.</p>
                </div>
            </div>

            <section class="metric-strip" aria-label="Ringkasan pembelian">
                <article class="metric-cell">
                    <span class="metric-cell__icon metric-cell__icon--green" aria-hidden="true"><span class="icon icon--belanja"></span></span>
                    <div class="metric-cell__body"><span class="metric-cell__label">Belanja Bulan Ini</span><strong class="metric-cell__value"><?= e(rupiah((float) $stats['bulan_ini'])) ?></strong></div>
                </article>
                <article class="metric-cell">
                    <span class="metric-cell__icon metric-cell__icon--blue" aria-hidden="true"><span class="icon icon--keuangan"></span></span>
                    <div class="metric-cell__body"><span class="metric-cell__label">Total Belanja Tercatat</span><strong class="metric-cell__value"><?= e(rupiah((float) $stats['total_belanja'])) ?></strong></div>
                </article>
            </section>

            <section class="panel bahan-list-panel" aria-labelledby="daftar-pembelian-title">
                <div class="panel__head bahan-list-head">
                    <h2 class="panel__title" id="daftar-pembelian-title">Riwayat Pembelian</h2>
                    <div class="bahan-head-actions">
                        <button type="button" class="btn-kelola-produk" data-open-modal="produk">Kelola Produk</button>
                        <button type="button" class="btn-catat-pembelian" data-open-modal="pembelian">
                            <img src="assets/img/icons/tambah.png" alt="" width="16" height="16"><span>catat pembelian</span>
                        </button>
                    </div>
                </div>

                <nav class="jenis-tabs" aria-label="Kelompok jenis pembelian">
                    <a class="jenis-tab jenis-tab--semua<?= $filterJenis === '' ? ' is-active' : '' ?>" href="<?= e($tabUrl('')) ?>" <?= $filterJenis === '' ? 'aria-current="page"' : '' ?>><span>Semua</span><span class="jenis-tab__count"><?= (int) $stats['total_item'] ?></span></a>
                    <a class="jenis-tab jenis-tab--bahan<?= $filterJenis === 'bahan' ? ' is-active' : '' ?>" href="<?= e($tabUrl('bahan')) ?>" <?= $filterJenis === 'bahan' ? 'aria-current="page"' : '' ?>><span>Bahan</span><span class="jenis-tab__count"><?= (int) $stats['total_bahan'] ?></span></a>
                    <a class="jenis-tab jenis-tab--perlengkapan<?= $filterJenis === 'perlengkapan' ? ' is-active' : '' ?>" href="<?= e($tabUrl('perlengkapan')) ?>" <?= $filterJenis === 'perlengkapan' ? 'aria-current="page"' : '' ?>><span>Perlengkapan</span><span class="jenis-tab__count"><?= (int) $stats['total_perlengkapan'] ?></span></a>
                </nav>

                <form method="get" action="bahan.php" class="filter-bar" role="search">
                    <?php if ($filterJenis !== ''): ?><input type="hidden" name="jenis" value="<?= e($filterJenis) ?>"><?php endif; ?>
                    <div class="filter-field filter-field--grow"><input type="text" name="q" value="<?= e($q) ?>" class="filter-control filter-control--plain" placeholder="Cari nama barang..." aria-label="Cari nama barang" autocomplete="off"></div>
                    <input type="date" name="tanggal" value="<?= e($filterTanggal) ?>" class="filter-control filter-control--date" aria-label="Filter tanggal pembelian">
                    <button type="submit" class="filter-btn">Cari</button>
                    <?php if ($q !== '' || $filterJenis !== '' || $filterTanggal !== ''): ?><a class="filter-reset" href="bahan.php">Reset</a><?php endif; ?>
                </form>

                <?php if ($rows): ?>
                    <div class="ledger-wrap bahan-table-wrap">
                        <table class="ledger-table bahan-table">
                            <thead><tr><th>Tanggal</th><th>Barang</th><th>Jenis</th><th class="is-right">Jumlah</th><th class="is-right col-price">Harga Satuan</th><th class="is-right">Total</th><th class="is-right">Aksi</th></tr></thead>
                            <tbody>
                                <?php foreach ($rows as $row): $isBahan = $row['jenis'] === 'bahan'; ?>
                                    <tr>
                                        <td class="ledger-date"><?= e(tanggal_indonesia((string) $row['tanggal'])) ?></td>
                                        <td><span class="bahan-item__name"><?= e((string) $row['nama_barang']) ?></span><?php if (!empty($row['nama_produk'])): ?><span class="bahan-item__product"><?= e((string) $row['nama_produk']) ?></span><?php endif; ?></td>
                                        <td><span class="ledger-badge ledger-badge--<?= $isBahan ? 'bahan' : 'perlengkapan' ?>"><?= $isBahan ? 'Bahan' : 'Perlengkapan' ?></span></td>
                                        <td class="is-right bahan-qty"><?= e(bahan_format_jumlah((float) $row['jumlah'])) ?> <?= e((string) $row['satuan']) ?></td>
                                        <td class="is-right col-price"><?= e(rupiah((float) $row['harga_satuan'])) ?></td>
                                        <td class="is-right ledger-amount"><?= e(rupiah((float) $row['harga_total'])) ?></td>
                                        <td class="is-right"><div class="row-actions">
                                            <a class="row-btn" href="<?= e(bahan_build_url(array_merge($filterParams, ['page' => $page, 'edit' => (int) $row['id_pembelian']]))) ?>" title="Ubah catatan" aria-label="Ubah catatan <?= e((string) $row['nama_barang']) ?>"><?= $iconEdit ?></a>
                                            <form method="post" action="bahan.php" class="row-delete" data-confirm="Hapus catatan pembelian &quot;<?= e((string) $row['nama_barang']) ?>&quot;? Kas keluar terkait juga akan dihapus.">
                                                <?= csrf_field() ?><input type="hidden" name="action" value="delete_pembelian"><input type="hidden" name="id_pembelian" value="<?= (int) $row['id_pembelian'] ?>">
                                                <?= bahan_return_fields($filterJenis, $q, $filterTanggal, $page) ?>
                                                <button type="submit" class="row-btn row-btn--danger" title="Hapus catatan" aria-label="Hapus catatan <?= e((string) $row['nama_barang']) ?>"><?= $iconDelete ?></button>
                                            </form>
                                        </div></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($totalPages > 1): ?>
                        <div class="pager">
                            <span class="pager__info">Halaman <?= (int) $page ?> dari <?= (int) $totalPages ?></span>
                            <nav class="pager__links" aria-label="Navigasi halaman pembelian">
                                <?php if ($page > 1): ?><a class="pager__link" href="<?= e($pageUrl($page - 1)) ?>" aria-label="Halaman sebelumnya">&lsaquo;</a><?php endif; ?>
                                <?php for ($pNum = $startPage; $pNum <= $endPage; $pNum++): ?>
                                    <?php if ($pNum === $page): ?><span class="pager__link is-current" aria-current="page"><?= (int) $pNum ?></span>
                                    <?php else: ?><a class="pager__link" href="<?= e($pageUrl($pNum)) ?>"><?= (int) $pNum ?></a><?php endif; ?>
                                <?php endfor; ?>
                                <?php if ($page < $totalPages): ?><a class="pager__link" href="<?= e($pageUrl($page + 1)) ?>" aria-label="Halaman berikutnya">&rsaquo;</a><?php endif; ?>
                            </nav>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="bahan-empty">
                        <strong><?= ($q !== '' || $filterJenis !== '' || $filterTanggal !== '') ? 'Tidak ada pembelian yang cocok' : 'Belum ada catatan pembelian' ?></strong>
                        <span><?= ($q !== '' || $filterJenis !== '' || $filterTanggal !== '') ? 'Coba ubah kata kunci, jenis, atau tanggal filter.' : 'Catat belanja bahan baku dan perlengkapan pertama Anda agar stok dan kas usaha tercatat rapi.' ?></span>
                    </div>
                <?php endif; ?>
            </section>
        </main></div>
    </div>
</div>

<!-- Modal Form Catat / Edit Pembelian -->
<div class="bahan-modal<?= $activeModal === 'pembelian' ? ' is-open' : '' ?>" id="modal-pembelian" role="dialog" aria-modal="true" aria-labelledby="modal-pembelian-title">
    <div class="bahan-modal__backdrop" data-close-modal="pembelian"></div>
    <div class="bahan-modal__dialog">
        <div class="bahan-modal__head">
            <div><h2 class="panel__title" id="modal-pembelian-title"><?= $formPembelian['id_pembelian'] > 0 ? 'Edit Pembelian' : 'Catat Pembelian' ?></h2><p class="bahan-modal__sub">Isi rincian belanja bahan atau perlengkapan untuk produk.</p></div>
            <button type="button" class="bahan-modal__close" data-close-modal="pembelian" aria-label="Tutup form">&times;</button>
        </div>
        <?php if ($errors && $activeModal === 'pembelian'): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" action="bahan.php" class="bahan-form" id="form-pembelian">
            <?= csrf_field() ?><input type="hidden" name="action" value="save_pembelian"><input type="hidden" name="id_pembelian" value="<?= (int) $formPembelian['id_pembelian'] ?>">
            <?= bahan_return_fields($filterJenis, $q, $filterTanggal, $page) ?>
            <div class="bahan-form-row bahan-form-row--produk-tgl">
                <div class="form-group">
                    <label class="form-label" for="id_produk">Produk Terkait</label>
                    <select class="form-control" name="id_produk" id="id_produk" required>
                        <option value="">-- Pilih Produk --</option>
                        <?php foreach ($produkList as $produk): ?>
                            <option value="<?= (int) $produk['id_produk'] ?>" <?= (string) $formPembelian['id_produk'] === (string) $produk['id_produk'] ? 'selected' : '' ?>><?= e((string) $produk['nama_produk']) ?></option>
                        <?php endforeach; ?>
                        <option value="new" <?= $formPembelian['id_produk'] === 'new' ? 'selected' : '' ?>>+ Buat Produk Baru</option>
                    </select>
                </div>
                <div class="form-group"><label class="form-label" for="tanggal_pembelian">Tanggal Pembelian</label><input type="date" class="form-control" name="tanggal" id="tanggal_pembelian" required value="<?= e((string) $formPembelian['tanggal']) ?>"></div>
            </div>
            <div class="form-group<?= $formPembelian['id_produk'] === 'new' ? '' : ' is-hidden' ?>" id="wrap-produk-baru">
                <label class="form-label" for="produk_baru">Nama Produk Baru</label>
                <input type="text" class="form-control" name="produk_baru" id="produk_baru" maxlength="100" value="<?= e((string) $formPembelian['produk_baru']) ?>" placeholder="Contoh: Pastel, Salad Buah">
            </div>
            <div class="bahan-form-row bahan-form-row--barang-jenis">
                <div class="form-group"><label class="form-label" for="nama_barang">Nama Barang</label><input type="text" class="form-control" name="nama_barang" id="nama_barang" maxlength="100" required value="<?= e((string) $formPembelian['nama_barang']) ?>" placeholder="Contoh: Kulit lumpia, Melon"></div>
                <div class="form-group">
                    <span class="form-label">Jenis</span>
                    <div class="jenis-outlined" role="radiogroup" aria-label="Jenis pembelian">
                        <label class="jenis-btn"><input type="radio" name="jenis" value="bahan" <?= $formPembelian['jenis'] === 'bahan' ? 'checked' : '' ?>><span>Bahan</span></label>
                        <label class="jenis-btn"><input type="radio" name="jenis" value="perlengkapan" <?= $formPembelian['jenis'] === 'perlengkapan' ? 'checked' : '' ?>><span>Perlengkapan</span></label>
                    </div>
                </div>
            </div>
            <div class="bahan-form-row">
                <div class="form-group"><label class="form-label" for="jumlah">Jumlah</label><input type="text" inputmode="decimal" class="form-control no-spinner" name="jumlah" id="jumlah" required value="<?= e((string) $formPembelian['jumlah']) ?>" placeholder="0" autocomplete="off"></div>
                <div class="form-group"><label class="form-label" for="satuan">Satuan</label><input type="text" class="form-control" name="satuan" id="satuan" maxlength="20" required value="<?= e((string) $formPembelian['satuan']) ?>" placeholder="Contoh: pcs, kg, galon"></div>
            </div>
            <div class="bahan-form-row bahan-form-row--equal">
                <div class="form-group"><label class="form-label" for="harga_satuan">Harga Satuan (Rp)</label><input type="text" inputmode="decimal" class="form-control no-spinner" name="harga_satuan" id="harga_satuan" value="<?= e((string) $formPembelian['harga_satuan']) ?>" placeholder="15000" autocomplete="off"></div>
                <div class="form-group"><label class="form-label" for="harga_total">Harga Total (Rp)</label><input type="text" inputmode="decimal" class="form-control no-spinner" name="harga_total" id="harga_total" value="<?= e((string) $formPembelian['harga_total']) ?>" placeholder="0" autocomplete="off"></div>
            </div>
            <div class="total-preview"><span>Perkiraan total</span><strong id="preview-total">Rp 0</strong></div>
            <div class="bahan-form-actions">
                <?php if ($formPembelian['id_pembelian'] > 0): ?><a class="btn-app-secondary" href="<?= e(bahan_build_url($filterParams)) ?>">Batal</a>
                <?php else: ?><button type="button" class="btn-app-secondary" data-close-modal="pembelian">Batal</button><?php endif; ?>
                <button type="submit" class="btn-app-primary"><?= $formPembelian['id_pembelian'] > 0 ? 'Simpan Perubahan' : 'Simpan Pembelian' ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Kelola Produk -->
<div class="bahan-modal<?= $activeModal === 'produk' ? ' is-open' : '' ?>" id="modal-produk" role="dialog" aria-modal="true" aria-labelledby="modal-produk-title">
    <div class="bahan-modal__backdrop" data-close-modal="produk"></div>
    <div class="bahan-modal__dialog">
        <div class="bahan-modal__head">
            <div><h2 class="panel__title" id="modal-produk-title"><?= $formProduk['id_produk'] > 0 ? 'Edit Produk' : 'Kelola Produk' ?></h2><p class="bahan-modal__sub">Tambah, ubah nama, atau hapus produk jualan Anda.</p></div>
            <button type="button" class="bahan-modal__close" data-close-modal="produk" aria-label="Tutup kelola produk">&times;</button>
        </div>
        <?php if ($errors && $activeModal === 'produk'): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" action="bahan.php" class="bahan-form bahan-produk-form">
            <?= csrf_field() ?><input type="hidden" name="action" value="save_produk"><input type="hidden" name="id_produk" value="<?= (int) $formProduk['id_produk'] ?>">
            <?= bahan_return_fields($filterJenis, $q, $filterTanggal, $page) ?>
            <div class="bahan-produk-input-row">
                <input type="text" class="form-control" name="nama_produk" maxlength="100" required value="<?= e((string) $formProduk['nama_produk']) ?>" placeholder="Masukkan nama produk..." aria-label="Nama produk">
                <button type="submit" class="btn-app-primary"><?= $formProduk['id_produk'] > 0 ? 'Simpan' : 'Tambah' ?></button>
                <?php if ($formProduk['id_produk'] > 0): ?><a class="btn-app-secondary" href="<?= e(bahan_build_url($filterParams)) ?>">Batal</a><?php endif; ?>
            </div>
        </form>
        <div class="bahan-produk-list">
            <?php if ($produkList): foreach ($produkList as $produk): ?>
                <div class="bahan-produk-item">
                    <div class="bahan-produk-item__info"><strong><?= e((string) $produk['nama_produk']) ?></strong><span><?= (int) $produk['jumlah_item'] ?> pembelian</span></div>
                    <div class="row-actions">
                        <a class="row-btn" href="<?= e(bahan_build_url(array_merge($filterParams, ['page' => $page, 'edit_produk' => (int) $produk['id_produk']]))) ?>" title="Edit produk" aria-label="Edit produk <?= e((string) $produk['nama_produk']) ?>"><?= $iconEdit ?></a>
                        <form method="post" action="bahan.php" class="row-delete" data-confirm="Hapus produk &quot;<?= e((string) $produk['nama_produk']) ?>&quot;? Seluruh catatan pembelian pada produk ini juga akan terhapus.">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete_produk"><input type="hidden" name="id_produk" value="<?= (int) $produk['id_produk'] ?>">
                            <?= bahan_return_fields($filterJenis, $q, $filterTanggal, $page) ?>
                            <button type="submit" class="row-btn row-btn--danger" title="Hapus produk" aria-label="Hapus produk <?= e((string) $produk['nama_produk']) ?>"><?= $iconDelete ?></button>
                        </form>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <p class="bahan-produk-empty">Belum ada produk terdaftar.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="toast" data-toast role="status" aria-live="polite"></div>
<script src="assets/js/app.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php require __DIR__ . '/includes/foot.php'; ?>
