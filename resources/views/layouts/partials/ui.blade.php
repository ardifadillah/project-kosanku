{{--
    Komponen UX global dashboard Kosanku (Bootstrap 5):
    - toast notifikasi (sukses / gagal) yang hilang otomatis
    - modal konfirmasi generik untuk aksi berbahaya
    - ringkasan validasi + error inline + fokus field invalid pertama
    - submit loading / disabled (anti dobel klik)
    - tabel lebar -> kartu per baris di mobile
--}}

{{-- NOTIFIKASI POPUP (SweetAlert2) --}}
@php
    $swWelcome = session('login_welcome');
    $swError = session('error');
    $swValidation = $errors->any() && ! $swError ? $errors->first() : null;
    $swSuccess = session('success') && ! $swWelcome ? session('success') : null;
@endphp

@if ($swWelcome)
    <div id="sw-notif" hidden data-kind="welcome" data-title="Selamat Datang" data-text="{{ $swWelcome }}"></div>
@elseif ($swError)
    <div id="sw-notif" hidden data-kind="error" data-title="Gagal" data-text="{{ $swError }}"></div>
@elseif ($swValidation)
    <div id="sw-notif" hidden data-kind="validation" data-title="Periksa Kembali" data-text="{{ $swValidation }}"></div>
@elseif ($swSuccess)
    <div id="sw-notif" hidden data-kind="success" data-title="Berhasil" data-text="{{ $swSuccess }}"></div>
@endif

{{-- RINGKASAN VALIDASI --}}
@if ($errors->any())
    <div class="validation-summary" role="alert">
        <div class="validation-summary-head">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <strong>Periksa kembali isian berikut:</strong>
        </div>

        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- MODAL KONFIRMASI GENERIK --}}
<div class="modal fade"
     id="confirmModal"
     tabindex="-1"
     role="dialog"
     aria-labelledby="confirmModalTitle"
     aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmModalTitle">Konfirmasi</h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Tutup"></button>
            </div>

            <div class="modal-body" id="confirmModalBody">
                Apakah Anda yakin ingin melanjutkan?
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                    Batal
                </button>

                <button type="button" class="btn btn-danger-solid" id="confirmModalOk">
                    Ya, lanjutkan
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Popup notifikasi dipisah ke blok <script> sendiri agar syntax error
     atau kegagalan pada skrip UI lain tidak ikut mematikan notifikasi. --}}
<script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        'use strict';

        try {

        /* ----------------------------------------------------------
           Notifikasi popup SweetAlert2
           Sambutan login = kotak tengah (tombol Mulai),
           aksi = toast muncul dari atas (hilang otomatis)
           ---------------------------------------------------------- */
        var swNotif = document.getElementById('sw-notif');

        if (swNotif) {
            var kind = swNotif.dataset.kind || 'info';
            var isWelcome = kind === 'welcome';

            var swalConfig = {
                icon: isWelcome ? 'success'
                    : (kind === 'validation' ? 'warning'
                        : (kind === 'error' ? 'error' : 'success')),
                title: swNotif.dataset.title || 'Notifikasi',
                text: swNotif.dataset.text || '',
                customClass: { container: isWelcome ? 'kosanku-swal-welcome' : 'kosanku-swal-action' }
            };

            if (isWelcome) {
                // Sambutan login: kotak tengah, tunggu tombol Mulai diklik
                swalConfig.confirmButtonText = 'Mulai';
                swalConfig.allowOutsideClick = false;
                swalConfig.allowEscapeKey = false;
            } else {
                // Aksi: toast muncul dari atas, hilang otomatis
                swalConfig.toast = true;
                swalConfig.position = 'top';
                swalConfig.showConfirmButton = false;
                swalConfig.showCloseButton = true;
                // Pakai glyph bawaan SweetAlert2 (&times;) agar tombol X
                // tidak bergantung pada font ikon dan selalu terlihat.
                swalConfig.timer = kind === 'error' ? 8000 : 5000;
                swalConfig.timerProgressBar = true;
            }

            // Jika aset SweetAlert2 gagal dimuat, tetap tampilkan notifikasi
            // lewat alert bawaan agar pesan tidak hilang senyap.
            if (typeof Swal === 'undefined') {
                window.alert(
                    (swNotif.dataset.title || 'Notifikasi') + '\n'
                    + (swNotif.dataset.text || '')
                );
            } else {
                try {
                    Swal.fire(swalConfig);
                } catch (error) {
                    console.error('Kosanku Swal error:', error);
                    window.alert(
                        (swNotif.dataset.title || 'Notifikasi') + '\n'
                        + (swNotif.dataset.text || '')
                    );
                }
            }
        }

        } catch (error) {
            // Jangan biarkan notifikasi hilang senyap: tampilkan lewat alert
            // bawaan bila inisialisasi SweetAlert2 gagal.
            console.error('Kosanku notifikasi error:', error);

            var gagalNotif = document.getElementById('sw-notif');

            if (gagalNotif) {
                window.alert(
                    (gagalNotif.dataset.title || 'Notifikasi') + '\n'
                    + (gagalNotif.dataset.text || '')
                );
            }
        }
    })();
