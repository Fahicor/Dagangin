<div class="titip-modal<?= !empty($openTitipModal) ? ' is-open' : '' ?>" id="modal-titip" role="dialog" aria-modal="true" aria-labelledby="form-titip-title">
    <div class="titip-modal__backdrop" data-close-modal="titip"></div>
    <div class="titip-modal__dialog">
        <div class="titip-modal__head">
            <div>
                <h2 class="panel__title" id="form-titip-title"><?= $isEditing ? 'Ubah Catatan Titipan' : 'Catat Titipan' ?></h2>
                <p class="titip-modal__sub"><?= $isEditing ? 'Perubahan status & nominal otomatis menyinkronkan kas.' : 'Isi produk, lokasi mitra, dan rincian titipan.' ?></p>
            </div>
            <button type="button" class="titip-modal__close" data-close-modal="titip" aria-label="Tutup form">&times;</button>
        </div>

        <?php if ($errors && !empty($openTitipModal)): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="titip.php" class="titip-form" id="form-titip">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id_penitipan" value="<?= (int) $form['id_penitipan'] ?>">
            <input type="hidden" name="return_status" value="<?= e($filterStatus) ?>">
            <input type="hidden" name="return_q" value="<?= e($q) ?>">
            <input type="hidden" name="return_tanggal" value="<?= e($filterTanggal) ?>">
            <input type="hidden" name="return_page" value="<?= (int) $page ?>">

            <div class="titip-form-row titip-form-row--produk-tgl">
                <div class="form-group">
                    <label class="form-label" for="id_produk">Produk yang Dititipkan</label>
                    <select id="id_produk" name="id_produk" class="form-control<?= isset($errors['produk']) ? ' is-invalid' : '' ?>" data-product-select>
                        <?php foreach ($products as $product): ?>
                            <option value="<?= (int) $product['id_produk'] ?>" <?= (string) $form['id_produk'] === (string) $product['id_produk'] ? 'selected' : '' ?>>
                                <?= e((string) $product['nama_produk']) ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="new" <?= $form['id_produk'] === 'new' ? 'selected' : '' ?>>+ Produk baru&hellip;</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="tanggal">Tanggal Titip</label>
                    <input type="date" id="tanggal" name="tanggal" class="form-control<?= isset($errors['tanggal']) ? ' is-invalid' : '' ?>" value="<?= e($form['tanggal']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
                </div>
            </div>

            <div class="form-group<?= $form['id_produk'] === 'new' ? '' : ' is-hidden' ?>" data-new-product-wrap>
                <label class="form-label" for="produk_baru">Nama Produk Baru</label>
                <input type="text" id="produk_baru" name="produk_baru" class="form-control<?= isset($errors['produk']) ? ' is-invalid' : '' ?>" value="<?= e($form['produk_baru']) ?>" maxlength="100" placeholder="Contoh: Salad Buah" data-new-product-input>
            </div>

            <div class="titip-form-row titip-form-row--equal">
                <div class="form-group">
                    <label class="form-label" for="nama_lokasi">Nama Lokasi / Mitra</label>
                    <input type="text" id="nama_lokasi" name="nama_lokasi" class="form-control<?= isset($errors['nama_lokasi']) ? ' is-invalid' : '' ?>" value="<?= e($form['nama_lokasi']) ?>" maxlength="150" placeholder="Contoh: Warung Bu Siti" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="tautan_maps">Tautan Google Maps <span class="label-optional">(opsional)</span></label>
                    <input type="url" id="tautan_maps" name="tautan_maps" class="form-control<?= isset($errors['tautan_maps']) ? ' is-invalid' : '' ?>" value="<?= e($form['tautan_maps']) ?>" maxlength="500" placeholder="https://maps.google.com/...">
                </div>
            </div>

            <div class="titip-form-row">
                <div class="form-group">
                    <label class="form-label" for="jumlah">Jumlah</label>
                    <input type="text" inputmode="decimal" id="jumlah" name="jumlah" class="form-control no-spinner<?= isset($errors['jumlah']) ? ' is-invalid' : '' ?>" value="<?= e($form['jumlah']) ?>" placeholder="10" data-jumlah required autocomplete="off">
                </div>
                <div class="form-group">
                    <label class="form-label" for="satuan">Satuan</label>
                    <input type="text" id="satuan" name="satuan" class="form-control<?= isset($errors['satuan']) ? ' is-invalid' : '' ?>" value="<?= e($form['satuan']) ?>" maxlength="20" placeholder="Contoh: pcs, pack, dll" required>
                </div>
            </div>

            <div class="titip-form-row titip-form-row--harga-status">
                <div class="form-group">
                    <label class="form-label" for="harga_satuan">Harga Satuan (Rp)</label>
                    <input type="text" inputmode="decimal" id="harga_satuan" name="harga_satuan" class="form-control no-spinner<?= isset($errors['harga_satuan']) ? ' is-invalid' : '' ?>" value="<?= e($form['harga_satuan']) ?>" placeholder="12000" data-harga required autocomplete="off">
                </div>
                <div class="form-group">
                    <span class="form-label">Status Titipan</span>
                    <div class="status-outlined" role="radiogroup" aria-label="Status titipan">
                        <label class="status-btn status-btn--blue">
                            <input type="radio" name="status" value="dititip" <?= $form['status'] === 'dititip' ? 'checked' : '' ?> data-status-radio>
                            <span>Dititip</span>
                        </label>
                        <label class="status-btn status-btn--green">
                            <input type="radio" name="status" value="diambil" <?= $form['status'] === 'diambil' ? 'checked' : '' ?> data-status-radio>
                            <span>Diambil</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-group<?= $form['status'] === 'diambil' ? '' : ' is-hidden' ?>" data-taken-date-wrap>
                <label class="form-label" for="tanggal_diambil">Tanggal Diambil / Lunas</label>
                <input type="date" id="tanggal_diambil" name="tanggal_diambil" class="form-control<?= isset($errors['tanggal_diambil']) ? ' is-invalid' : '' ?>" value="<?= e($form['tanggal_diambil']) ?>" max="<?= e(date('Y-m-d')) ?>" data-taken-date-input>
            </div>

            <div class="total-preview" aria-live="polite">
                <span>Perkiraan total</span>
                <strong data-total-preview>Rp 0</strong>
            </div>

            <div class="titip-form-actions">
                <?php if ($isEditing): ?>
                    <a class="btn-app-secondary" href="<?= e(titip_build_url(array_merge($filterParams, ['page' => $page]))) ?>">Batal</a>
                <?php else: ?>
                    <button type="button" class="btn-app-secondary" data-close-modal="titip">Batal</button>
                <?php endif; ?>
                <button type="submit" class="btn-app-primary"><?= $isEditing ? 'Simpan Perubahan' : 'Simpan Titipan' ?></button>
            </div>

            <p class="form-note">Kas masuk otomatis dicatat ke buku keuangan saat status titipan menjadi <strong>Diambil</strong>.</p>
        </form>
    </div>
</div>
