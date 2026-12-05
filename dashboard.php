<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_auth();

$user = auth_user();

/* -------------------------------------------------------------------------
 * Data ringkasan (langsung dari database)
 * ---------------------------------------------------------------------- */

$userId    = (int) $user['id_user'];
$loadError = null;
$stats     = [
    'total_produk'    => 0,
    'total_pembelian' => 0,
    'penitipan_aktif' => 0,
    'saldo'           => 0,
];
$recent = [];

try {
    $statsStatement = db()->prepare(
        "SELECT
            (SELECT COUNT(*) FROM produk WHERE id_user = :id1) AS total_produk,
            (SELECT COUNT(*) FROM pembelian WHERE id_user = :id2) AS total_pembelian,
            (SELECT COUNT(*) FROM penitipan WHERE status = 'dititip' AND id_user = :id3) AS penitipan_aktif,
            (SELECT COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE -nominal END), 0)
                FROM transaksi WHERE id_user = :id4) AS saldo"
    );
    $statsStatement->execute([
        'id1' => $userId,
        'id2' => $userId,
        'id3' => $userId,
        'id4' => $userId,
    ]);
    $fetchedStats = $statsStatement->fetch();
    if (is_array($fetchedStats)) {
        $stats = $fetchedStats;
    }

    $recentStatement = db()->prepare(
        "SELECT tanggal, keterangan, jenis, nominal
         FROM transaksi
         WHERE id_user = ?
         ORDER BY tanggal DESC, id_transaksi DESC
         LIMIT 5"
    );
    $recentStatement->execute([$userId]);
    $recent = $recentStatement->fetchAll();
} catch (PDOException $e) {
    error_log('Gagal memuat data dashboard user #' . $userId . ': ' . $e->getMessage());
    $loadError = 'Sebagian data ringkasan gagal dimuat. Silakan muat ulang halaman.';
}

$storeName   = user_store_name($user);
$firstName   = explode(' ', trim((string) $user['nama']))[0] ?: (string) $user['nama'];
$initials    = user_initials((string) $user['nama']);
$logoUrl     = user_logo_url($user);
$heroLogo    = $logoUrl ?? 'img/logo-dagangin.png';
$heroLogoAlt = $logoUrl !== null ? 'Logo ' . $storeName : 'Logo Dagangin';

$menus = [
    [
        'label' => 'Profile',
        'desc'  => 'Data akun dan toko',
        'icon'  => 'profile',
        'tone'  => 'blue',
        'href'  => 'profile.php',
    ],
    [
        'label' => 'Bahan dan Perlengkapan',
        'desc'  => 'Stok dan belanja',
        'icon'  => 'bahan',
        'tone'  => 'green',
        'href'  => 'bahan.php',
    ],
    [
        'label' => 'Titip Jualan',
        'desc'  => 'Titipan di mitra',
        'icon'  => 'titip',
        'tone'  => 'blue',
        'href'  => 'titip.php',
    ],
    [
        'label' => 'Keuangan',
        'desc'  => 'Kas masuk & keluar',
        'icon'  => 'keuangan',
        'tone'  => 'green',
        'href'  => 'keuangan.php',
    ],
    [
        'label' => 'Laporan Jualan',
        'desc'  => 'Rekap penjualan',
        'icon'  => 'laporan',
        'tone'  => 'blue',
        'href'  => 'laporan.php',
    ],
];

$quickMenus = array_values(array_filter(
    $menus,
    static fn (array $menu): bool => $menu['icon'] !== 'profile'
));

