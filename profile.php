<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_auth();
require __DIR__ . '/modules/profile_handler.php';

$pageTitle  = 'Profile';
$bodyClass  = 'app-body';
$pageStyles = ['assets/css/app-core.css', 'assets/css/dashboard-profile.css'];
$activeMenu = 'profile';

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

        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="page-head">
            <div>
                <h1 class="page-title">Profile &amp; Brand</h1>
            </div>
        </div>

        <form method="post" action="profile.php" enctype="multipart/form-data" class="profile-form" novalidate>
            <?= csrf_field() ?>

            <div class="profile-grid">
                <section class="section profile-card" aria-labelledby="brand-section-title">
                    <div class="section__head">
                        <div>
                            <h2 class="section__title" id="brand-section-title">Identitas Brand / Toko</h2>
                            <span class="section__hint">Nama dan logo brand otomatis tampil di header kanan atas.</span>
                        </div>
                    </div>

                    <div class="brand-preview">
                        <div class="brand-preview__media">
                            <?php if ($logoUrl !== null): ?>
                                <img
                                    src="<?= e($logoUrl) ?>"
                                    alt="Logo <?= e($storeName) ?>"
                                    class="brand-preview__img"
                                    data-logo-preview
                                >
                                <span class="brand-preview__fallback is-hidden" data-logo-fallback><?= e($initials) ?></span>
                            <?php else: ?>
                                <img
                                    src=""
                                    alt="Pratinjau logo brand"
                                    class="brand-preview__img is-hidden"
                                    data-logo-preview
                                >
                                <span class="brand-preview__fallback" data-logo-fallback><?= e($initials) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="brand-preview__info">
                            <strong data-brand-preview-name><?= e($storeName) ?></strong>
                            <span><?= $lokasi_toko !== '' ? e($lokasi_toko) : 'Lokasi brand belum diisi' ?></span>

                            <div class="brand-preview__actions">
                                <label class="btn-upload" for="logo_toko">Pilih Logo Brand</label>
                                <input
                                    type="file"
                                    id="logo_toko"
                                    name="logo_toko"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="sr-only-input"
                                >
                                <?php if ($logoUrl !== null): ?>
                                    <label class="check-inline">
                                        <input type="checkbox" name="hapus_logo" value="1">
                                        <span>Hapus logo</span>
                                    </label>
                                <?php endif; ?>
                            </div>
                            <small class="form-help">Format PNG, JPG, atau WEBP (maksimal 2 MB).</small>
                        </div>
                    </div>

                    <div class="form-stack">
                        <div class="form-group">
                            <label class="form-label" for="nama_toko">Nama Brand / Toko</label>
                            <input
                                type="text"
                                id="nama_toko"
                                name="nama_toko"
                                class="form-control"
                                value="<?= e($nama_toko) ?>"
                                maxlength="150"
                                placeholder="Contoh: Warung Kue Nusantara"
                            >
                            <small class="form-help">Jika dikosongkan, header akan menampilkan nama pemilik.</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="lokasi_toko">Lokasi Brand</label>
                            <input
                                type="text"
                                id="lokasi_toko"
                                name="lokasi_toko"
                                class="form-control"
                                value="<?= e($lokasi_toko) ?>"
                                maxlength="255"
                                placeholder="Contoh: Jl. Melati No. 12, Bandung"
                            >
                        </div>
                    </div>
                </section>

                <section class="section profile-card" aria-labelledby="account-section-title">
                    <div class="section__head">
                        <div>
                            <h2 class="section__title" id="account-section-title">Informasi Akun</h2>
                            <span class="section__hint">Digunakan untuk masuk ke aplikasi Dagangin.</span>
                        </div>
                    </div>

                    <div class="form-stack">
                        <div class="form-group">
                            <label class="form-label" for="nama">Nama Pemilik</label>
                            <input
                                type="text"
                                id="nama"
                                name="nama"
                                class="form-control"
                                value="<?= e($nama) ?>"
                                maxlength="100"
                                autocomplete="name"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="email">Email</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control"
                                value="<?= e($email) ?>"
                                maxlength="150"
                                autocomplete="email"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="no_hp">No. Handphone</label>
                            <input
                                type="tel"
                                id="no_hp"
                                name="no_hp"
                                class="form-control"
                                value="<?= e($no_hp) ?>"
                                maxlength="20"
                                inputmode="tel"
                                autocomplete="tel"
                                placeholder="081234567890"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="password">Password</label>
                            <div class="input-with-action input-with-action--app">
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control"
                                    value="<?= e($passwordValue) ?>"
                                    minlength="6"
                                    maxlength="72"
                                    autocomplete="new-password"
                                    placeholder="<?= e($isLegacyHash ? 'Isi jika ingin mengganti password' : 'Minimal 6 karakter') ?>"
                                    <?php if (!$isLegacyHash): ?>required<?php endif; ?>
                                >
                                <button
                                    type="button"
                                    class="toggle-password toggle-password--app"
                                    data-target="password"
                                    aria-controls="password"
                                    aria-label="Tampilkan password"
                                    aria-pressed="false"
                                    title="Tampilkan password"
                                >
                                    <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                                        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                                        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                                        <line x1="1" y1="1" x2="23" y2="23"></line>
                                    </svg>
                                </button>
                            </div>
                            <small class="form-help">Klik ikon mata untuk melihat atau mengubah password.</small>
                        </div>
                    </div>
                </section>
            </div>

            <div class="profile-actions">
                <button type="submit" class="btn-save">Simpan Perubahan</button>
            </div>
        </form>
            </main>
        </div>
    </div>
</div>

<div class="toast" data-toast role="status" aria-live="polite"></div>

<script src="assets/js/app.js"></script>
<script>
(function () {
    'use strict';

    var fileInput = document.getElementById('logo_toko');
    var previewImg = document.querySelector('[data-logo-preview]');
    var fallback = document.querySelector('[data-logo-fallback]');
    var brandInput = document.getElementById('nama_toko');
    var ownerInput = document.getElementById('nama');
    var brandPreviewName = document.querySelector('[data-brand-preview-name]');

    if (fileInput && previewImg && fallback) {
        fileInput.addEventListener('change', function () {
            var file = fileInput.files && fileInput.files[0];
            if (!file) {
                return;
            }
            var reader = new FileReader();
            reader.onload = function (event) {
                previewImg.src = String(event.target && event.target.result || '');
                previewImg.classList.remove('is-hidden');
                fallback.classList.add('is-hidden');
            };
            reader.readAsDataURL(file);
        });
    }

    function syncPreviewName() {
        if (!brandPreviewName) {
            return;
        }
        var brandVal = brandInput ? brandInput.value.trim() : '';
        var ownerVal = ownerInput ? ownerInput.value.trim() : '';
        brandPreviewName.textContent = brandVal || ownerVal || 'Dagangin';
    }

    if (brandInput) {
        brandInput.addEventListener('input', syncPreviewName);
    }
    if (ownerInput) {
        ownerInput.addEventListener('input', syncPreviewName);
    }
})();
</script>
<?php require __DIR__ . '/includes/foot.php'; ?>
