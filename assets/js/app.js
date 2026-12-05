/**
 * Skrip utama aplikasi Dagangin (gabungan app, bahan, dan laporan).
 */
(function () {
    'use strict';

    var parseNum = function (v) {
        var n = parseFloat(String(v || '').replace(',', '.').replace(/[^\d.-]/g, ''));
        return isFinite(n) ? n : NaN;
    };
    var formatRp = function (v) {
        var r = isFinite(v) && v > 0 ? Math.round(v) : 0;
        try { return 'Rp ' + r.toLocaleString('id-ID'); } catch (e) { return 'Rp ' + r; }
    };
    var fmtInput = function (n) {
        if (!isFinite(n) || n < 0) return '';
        return String(Math.round(n * 100) / 100);
    };

    // 1. Toggle tampil/sembunyikan password
    document.querySelectorAll('.toggle-password').forEach(function (btn) {
        var input = document.getElementById(btn.dataset.target || '');
        if (!input) return;
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            input.focus({ preventScroll: true });
            if (typeof input.setSelectionRange === 'function') {
                input.setSelectionRange(input.value.length, input.value.length);
            }
        });
    });

    // 2. Drawer menu mobile & toast notifikasi
    var sidebar = document.querySelector('[data-sidebar]');
    var overlay = document.querySelector('[data-overlay]');
    var toggle = document.querySelector('[data-menu-toggle]');
    var closeBtn = document.querySelector('[data-drawer-close]');
    var setDrawer = function (open) {
        if (!sidebar) return;
        sidebar.classList.toggle('is-open', open);
        if (overlay) overlay.classList.toggle('is-visible', open);
        if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.style.overflow = open ? 'hidden' : '';
    };
    if (toggle) toggle.addEventListener('click', function () { setDrawer(!(sidebar && sidebar.classList.contains('is-open'))); });
    if (overlay) overlay.addEventListener('click', function () { setDrawer(false); });
    if (closeBtn) closeBtn.addEventListener('click', function () { setDrawer(false); });

    var toast = document.querySelector('[data-toast]');
    var toastTimer = null;
    var showToast = function (msg) {
        if (!toast) return;
        toast.textContent = msg;
        toast.classList.add('is-visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () { toast.classList.remove('is-visible'); }, 2600);
    };
    document.querySelectorAll('[data-soon]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            showToast('Halaman ' + el.getAttribute('data-soon') + ' akan dibuat pada tahap berikutnya.');
        });
    });
    document.querySelectorAll('[data-toast-message]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (el.tagName === 'A') e.preventDefault();
            showToast(el.getAttribute('data-toast-message'));
        });
    });

    // 3. Modal umum ([data-open-modal], [data-close-modal], Escape)
    var modalMap = {
        pembelian: document.getElementById('modal-pembelian'),
        produk: document.getElementById('modal-produk'),
        titip: document.getElementById('modal-titip'),
        keuangan: document.getElementById('modal-keuangan')
    };
    document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var m = modalMap[btn.getAttribute('data-open-modal')];
            if (m) m.classList.add('is-open');
        });
    });
    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var m = modalMap[btn.getAttribute('data-close-modal')];
            if (m) m.classList.remove('is-open');
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        setDrawer(false);
        Object.keys(modalMap).forEach(function (k) { if (modalMap[k]) modalMap[k].classList.remove('is-open'); });
    });

    // 4. Pilihan produk baru & pratinjau total (Titip Jualan)
    var productSelect = document.querySelector('[data-product-select]');
    var newProductWrap = document.querySelector('[data-new-product-wrap]');
    var newProductInput = document.querySelector('[data-new-product-input]');
    var jumlahInput = document.querySelector('[data-jumlah]');
    var hargaInput = document.querySelector('[data-harga]');
    var totalPreview = document.querySelector('[data-total-preview]');
    var syncNewProduct = function (focus) {
        if (!productSelect || !newProductWrap) return;
        var isNew = productSelect.value === 'new';
        newProductWrap.classList.toggle('is-hidden', !isNew);
        if (newProductInput) {
            newProductInput.required = isNew;
            if (isNew && focus) newProductInput.focus();
        }
    };
    var updateTitipPreview = function () {
        if (!totalPreview) return;
        var j = Math.max(0, parseNum(jumlahInput ? jumlahInput.value : '') || 0);
        var h = Math.max(0, parseNum(hargaInput ? hargaInput.value : '') || 0);
        totalPreview.textContent = formatRp(j * h);
    };
    if (productSelect) {
        productSelect.addEventListener('change', function () { syncNewProduct(true); });
        syncNewProduct(false);
    }
    if (jumlahInput) jumlahInput.addEventListener('input', updateTitipPreview);
    if (hargaInput) hargaInput.addEventListener('input', updateTitipPreview);
    updateTitipPreview();

    // 5. Status Titipan -> tanggal diambil
    var statusRadios = document.querySelectorAll('[data-status-radio]');
    var takenWrap = document.querySelector('[data-taken-date-wrap]');
    var takenInput = document.querySelector('[data-taken-date-input]');
    var syncTaken = function () {
        if (!takenWrap) return;
        var checked = document.querySelector('[data-status-radio]:checked');
        var isDiambil = checked && checked.value === 'diambil';
        takenWrap.classList.toggle('is-hidden', !isDiambil);
        if (takenInput) takenInput.required = !!isDiambil;
    };
    if (statusRadios.length) {
        statusRadios.forEach(function (r) { r.addEventListener('change', syncTaken); });
        syncTaken();
    }

    // 6. Halaman Bahan: produk baru & kalkulasi dua arah
    var bSelect = document.getElementById('id_produk');
    var bWrap = document.getElementById('wrap-produk-baru');
    var bInput = document.getElementById('produk_baru');
    var syncBahanProduk = function (focus) {
        if (!bSelect || !bWrap) return;
        var isNew = bSelect.value === 'new';
        bWrap.classList.toggle('is-hidden', !isNew);
        bWrap.hidden = !isNew;
        if (bInput) {
            bInput.required = isNew;
            if (!isNew) bInput.value = '';
            else if (focus) bInput.focus();
        }
    };
    if (bSelect && bWrap) {
        bSelect.addEventListener('change', function () { syncBahanProduk(true); });
        syncBahanProduk(false);
    }

    var bJumlah = document.getElementById('jumlah');
    var bSatuan = document.getElementById('harga_satuan');
    var bTotal = document.getElementById('harga_total');
    var bPreview = document.getElementById('preview-total');
    if (bJumlah && bSatuan && bTotal && bPreview) {
        var lastPrice = 'satuan';
        var syncing = false;
        var syncPrices = function (src) {
            if (syncing) return;
            syncing = true;
            var j = parseNum(bJumlah.value), s = parseNum(bSatuan.value), t = parseNum(bTotal.value);
            if (src === 'satuan') {
                lastPrice = 'satuan';
                if (j > 0 && s >= 0) { bTotal.value = fmtInput(j * s); bPreview.textContent = formatRp(j * s); }
                else { if (bSatuan.value.trim() === '') bTotal.value = ''; bPreview.textContent = formatRp(0); }
            } else if (src === 'total') {
                lastPrice = 'total';
                if (j > 0 && t >= 0) { bSatuan.value = fmtInput(t / j); bPreview.textContent = formatRp(t); }
                else { if (bTotal.value.trim() === '') bSatuan.value = ''; bPreview.textContent = formatRp(t >= 0 ? t : 0); }
            } else if (lastPrice === 'total' && t >= 0 && j > 0) {
                bSatuan.value = fmtInput(t / j); bPreview.textContent = formatRp(t);
            } else if (j > 0 && s >= 0) {
                bTotal.value = fmtInput(j * s); bPreview.textContent = formatRp(j * s);
            } else { bPreview.textContent = formatRp(0); }
            syncing = false;
        };
        bSatuan.addEventListener('input', function () { syncPrices('satuan'); });
        bTotal.addEventListener('input', function () { syncPrices('total'); });
        bJumlah.addEventListener('input', function () { syncPrices('jumlah'); });
        bPreview.textContent = formatRp(parseNum(bTotal.value) || (parseNum(bJumlah.value) * parseNum(bSatuan.value)));
    }

    // 7. Halaman Keuangan: pratinjau nominal & placeholder keterangan
    var nomInput = document.querySelector('[data-nominal-input]');
    var nomPreview = document.querySelector('[data-nominal-preview]');
    var ketInput = document.querySelector('[data-keterangan-input]');
    var jenisRadios = document.querySelectorAll('[data-jenis-radio]');
    var updateNom = function () {
        if (nomPreview) nomPreview.textContent = formatRp(Math.max(0, parseNum(nomInput ? nomInput.value : '') || 0));
    };
    var syncKet = function () {
        if (!ketInput || !jenisRadios.length) return;
        var sel = document.querySelector('[data-jenis-radio]:checked');
        ketInput.placeholder = (sel && sel.value === 'masuk') ? 'Contoh: Penjualan langsung di lapak' : 'Contoh: Bayar listrik warung & gas';
    };
    if (jenisRadios.length) {
        jenisRadios.forEach(function (r) { r.addEventListener('change', syncKet); });
        syncKet();
    }
    if (nomInput) nomInput.addEventListener('input', updateNom);
    updateNom();

    // 8. Halaman Laporan: unduhan otomatis & validasi rentang tanggal
    var autoUnduh = document.querySelector('[data-auto-unduh]');
    if (autoUnduh) {
        window.setTimeout(function () { window.location.href = autoUnduh.getAttribute('href'); }, 400);
    }
    var lapForm = document.querySelector('[data-laporan-form]');
    if (lapForm) {
        var dDari = lapForm.querySelector('[name="dari"]'), dSampai = lapForm.querySelector('[name="sampai"]');
        if (dDari && dSampai) {
            var cekRentang = function () {
                dSampai.setCustomValidity((dDari.value && dSampai.value && dDari.value > dSampai.value) ? 'Tanggal akhir tidak boleh sebelum tanggal awal.' : '');
            };
            dDari.addEventListener('change', cekRentang);
            dSampai.addEventListener('change', cekRentang);
            cekRentang();
        }
    }

    // 9. Fokus error pertama, konfirmasi hapus, & pesan wajib HTML5 Bahasa Indonesia
    var firstInvalid = document.querySelector('.bahan-form .is-invalid, .keuangan-form .is-invalid, .titip-form .is-invalid');
    if (firstInvalid && typeof firstInvalid.focus === 'function') firstInvalid.focus();

    document.querySelectorAll('[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var msg = form.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) e.preventDefault();
        });
    });

    document.addEventListener('invalid', function (e) {
        var el = e.target;
        if (!el || typeof el.setCustomValidity !== 'function' || !el.validity) return;
        el.setCustomValidity('');
        if (el.validity.valueMissing) el.setCustomValidity('Kolom ini wajib diisi');
    }, true);
    var clearVal = function (e) {
        if (e.target && typeof e.target.setCustomValidity === 'function') e.target.setCustomValidity('');
    };
    document.addEventListener('input', clearVal, true);
    document.addEventListener('change', clearVal, true);
})();
