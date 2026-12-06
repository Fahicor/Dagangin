<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_guest();
require __DIR__ . '/modules/reset_password_handler.php';

$pageTitle = 'Reset Password';
require __DIR__ . '/includes/head.php';
?>
<main class="auth-wrap">
    <section class="auth-card auth-card--register" aria-labelledby="reset-title">
        <h1 class="auth-title" id="reset-title">Reset Password</h1>

        <form method="post" action="reset_password.php" data-reset-password-form novalidate>
            <?= csrf_field() ?>

            <?php if ($errors): ?>
                <div class="alert alert-error" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="field">
                <label for="identifier">Nama / Email / No. Handphone</label>
                <input
                    type="text"
                    id="identifier"
                    name="identifier"
                    value="<?= e($identifier) ?>"
                    maxlength="150"
                    autocomplete="username"
                    placeholder="Budi Santoso / nama@email.com / 081234567890"
                    autofocus
                    required
                >
            </div>

            <div class="field">
                <label for="password">Password Baru</label>
                <div class="input-with-action">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="6"
                        maxlength="72"
                        autocomplete="new-password"
                        placeholder="Minimal 6 karakter"
                        required
                    >
                    <button
                        type="button"
                        class="toggle-password"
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
            </div>

            <div class="field">
                <label for="password_confirm">Konfirmasi Password Baru</label>
                <div class="input-with-action">
                    <input
                        type="password"
                        id="password_confirm"
                        name="password_confirm"
                        minlength="6"
                        maxlength="72"
                        autocomplete="new-password"
                        placeholder="Ulangi password baru"
                        data-match-target="password"
                        required
                    >
                    <button
                        type="button"
                        class="toggle-password"
                        data-target="password_confirm"
                        aria-controls="password_confirm"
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
            </div>

            <button type="submit" class="btn-primary">Simpan Password</button>

            <p class="auth-switch">Ingat Password Anda ? <a href="login.php">Masuk Disini</a></p>
            <p class="auth-switch">Belum Punya Akun ? <a href="register.php">Daftar Disini</a></p>
        </form>
    </section>
</main>
<script src="assets/js/app.js"></script>
<?php require __DIR__ . '/includes/foot.php'; ?>
