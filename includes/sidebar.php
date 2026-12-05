<?php
declare(strict_types=1);

/**
 * Komponen sidebar navigasi utama aplikasi.
 * Membutuhkan variabel $activeMenu ('dashboard'|'bahan'|'titip'|'keuangan'|'laporan'|'profile').
 */
$activeMenu = $activeMenu ?? '';

$sidebarNavItems = [
    ['key' => 'dashboard', 'href' => 'dashboard.php', 'icon' => 'dashboard', 'label' => 'Dashboard'],
    ['key' => 'bahan',     'href' => 'bahan.php',     'icon' => 'bahan',     'label' => 'Bahan dan Perlengkapan'],
    ['key' => 'titip',     'href' => 'titip.php',     'icon' => 'titip',     'label' => 'Titip Jualan'],
    ['key' => 'keuangan',  'href' => 'keuangan.php',  'icon' => 'keuangan',  'label' => 'Keuangan'],
    ['key' => 'laporan',   'href' => 'laporan.php',   'icon' => 'laporan',   'label' => 'Laporan Jualan'],
];
?>
<aside class="sidebar" id="sidebar-menu" data-sidebar aria-label="Menu aplikasi">
    <div class="sidebar__head">
        <a class="sidebar__brand" href="dashboard.php">
            <img src="img/logo-dagangin.png" alt="Logo Dagangin" class="sidebar__logo" width="36" height="36">
            <span class="sidebar__brand-text">
                <span class="sidebar__brand-name">Dagangin</span>
            </span>
        </a>

        <button type="button" class="icon-btn sidebar__close" data-drawer-close aria-label="Tutup menu">
            <span class="icon icon--close" aria-hidden="true"></span>
        </button>
    </div>

    <nav class="nav" aria-label="Menu utama">
        <?php foreach ($sidebarNavItems as $item): ?>
            <?php $isActive = $activeMenu === $item['key']; ?>
            <a
                class="nav__item<?= $isActive ? ' is-active' : '' ?>"
                href="<?= e($item['href']) ?>"
                <?php if ($isActive): ?>aria-current="page"<?php endif; ?>
                <?php if ($item['href'] === '#'): ?>data-soon="<?= e($item['label']) ?>"<?php endif; ?>
            >
                <span class="icon icon--<?= e($item['icon']) ?>" aria-hidden="true"></span>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>

        <hr class="nav__divider">

        <a
            class="nav__item<?= $activeMenu === 'profile' ? ' is-active' : '' ?>"
            href="profile.php"
            <?php if ($activeMenu === 'profile'): ?>aria-current="page"<?php endif; ?>
        >
            <span class="icon icon--profile" aria-hidden="true"></span>
            <span>Profile</span>
        </a>

        <form method="post" action="logout.php" class="nav__logout-form">
            <?= csrf_field() ?>
            <button type="submit" class="nav__item nav__item--logout">
                <span class="icon icon--logout" aria-hidden="true"></span>
                <span>Keluar</span>
            </button>
        </form>
    </nav>

    <div class="sidebar__foot">Dagangin v1.0</div>
</aside>