$pageTitle  = 'Dashboard';
$bodyClass  = 'app-body';
$pageStyles = ['assets/css/app-core.css', 'assets/css/dashboard-profile.css'];
$activeMenu = 'dashboard';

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

        <?php if ($loadError !== null): ?>
            <div class="alert alert-error" role="alert"><?= e($loadError) ?></div>
        <?php endif; ?>

        <div class="page-head">
            <div>
                <h1 class="page-title">Dashboard</h1>
                <p class="page-sub">Ringkasan operasional toko, stok bahan, titip jualan, dan arus kas terkini.</p>
            </div>
        </div>

        <section class="ops-header" aria-label="Ringkasan toko dan saldo kas">
            <div class="ops-store">
                <div class="ops-store__logo-wrap">
                    <img
                        src="<?= e($heroLogo) ?>"
                        alt="<?= e($heroLogoAlt) ?>"
                        class="ops-store__logo<?= $logoUrl !== null ? ' ops-store__logo--brand' : '' ?>"
                    >
                </div>
                <div class="ops-store__info">
                    <span class="ops-store__kicker">Operasional Usaha</span>
                    <h2 class="ops-store__name"><?= e($storeName) ?></h2>
                    <?php if (!empty($user['lokasi_toko'])): ?>
                        <p class="ops-store__meta"><?= e((string) $user['lokasi_toko']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ops-cash">
                <span class="ops-cash__icon" aria-hidden="true">
                    <span class="icon icon--keuangan"></span>
                </span>
                <div class="ops-cash__body">
                    <span class="ops-cash__label">Saldo Kas Saat Ini</span>
                    <strong class="ops-cash__value"><?= e(rupiah($stats['saldo'])) ?></strong>
                </div>
            </div>
        </section>

        <section class="metric-strip" aria-label="Ringkasan operasional">
            <article class="metric-cell">
                <span class="metric-cell__icon metric-cell__icon--green" aria-hidden="true">
                    <span class="icon icon--bahan"></span>
                </span>
                <div class="metric-cell__body">
                    <span class="metric-cell__label">Produk Terdaftar</span>
                    <strong class="metric-cell__value"><?= (int) $stats['total_produk'] ?> produk</strong>
                </div>
            </article>

            <article class="metric-cell">
                <span class="metric-cell__icon metric-cell__icon--green" aria-hidden="true">
                    <span class="icon icon--titip"></span>
                </span>
                <div class="metric-cell__body">
                    <span class="metric-cell__label">Penitipan Aktif</span>
                    <strong class="metric-cell__value"><?= (int) $stats['penitipan_aktif'] ?> lokasi</strong>
                </div>
            </article>
        </section>

        <div class="dashboard-grid">
            <section class="panel" aria-labelledby="activity-title">
                <div class="panel__head">
                    <h2 class="panel__title" id="activity-title">Catatan Kas Terbaru</h2>
                    <span class="panel__hint">5 transaksi terakhir</span>
                </div>

                <div class="panel__body panel__body--flush">
                    <?php if ($recent): ?>
                        <div class="ledger-wrap">
                            <table class="ledger-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Keterangan</th>
                                        <th>Jenis</th>
                                        <th class="is-right">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent as $row): ?>
                                        <?php $isIncome = $row['jenis'] === 'masuk'; ?>
                                        <tr>
                                            <td class="ledger-date"><?= e(tanggal_indonesia($row['tanggal'])) ?></td>
                                            <td class="ledger-desc"><?= e($row['keterangan']) ?></td>
                                            <td>
                                                <span class="ledger-badge ledger-badge--<?= $isIncome ? 'in' : 'out' ?>">
                                                    <?= $isIncome ? 'Masuk' : 'Keluar' ?>
                                                </span>
                                            </td>
                                            <td class="is-right ledger-amount ledger-amount--<?= $isIncome ? 'in' : 'out' ?>">
                                                <?= $isIncome ? '+' : '−' ?><?= e(rupiah($row['nominal'])) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="activity__empty">
                            <strong>Belum ada transaksi</strong>
                            <span>Catatan pemasukan dan pengeluaran usaha akan tampil di sini.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="panel" aria-labelledby="menu-title">
                <div class="panel__head">
                    <h2 class="panel__title" id="menu-title">Akses Cepat</h2>
                    <span class="panel__hint">Modul operasional</span>
                </div>

                <div class="panel__body panel__body--flush">
                    <ul class="quick-list">
                        <?php foreach ($quickMenus as $menu): ?>
                            <li class="quick-list__li">
                                <a class="quick-item" href="<?= e($menu['href']) ?>"<?php if ($menu['href'] === '#'): ?> data-soon="<?= e($menu['label']) ?>"<?php endif; ?>>
                                    <span class="quick-item__icon quick-item__icon--<?= e($menu['tone']) ?>" aria-hidden="true">
                                        <span class="icon icon--<?= e($menu['icon']) ?>"></span>
                                    </span>
                                    <span class="quick-item__body">
                                        <span class="quick-item__title"><?= e($menu['label']) ?></span>
                                        <span class="quick-item__desc"><?= e($menu['desc']) ?></span>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </section>
        </div>
            </main>
        </div>
    </div>
</div>

<div class="toast" data-toast role="status" aria-live="polite"></div>

<script src="assets/js/app.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php require __DIR__ . '/includes/foot.php'; ?>
