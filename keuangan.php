<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_auth();
require __DIR__ . '/modules/keuangan_handler.php';

$iconEdit   = '<img src="assets/img/icons/edit.png" alt="Edit" width="16" height="16">';
$iconDelete = '<img src="assets/img/icons/hapus.png" alt="Hapus" width="16" height="16">';

$pageTitle  = 'Keuangan';
$bodyClass  = 'app-body';
$pageStyles = ['assets/css/app-core.css', 'assets/css/keuangan.css'];
$activeMenu = 'keuangan';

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

                <?php if ($errors && empty($openKeuanganModal)): ?>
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

                <div class="page-head">
                    <div>
                        <h1 class="page-title">Keuangan Toko</h1>
                        <p class="page-sub">Buku kas terpadu dari transaksi otomatis (pembelian &amp; titipan) serta catatan operasional manual.</p>
                    </div>
                </div>

                <section class="metric-strip keuangan-metrics" aria-label="Ringkasan kas toko">
                    <article class="metric-cell">
                        <span class="metric-cell__icon metric-cell__icon--green" aria-hidden="true">
                            <span class="icon icon--keuangan"></span>
                        </span>
                        <div class="metric-cell__body">
                            <span class="metric-cell__label">Total Pemasukan</span>
                            <strong class="metric-cell__value"><?= e(rupiah((float) $stats['total_masuk'])) ?></strong>
                        </div>
                    </article>

                    <article class="metric-cell">
                        <span class="metric-cell__icon metric-cell__icon--blue" aria-hidden="true">
                            <span class="icon icon--belanja"></span>
                        </span>
                        <div class="metric-cell__body">
                            <span class="metric-cell__label">Total Pengeluaran</span>
                            <strong class="metric-cell__value"><?= e(rupiah((float) $stats['total_keluar'])) ?></strong>
                        </div>
                    </article>

                    <article class="metric-cell">
                        <span class="metric-cell__icon metric-cell__icon--<?= $saldoKas >= 0 ? 'green' : 'blue' ?>" aria-hidden="true">
                            <span class="icon icon--laporan"></span>
                        </span>
                        <div class="metric-cell__body">
                            <span class="metric-cell__label">Saldo Kas Saat Ini</span>
                            <strong class="metric-cell__value"><?= ($saldoKas < 0 ? '-' : '') . e(rupiah(abs($saldoKas))) ?></strong>
                        </div>
                    </article>
                </section>

                <section class="panel keuangan-list-panel" aria-labelledby="daftar-keuangan-title">
                    <div class="panel__head keuangan-list-head">
                        <h2 class="panel__title" id="daftar-keuangan-title">Buku Kas</h2>
                        <button type="button" class="btn-catat-transaksi" data-open-modal="keuangan">
                            <img src="assets/img/icons/tambah.png" alt="" width="16" height="16">
                            <span>Catat Transaksi</span>
                        </button>
                    </div>

                    <nav class="jenis-tabs" aria-label="Filter jenis arus kas">
                        <a class="jenis-tab jenis-tab--semua<?= $filterJenis === '' ? ' is-active' : '' ?>" href="<?= e($tabUrl('')) ?>" <?= $filterJenis === '' ? 'aria-current="page"' : '' ?>>
                            <span>Semua</span>
                            <span class="jenis-tab__count"><?= (int) $stats['total_item'] ?></span>
                        </a>
                        <a class="jenis-tab jenis-tab--masuk<?= $filterJenis === 'masuk' ? ' is-active' : '' ?>" href="<?= e($tabUrl('masuk')) ?>" <?= $filterJenis === 'masuk' ? 'aria-current="page"' : '' ?>>
                            <span>Pemasukan</span>
                            <span class="jenis-tab__count"><?= (int) $stats['count_masuk'] ?></span>
                        </a>
                        <a class="jenis-tab jenis-tab--keluar<?= $filterJenis === 'keluar' ? ' is-active' : '' ?>" href="<?= e($tabUrl('keluar')) ?>" <?= $filterJenis === 'keluar' ? 'aria-current="page"' : '' ?>>
                            <span>Pengeluaran</span>
                            <span class="jenis-tab__count"><?= (int) $stats['count_keluar'] ?></span>
                        </a>
                    </nav>

                    <form method="get" action="keuangan.php" class="filter-bar" role="search">
                        <?php if ($filterJenis !== ''): ?>
                            <input type="hidden" name="jenis" value="<?= e($filterJenis) ?>">
                        <?php endif; ?>

                        <div class="filter-field filter-field--grow">
                            <input type="text" name="q" value="<?= e($q) ?>" class="filter-control filter-control--plain" placeholder="Cari keterangan atau kategori..." aria-label="Cari keterangan atau kategori" autocomplete="off">
                        </div>

                        <select name="sumber" class="filter-control" aria-label="Filter sumber transaksi">
                            <option value="">Semua sumber</option>
                            <option value="manual" <?= $filterSumber === 'manual' ? 'selected' : '' ?>>Manual</option>
                            <option value="otomatis" <?= $filterSumber === 'otomatis' ? 'selected' : '' ?>>Otomatis</option>
                        </select>

                        <input type="date" name="tanggal" value="<?= e($filterTanggal) ?>" class="filter-control filter-control--date" aria-label="Filter tanggal transaksi">

                        <button type="submit" class="filter-btn">Cari</button>

                        <?php if ($q !== '' || $filterJenis !== '' || $filterSumber !== '' || $filterTanggal !== ''): ?>
                            <a class="filter-reset" href="keuangan.php">Reset</a>
                        <?php endif; ?>
                    </form>

                    <?php if ($rows): ?>
                        <div class="ledger-wrap keuangan-table-wrap">
                            <table class="ledger-table keuangan-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Keterangan</th>
                                        <th>Jenis</th>
                                        <th class="is-right">Nominal</th>
                                        <th class="is-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php
                                        $isMasuk   = $row['jenis'] === 'masuk';
                                        $isManual  = $row['sumber'] === 'manual';
                                        $sourceUrl = null;
                                        if (!$isManual) {
                                            if (!empty($row['id_pembelian'])) {
                                                $sourceUrl = 'bahan.php?edit=' . (int) $row['id_pembelian'];
                                            } elseif (!empty($row['id_penitipan'])) {
                                                $sourceUrl = 'titip.php?edit=' . (int) $row['id_penitipan'];
                                            }
                                        }
                                        ?>
                                        <tr>
                                            <td class="ledger-date"><?= e(tanggal_indonesia((string) $row['tanggal'])) ?></td>
                                            <td>
                                                <span class="keuangan-item__desc"><?= e((string) $row['keterangan']) ?></span>
                                                <span class="keuangan-item__meta">
                                                    <span><?= e(keuangan_kategori_label((string) $row['kategori'])) ?></span>
                                                    &middot;
                                                    <span class="source-tag source-tag--<?= $isManual ? 'manual' : 'otomatis' ?>"><?= $isManual ? 'Manual' : 'Otomatis' ?></span>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="ledger-badge ledger-badge--<?= $isMasuk ? 'masuk' : 'keluar' ?>"><?= $isMasuk ? 'Masuk' : 'Keluar' ?></span>
                                            </td>
                                            <td class="is-right ledger-amount ledger-amount--<?= $isMasuk ? 'masuk' : 'keluar' ?>">
                                                <?= $isMasuk ? '+' : '-' ?> <?= e(rupiah((float) $row['nominal'])) ?>
                                            </td>
                                            <td class="is-right">
                                                <div class="row-actions">
                                                    <?php if ($isManual): ?>
                                                        <a class="row-btn" href="<?= e(keuangan_build_url(array_merge($filterParams, ['page' => $page, 'edit' => (int) $row['id_transaksi']]))) ?>" title="Ubah transaksi" aria-label="Ubah transaksi <?= e((string) $row['keterangan']) ?>">
                                                            <?= $iconEdit ?>
                                                        </a>

                                                        <form method="post" action="keuangan.php" class="row-delete" data-confirm="Hapus transaksi &quot;<?= e((string) $row['keterangan']) ?>&quot; dari buku kas?">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id_transaksi" value="<?= (int) $row['id_transaksi'] ?>">
                                                            <input type="hidden" name="return_jenis" value="<?= e($filterJenis) ?>">
                                                            <input type="hidden" name="return_sumber" value="<?= e($filterSumber) ?>">
                                                            <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                                            <input type="hidden" name="return_tanggal" value="<?= e($filterTanggal) ?>">
                                                            <input type="hidden" name="return_page" value="<?= (int) $page ?>">
                                                            <button type="submit" class="row-btn row-btn--danger" title="Hapus transaksi" aria-label="Hapus transaksi <?= e((string) $row['keterangan']) ?>">
                                                                <?= $iconDelete ?>
                                                            </button>
                                                        </form>
                                                    <?php elseif ($sourceUrl !== null): ?>
                                                        <a class="row-source-link" href="<?= e($sourceUrl) ?>" title="Kelola dari halaman asal">Sumber &rarr;</a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($totalPages > 1): ?>
                            <div class="pager">
                                <span class="pager__info">Halaman <?= (int) $page ?> dari <?= (int) $totalPages ?></span>
                                <nav class="pager__links" aria-label="Navigasi halaman buku kas">
                                    <?php if ($page > 1): ?>
                                        <a class="pager__link" href="<?= e($pageUrl($page - 1)) ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
                                    <?php endif; ?>
                                    <?php for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++): ?>
                                        <?php if ($pageNumber === $page): ?>
                                            <span class="pager__link is-current" aria-current="page"><?= (int) $pageNumber ?></span>
                                        <?php else: ?>
                                            <a class="pager__link" href="<?= e($pageUrl($pageNumber)) ?>"><?= (int) $pageNumber ?></a>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                    <?php if ($page < $totalPages): ?>
                                        <a class="pager__link" href="<?= e($pageUrl($page + 1)) ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
                                    <?php endif; ?>
                                </nav>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="keuangan-empty">
                            <strong><?= ($q !== '' || $filterJenis !== '' || $filterSumber !== '' || $filterTanggal !== '') ? 'Tidak ada transaksi yang cocok' : 'Belum ada catatan transaksi' ?></strong>
                            <span>
                                <?= ($q !== '' || $filterJenis !== '' || $filterSumber !== '' || $filterTanggal !== '')
                                    ? 'Coba ubah kata kunci, jenis, sumber, atau tanggal filter.'
                                    : 'Catat pemasukan atau pengeluaran operasional pertama Anda agar arus kas toko terpantau rapi.' ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/partials/keuangan_form.php'; ?>

<div class="toast" data-toast role="status" aria-live="polite"></div>

<script src="assets/js/app.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php require __DIR__ . '/includes/foot.php'; ?>