</script>

<script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        'use strict';

        /* Seluruh inisialisasi dibungkus dalam try/catch agar satu
           kesalahan tidak membuat seluruh halaman tidak merespons
           (misalnya modal tidak terbuka, tombol tidak bisa diklik). */
        try {

        /* ----------------------------------------------------------
           Ikon dekoratif: sembunyikan dari pembaca layar
           ---------------------------------------------------------- */
        document.querySelectorAll('i.bi').forEach(function (icon) {
            if (! icon.hasAttribute('aria-hidden') && ! icon.hasAttribute('aria-label')) {
                icon.setAttribute('aria-hidden', 'true');
            }
        });

        /* ----------------------------------------------------------
           Tabel lebar -> kartu per baris di layar kecil
           Label diambil otomatis dari <thead>.
           ---------------------------------------------------------- */
        document.querySelectorAll('table.table-cards').forEach(function (table) {
            var headers = Array.prototype.map.call(
                table.querySelectorAll('thead th'),
                function (th) {
                    return th.textContent.trim();
                }
            );

            table.querySelectorAll('tbody tr').forEach(function (row) {
                Array.prototype.forEach.call(row.children, function (cell, index) {
                    if (cell.tagName !== 'TD' || cell.hasAttribute('colspan')) {
                        return;
                    }

                    var label = headers[index] || '';

                    if (label) {
                        cell.setAttribute('data-label', label);
                    }
                });
            });
        });

        /* ----------------------------------------------------------
           Fokus otomatis ke field pertama yang tidak valid.
           Bila field ada di modal, modal dibuka lebih dulu.
           ---------------------------------------------------------- */
        var firstInvalid = document.querySelector('.is-invalid');

        if (firstInvalid) {
            var invalidModal = firstInvalid.closest('.modal');

            if (invalidModal) {
                var instance = bootstrap.Modal.getOrCreateInstance(invalidModal);
                instance.show();
            }

            window.setTimeout(function () {
                firstInvalid.focus({ preventScroll: false });
            }, 300);
        }

        /* ----------------------------------------------------------
           Buka modal otomatis saat validasi gagal
           (form mengirim hidden input _form)
           ---------------------------------------------------------- */
        document.querySelectorAll('.modal[data-auto-open="true"]').forEach(function (modal) {
            bootstrap.Modal.getOrCreateInstance(modal).show();
        });

        /* ----------------------------------------------------------
           Modal konfirmasi untuk form berbahaya
           Pakai atribut: data-confirm="pesan"
           ---------------------------------------------------------- */
        var pendingForm = null;
        var confirmModal = document.getElementById('confirmModal');
        var confirmTitle = document.getElementById('confirmModalTitle');
        var confirmBody = document.getElementById('confirmModalBody');
        var confirmOk = document.getElementById('confirmModalOk');
        var confirmInstance = confirmModal
            ? bootstrap.Modal.getOrCreateInstance(confirmModal)
            : null;

        document.addEventListener('submit', function (event) {
            var form = event.target;

            // Tombol WhatsApp: jangan submits form biasa. Redirect 302 ke
            // wa.me diblokir CSP form-action pada Chrome, sehingga tab berhenti
            // di /admin/tagihan/kirim/{id}. Kirim lewat fetch lalu buka wa.me.
            if (form.dataset.waForm !== undefined) {
                event.preventDefault();
                bukaWhatsapp(form);
                return;
            }

            if (form.dataset.confirm && form.dataset.confirmed !== '1') {
                event.preventDefault();

                pendingForm = form;

                if (confirmTitle) {
                    confirmTitle.textContent = form.dataset.confirmTitle || 'Konfirmasi';
                }

                if (confirmBody) {
                    confirmBody.textContent = form.dataset.confirm;
                }

                if (confirmOk) {
                    confirmOk.textContent = form.dataset.confirmOk || 'Ya, lanjutkan';
                    confirmOk.className = 'btn ' + (form.dataset.confirmVariant === 'primary'
                        ? 'btn-primary'
                        : 'btn-danger-solid');
                }

                if (confirmInstance) {
                    confirmInstance.show();
                }

                return;
            }

            lockSubmitButton(form);
        }, true);

        if (confirmOk) {
            confirmOk.addEventListener('click', function () {
                if (! pendingForm) {
                    return;
                }

                if (confirmInstance) {
                    confirmInstance.hide();
                }

                pendingForm.dataset.confirmed = '1';
                pendingForm.requestSubmit();

                pendingForm = null;
            });
        }

        function lockSubmitButton(form) {
            var buttons = form.querySelectorAll('button[type="submit"]');

            buttons.forEach(function (button) {
                if (button.dataset.loading === '1') {
                    return;
                }

                button.dataset.loading = '1';
                button.dataset.originalHtml = button.innerHTML;
                button.disabled = true;
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');

                var label = button.dataset.loadingText || 'Memproses...';

                button.innerHTML = '<span class="btn-spinner" aria-hidden="true"></span> ' + label;
            });
        }

        /* ----------------------------------------------------------
           Buka WhatsApp tanpa menampilkan URL internal di address bar.
           Server menyimpan pengingat lalu mengembalikan JSON { url }.
           Tab kosong dibuka sinkron (saat klik) agar popup tidak diblokir.
           ---------------------------------------------------------- */
        function bukaWhatsapp(form) {
            var tombol = form.querySelectorAll('button[type="submit"]');
            var popup = window.open('about:blank', '_blank');

            tombol.forEach(function (button) {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            });

            fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form)
            })
                .then(function (response) {
                    return response.json().catch(function () { return {}; });
                })
                .then(function (data) {
                    if (data.url) {
                        if (popup) {
                            popup.opener = null;
                            popup.location.replace(data.url);
                        } else {
                            window.location.href = data.url;
                        }

                        return;
                    }

                    if (popup) {
                        popup.close();
                    }

                    tampilkanGagal(data.message || 'Gagal membuka WhatsApp.');
                })
                .catch(function () {
                    if (popup) {
                        popup.close();
                    }

                    tampilkanGagal('Gagal membuka WhatsApp. Periksa koneksi lalu coba lagi.');
                })
                .then(function () {
                    tombol.forEach(function (button) {
                        button.disabled = false;
                        button.removeAttribute('aria-busy');
                    });
                });
        }

        function tampilkanGagal(pesan) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top',
                    icon: 'error',
                    title: 'Gagal',
                    text: pesan,
                    timer: 8000,
                    timerProgressBar: true,
                    showConfirmButton: false
                });

                return;
            }

            window.alert(pesan);
        }

        /* ----------------------------------------------------------
           Tabs: aktifkan tab dari hash (#tab-...)
           ---------------------------------------------------------- */
        if (window.location.hash) {
            var tabTrigger = document.querySelector(
                '[data-bs-toggle="tab"][href="' + window.location.hash + '"]'
            );

            if (tabTrigger) {
                bootstrap.Tab.getOrCreateInstance(tabTrigger).show();
            }
        }
        } catch (error) {
            // Jika inisialisasi gagal, coba tampilkan pesan agar halaman
            // tidak terasa "mati" tanpa alasan.
            console.error('Kosanku UI init error:', error);
        }
    })();
</script>
