<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_auth();
require __DIR__ . '/modules/titip_handler.php';

$iconEdit   = '<img src="assets/img/icons/edit.png" alt="Edit" width="16" height="16">';
$iconDelete = '<img src="assets/img/icons/hapus.png" alt="Hapus" width="16" height="16">';

$pageTitle  = 'Titip Jualan';
$bodyClass  = 'app-body';
$pageStyles = ['assets/css/app-core.css', 'assets/css/titip.css'];
$activeMenu = 'titip';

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

                <?php if ($errors && empty($openTitipModal)): ?>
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
                        <h1 class="page-title">Titip Jualan</h1>
                        <p class="page-sub">Catat barang titipan di warung atau mitra. Saat status Diambil, nominal otomatis menjadi kas masuk.</p>
                    </div>
                </div>

                <section class="metric-strip" aria-label="Ringkasan titip jualan">
                    <article class="metric-cell">
                        <span class="metric-cell__icon metric-cell__icon--blue" aria-hidden="true">
                            <span class="icon icon--titip"></span>
                        </span>
                        <div class="metric-cell__body">
                            <span class="metric-cell__label">Masih Dititip (<?= (int) $stats['total_dititip'] ?>)</span>
                            <strong class="metric-cell__value"><?= e(rupiah((float) $stats['nilai_dititip'])) ?></strong>
                        </div>
                    </article>

                    <article class="metric-cell">
                        <span class="metric-cell__icon metric-cell__icon--green" aria-hidden="true">
                            <span class="icon icon--keuangan"></span>
                        </span>
                        <div class="metric-cell__body">
                            <span class="metric-cell__label">Sudah Diambil (<?= (int) $stats['total_diambil'] ?>)</span>
                            <strong class="metric-cell__value"><?= e(rupiah((float) $stats['nilai_diambil'])) ?></strong>
                        </div>
                    </article>
                </section>

                <section class="panel titip-list-panel" aria-labelledby="daftar-titip-title">
                    <div class="panel__head titip-list-head">
                        <h2 class="panel__title" id="daftar-titip-title">Daftar Titip Jualan</h2>
                        <button type="button" class="btn-catat-titipan" data-open-modal="titip">
                            <img src="assets/img/icons/tambah.png" alt="" width="16" height="16">
                            <span>Catat Titipan</span>
                        </button>
                    </div>

                    <nav class="jenis-tabs" aria-label="Filter status titip jualan">
                        <a class="jenis-tab jenis-tab--semua<?= $filterStatus === '' ? ' is-active' : '' ?>" href="<?= e($tabUrl('')) ?>" <?= $filterStatus === '' ? 'aria-current="page"' : '' ?>>
                            <span>Semua</span>
                            <span class="jenis-tab__count"><?= (int) $stats['total_item'] ?></span>
                        </a>
                        <a class="jenis-tab jenis-tab--dititip<?= $filterStatus === 'dititip' ? ' is-active' : '' ?>" href="<?= e($tabUrl('dititip')) ?>" <?= $filterStatus === 'dititip' ? 'aria-current="page"' : '' ?>>
                            <span>Dititip</span>
                            <span class="jenis-tab__count"><?= (int) $stats['total_dititip'] ?></span>
                        </a>
                        <a class="jenis-tab jenis-tab--diambil<?= $filterStatus === 'diambil' ? ' is-active' : '' ?>" href="<?= e($tabUrl('diambil')) ?>" <?= $filterStatus === 'diambil' ? 'aria-current="page"' : '' ?>>
                            <span>Diambil</span>
                            <span class="jenis-tab__count"><?= (int) $stats['total_diambil'] ?></span>
                        </a>
                    </nav>

                    <form method="get" action="titip.php" class="filter-bar" role="search">
                        <?php if ($filterStatus !== ''): ?>
                            <input type="hidden" name="status" value="<?= e($filterStatus) ?>">
                        <?php endif; ?>

                        <div class="filter-field filter-field--grow">
                            <input type="text" name="q" value="<?= e($q) ?>" class="filter-control filter-control--plain" placeholder="Cari produk atau lokasi mitra..." aria-label="Cari produk atau lokasi mitra" autocomplete="off">
                        </div>

                        <input type="date" name="tanggal" value="<?= e($filterTanggal) ?>" class="filter-control filter-control--date" aria-label="Filter tanggal titip">

                        <button type="submit" class="filter-btn">Cari</button>

                        <?php if ($q !== '' || $filterStatus !== '' || $filterTanggal !== ''): ?>
                            <a class="filter-reset" href="titip.php">Reset</a>
                        <?php endif; ?>
                    </form>

                    <?php if ($rows): ?>
                        <div class="ledger-wrap titip-table-wrap">
                            <table class="ledger-table titip-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Produk &amp; Lokasi</th>
                                        <th>Status</th>
                                        <th class="is-right">Jumlah</th>
                                        <th class="is-right col-price">Harga Satuan</th>
                                        <th class="is-right">Total</th>
                                        <th class="is-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php
                                        $isDiambil = $row['status'] === 'diambil';
                                        $mapsLink  = titip_safe_maps_url($row['tautan_maps'] ?? null);
                                        ?>
                                        <tr>
                                            <td class="ledger-date">
                                                <span><?= e(tanggal_indonesia((string) $row['tanggal'])) ?></span>
                                                <?php if ($isDiambil && !empty($row['tanggal_diambil'])): ?>
                                                    <span class="titip-date-sub">Diambil: <?= e(tanggal_indonesia((string) $row['tanggal_diambil'])) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="titip-item__name"><?= e((string) $row['nama_produk']) ?></span>
                                                <span class="titip-item__loc">
                                                    <?= e((string) $row['nama_lokasi']) ?>
                                                    <?php if ($mapsLink !== null): ?>
                                                        &middot; <a class="titip-maps-link" href="<?= e($mapsLink) ?>" target="_blank" rel="noopener noreferrer">Maps</a>
                                                    <?php endif; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="ledger-badge ledger-badge--<?= $isDiambil ? 'diambil' : 'dititip' ?>">
                                                    <?= $isDiambil ? 'Diambil' : 'Dititip' ?>
                                                </span>
                                            </td>
                                            <td class="is-right titip-qty"><?= e(titip_format_jumlah((float) $row['jumlah'])) ?> <?= e((string) $row['satuan']) ?></td>
                                            <td class="is-right col-price"><?= e(rupiah((float) $row['harga_satuan'])) ?></td>
                                            <td class="is-right ledger-amount"><?= e(rupiah((float) $row['harga_total'])) ?></td>
                                            <td class="is-right">
                                                <div class="row-actions">
                                                    <?php if (!$isDiambil): ?>
                                                        <form method="post" action="titip.php" class="row-inline-form" data-confirm="Tandai titipan &quot;<?= e((string) $row['nama_produk']) ?>&quot; di &quot;<?= e((string) $row['nama_lokasi']) ?>&quot; sebagai Diambil? Nominal akan masuk ke kas.">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="mark_taken">
                                                            <input type="hidden" name="id_penitipan" value="<?= (int) $row['id_penitipan'] ?>">
                                                            <input type="hidden" name="return_status" value="<?= e($filterStatus) ?>">
                                                            <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                                            <input type="hidden" name="return_tanggal" value="<?= e($filterTanggal) ?>">
                                                            <input type="hidden" name="return_page" value="<?= (int) $page ?>">
                                                            <button type="submit" class="row-btn row-btn--success" title="Tandai sudah diambil" aria-label="Tandai <?= e((string) $row['nama_produk']) ?> sudah diambil">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <a class="row-btn" href="<?= e(titip_build_url(array_merge($filterParams, ['page' => $page, 'edit' => (int) $row['id_penitipan']]))) ?>" title="Ubah catatan" aria-label="Ubah catatan <?= e((string) $row['nama_produk']) ?>">
                                                        <?= $iconEdit ?>
                                                    </a>

                                                    <form method="post" action="titip.php" class="row-inline-form" data-confirm="Hapus catatan titip &quot;<?= e((string) $row['nama_produk']) ?>&quot; di &quot;<?= e((string) $row['nama_lokasi']) ?>&quot;? Kas masuk terkait juga akan dihapus.">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id_penitipan" value="<?= (int) $row['id_penitipan'] ?>">
                                                        <input type="hidden" name="return_status" value="<?= e($filterStatus) ?>">
                                                        <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                                        <input type="hidden" name="return_tanggal" value="<?= e($filterTanggal) ?>">
                                                        <input type="hidden" name="return_page" value="<?= (int) $page ?>">
                                                        <button type="submit" class="row-btn row-btn--danger" title="Hapus catatan" aria-label="Hapus catatan <?= e((string) $row['nama_produk']) ?>">
                                                            <?= $iconDelete ?>
                                                        </button>
                                                    </form>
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
                                <nav class="pager__links" aria-label="Navigasi halaman titip jualan">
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
                        <div class="titip-empty">
                            <strong><?= ($q !== '' || $filterStatus !== '' || $filterTanggal !== '') ? 'Tidak ada catatan titip jualan yang cocok' : 'Belum ada catatan titip jualan' ?></strong>
                            <span>
                                <?= ($q !== '' || $filterStatus !== '' || $filterTanggal !== '')
                                    ? 'Coba ubah kata kunci, status, atau tanggal filter.'
                                    : 'Catat barang titipan pertama Anda di warung atau mitra agar setoran dan kas masuk terpantau rapi.' ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/partials/titip_form.php'; ?>

<div class="toast" data-toast role="status" aria-live="polite"></div>

<script src="assets/js/app.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php require __DIR__ . '/includes/foot.php'; ?>
