<?php
declare(strict_types=1);

/**
 * Komponen topbar aplikasi.
 * Membutuhkan $logoUrl, $storeName, $initials, dan $firstName (disiapkan fallback aman).
 */
$topbarUser = $user ?? (function_exists('auth_user') ? auth_user() : null);
if (!isset($storeName)) {
    $storeName = is_array($topbarUser) && function_exists('user_store_name')
        ? user_store_name($topbarUser)
        : 'Dagangin';
}
if (!isset($logoUrl)) {
    $logoUrl = is_array($topbarUser) && function_exists('user_logo_url')
        ? user_logo_url($topbarUser)
        : null;
}
if (!isset($initials)) {
    $initials = function_exists('user_initials')
        ? user_initials((string) $storeName)
        : 'D';
}
if (!isset($firstName)) {
    $rawName   = is_array($topbarUser) ? trim((string) ($topbarUser['nama'] ?? '')) : '';
    $parts     = $rawName !== '' ? (preg_split('/\s+/u', $rawName) ?: []) : [];
    $firstName = $parts[0] ?? (string) $storeName;
}
?>
<header class="topbar">
    <div class="topbar__left">
        <button
            type="button"
            class="icon-btn menu-toggle"
            data-menu-toggle
            aria-label="Buka menu"
            aria-controls="sidebar-menu"
            aria-expanded="false"
        >
            <span class="icon icon--menu" aria-hidden="true"></span>
        </button>

        <a class="brand" href="dashboard.php" aria-label="Dagangin - Dashboard">
            <img src="img/logo-dagangin.png" alt="" class="brand__logo" width="32" height="32">
            <span class="brand__text">
                <span class="brand__name">DAGANGIN</span>
                <span class="brand__tag">Catat usaha, jadi mudah</span>
            </span>
        </a>
    </div>

    <div class="topbar__right">
        <button
            type="button"
            class="icon-btn"
            data-toast-message="Belum ada notifikasi baru."
            aria-label="Notifikasi"
        >
            <span class="icon icon--bell" aria-hidden="true"></span>
            <span class="notif-dot" aria-hidden="true"></span>
        </button>

        <a class="store" href="profile.php" title="Buka profil toko">
            <?php if ($logoUrl !== null): ?>
                <img src="<?= e($logoUrl) ?>" alt="Logo <?= e($storeName) ?>" class="store__avatar store__avatar--img">
            <?php else: ?>
                <span class="store__avatar" aria-hidden="true"><?= e($initials) ?></span>
            <?php endif; ?>
            <span class="store__meta">
                <span class="store__name"><?= e($firstName) ?></span>
                <span class="store__role">Pemilik</span>
            </span>
        </a>
    </div>
</header>
