<?php
declare(strict_types=1);
/** Modal form tambah/ubah transaksi manual pada halaman Keuangan. */
?>
<div class="keuangan-modal<?= !empty($openKeuanganModal) ? ' is-open' : '' ?>" id="modal-keuangan" role="dialog" aria-modal="true" aria-labelledby="form-keuangan-title">
    <div class="keuangan-modal__backdrop" data-close-modal="keuangan"></div>
    <div class="keuangan-modal__dialog">
        <div class="keuangan-modal__head">
            <div>
                <h2 class="panel__title" id="form-keuangan-title"><?= $isEditing ? 'Ubah Transaksi Manual' : 'Catat Transaksi Manual' ?></h2>
                <p class="keuangan-modal__sub"><?= $isEditing ? 'Perubahan langsung memperbarui saldo kas.' : 'Untuk biaya operasional, penjualan langsung, atau modal.' ?></p>
            </div>
            <button type="button" class="keuangan-modal__close" data-close-modal="keuangan" aria-label="Tutup form">&times;</button>
        </div>

        <?php if ($errors && !empty($openKeuanganModal)): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="keuangan.php" class="keuangan-form" id="form-keuangan">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id_transaksi" value="<?= (int) $form['id_transaksi'] ?>">
            <input type="hidden" name="return_jenis" value="<?= e($filterJenis) ?>">
            <input type="hidden" name="return_sumber" value="<?= e($filterSumber) ?>">
            <input type="hidden" name="return_q" value="<?= e($q) ?>">
            <input type="hidden" name="return_tanggal" value="<?= e($filterTanggal) ?>">
            <input type="hidden" name="return_page" value="<?= (int) $page ?>">

            <div class="form-group">
                <span class="form-label">Jenis Transaksi</span>
                <div class="jenis-outlined" role="radiogroup" aria-label="Jenis transaksi">
                    <label class="jenis-btn jenis-btn--green">
                        <input type="radio" name="jenis" value="masuk" <?= $form['jenis'] === 'masuk' ? 'checked' : '' ?> data-jenis-radio>
                        <span>Pemasukan</span>
                    </label>
                    <label class="jenis-btn jenis-btn--blue">
                        <input type="radio" name="jenis" value="keluar" <?= $form['jenis'] === 'keluar' ? 'checked' : '' ?> data-jenis-radio>
                        <span>Pengeluaran</span>
                    </label>
                </div>
            </div>

            <div class="keuangan-form-row keuangan-form-row--kat-tgl">
                <div class="form-group">
                    <label class="form-label" for="kategori">Kategori</label>
                    <select id="kategori" name="kategori" class="form-control<?= isset($errors['kategori']) ? ' is-invalid' : '' ?>">
                        <?php foreach ($allowedKategori as $kode => $label): ?>
                            <option value="<?= e($kode) ?>" <?= $form['kategori'] === $kode ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="tanggal">Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" class="form-control<?= isset($errors['tanggal']) ? ' is-invalid' : '' ?>" value="<?= e($form['tanggal']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
                </div>
            </div>

            <div class="keuangan-form-row keuangan-form-row--ket-nom">
                <div class="form-group">
                    <label class="form-label" for="keterangan">Keterangan</label>
                    <input type="text" id="keterangan" name="keterangan" class="form-control<?= isset($errors['keterangan']) ? ' is-invalid' : '' ?>" value="<?= e($form['keterangan']) ?>" maxlength="255" placeholder="Contoh: Bayar listrik warung &amp; gas" data-keterangan-input required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="nominal">Nominal (Rp)</label>
                    <input type="text" inputmode="decimal" id="nominal" name="nominal" class="form-control no-spinner<?= isset($errors['nominal']) ? ' is-invalid' : '' ?>" value="<?= e($form['nominal']) ?>" placeholder="50000" data-nominal-input required autocomplete="off">
                </div>
            </div>

            <div class="nominal-preview" aria-live="polite">
                <span>Ringkasan nominal</span>
                <strong data-nominal-preview>Rp 0</strong>
            </div>

            <div class="keuangan-form-actions">
                <?php if ($isEditing): ?>
                    <a class="btn-app-secondary" href="<?= e(keuangan_build_url(array_merge($filterParams, ['page' => $page]))) ?>">Batal</a>
                <?php else: ?>
                    <button type="button" class="btn-app-secondary" data-close-modal="keuangan">Batal</button>
                <?php endif; ?>
                <button type="submit" class="btn-app-primary"><?= $isEditing ? 'Simpan Perubahan' : 'Simpan Transaksi' ?></button>
            </div>

            <p class="form-note">Transaksi dari <strong>Bahan</strong> &amp; <strong>Titip Jualan</strong> tercatat otomatis dan dikelola dari halamannya masing-masing.</p>
        </form>
    </div>
</div>
