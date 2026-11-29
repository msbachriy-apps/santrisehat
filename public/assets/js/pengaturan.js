/* ============================================================
   SANTRISEHAT — Modul Pengaturan Sistem JS
============================================================ */

$(function () {

    // Handle Hash Fragment for Tab Switching (e.g. index.php#tab-reset)
    if (window.location.hash) {
        var hash = window.location.hash;
        if ($(hash + '-tab').length) {
            var tabBtn = document.querySelector(hash + '-tab');
            if (tabBtn) {
                var tab = new bootstrap.Tab(tabBtn);
                tab.show();
            }
        }
    }

    // Live Preview Logo Upload
    $('#inputLogo').on('change', function () {
        var file = this.files[0];
        if (file) {
            if (file.size > 2 * 1024 * 1024) {
                Swal.fire('Perhatian', 'Ukuran file logo maksimal 2MB!', 'warning');
                $(this).val('');
                return;
            }
            var reader = new FileReader();
            reader.onload = function (e) {
                $('#previewLogoImg').attr('src', e.target.result);
                $('#headerLogoPreview').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        }
    });

    // Live Preview Favicon Upload
    $('#inputFavicon').on('change', function () {
        var file = this.files[0];
        if (file) {
            if (file.size > 1 * 1024 * 1024) {
                Swal.fire('Perhatian', 'Ukuran file favicon maksimal 1MB!', 'warning');
                $(this).val('');
                return;
            }
            var reader = new FileReader();
            reader.onload = function (e) {
                $('#previewFaviconImg').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        }
    });

    // Form Submit Handler (Tab 1: Identitas)
    $('#formIdentitas').on('submit', function (e) {
        e.preventDefault();
        submitSettingsForm(new FormData(this), '#btnSubmitIdentitas', 'Identitas Poskestren');
    });

    // Form Submit Handler (Tab 2: Tarif)
    $('#formTarif').on('submit', function (e) {
        e.preventDefault();
        submitSettingsForm(new FormData(this), '#btnSubmitTarif', 'Tarif Layanan');
    });

    // Form Submit Handler (Tab 3: Logo & Branding)
    $('#formBranding').on('submit', function (e) {
        e.preventDefault();
        submitSettingsForm(new FormData(this), '#btnSubmitBranding', 'Logo & Branding');
    });

    function submitSettingsForm(formData, btnSelector, labelSuccess) {
        var btn = $(btnSelector);
        var originalText = btn.html();

        $.ajax({
            url: 'simpan.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function () {
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...');
            },
            success: function (res) {
                btn.prop('disabled', false).html(originalText);
                if (res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Pengaturan Disimpan!',
                        text: res.message || (labelSuccess + ' berhasil diperbarui.'),
                        timer: 1800,
                        showConfirmButton: false
                    }).then(function () {
                        location.reload();
                    });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function () {
                btn.prop('disabled', false).html(originalText);
                Swal.fire('Error', 'Gagal terhubung ke server atau format data tidak valid.', 'error');
            }
        });
    }

    // Handler Reset Data Pelayanan (With Password Confirmation)
    $('#btnResetPelayanan').on('click', function () {
        Swal.fire({
            title: 'Reset Seluruh Data Pelayanan?',
            html: '<p class="text-danger fw-bold mb-2">Tindakan ini akan mengosongkan antrean, riwayat pemeriksaan, rawat inap, surat, transaksi kasir, dan penyerahan apotek!</p>' +
                  '<p class="small text-muted mb-3">Master Santri, Obat, Penyakit, Tindakan, dan Akun User tetap <strong>AMAN (TIDAK DIHAPUS)</strong>.</p>' +
                  '<div class="text-start mb-2"><label class="form-label fw-bold small">Masukkan Password Admin Anda untuk Konfirmasi:</label></div>' +
                  '<input type="password" id="swalAdminPassword" class="form-control" placeholder="Password akun admin...">',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="bi bi-trash3-fill me-1"></i> Ya, Reset Data Pelayanan Sekarang',
            cancelButtonText: 'Batal',
            preConfirm: function () {
                var password = $('#swalAdminPassword').val();
                if (!password) {
                    Swal.showValidationMessage('Password Admin wajib diisi untuk otorisasi reset!');
                    return false;
                }
                return { password: password };
            }
        }).then(function (result) {
            if (!result.isConfirmed) return;

            var password = result.value.password;

            Swal.fire({
                title: 'Memproses Reset Data...',
                text: 'Mohon tunggu sejenak...',
                allowOutsideClick: false,
                didOpen: function () {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: 'simpan.php',
                type: 'POST',
                data: {
                    action: 'reset_pelayanan',
                    admin_password: password
                },
                dataType: 'json',
                success: function (res) {
                    if (res.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Reset Berhasil!',
                            text: res.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(function () {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                },
                error: function () {
                    Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
                }
            });
        });
    });

    // Handler Reset Master Data Santri (Admin Only)
    $('#btnResetSantriPengaturan').on('click', function () {
        Swal.fire({
            title: 'Hapus Permanen Seluruh Data Santri?',
            html: '<p class="text-danger fw-bold mb-2">PERINGATAN: Seluruh database santri akan dihapus permanen beserta seluruh riwayat periksa & pendaftaran!</p>' +
                  '<p class="small text-muted mb-3">Tindakan ini cocok dilakukan jika Anda ingin mengosongkan database sebelum mengimport data CSV santri resmi.</p>' +
                  '<div class="text-start mb-2"><label class="form-label fw-bold small text-dark">Masukkan Password Admin Anda untuk Konfirmasi:</label></div>' +
                  '<input type="password" id="swalAdminPasswordSantri" class="form-control" placeholder="Password akun admin...">',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="bi bi-trash3-fill me-1"></i> Ya, Hapus Seluruh Data Santri Sekarang',
            cancelButtonText: 'Batal',
            preConfirm: function () {
                var password = $('#swalAdminPasswordSantri').val();
                if (!password) {
                    Swal.showValidationMessage('Password Admin wajib diisi untuk otorisasi!');
                    return false;
                }
                return { password: password };
            }
        }).then(function (result) {
            if (!result.isConfirmed) return;

            var password = result.value.password;

            Swal.fire({
                title: 'Memproses Penghapusan Data Santri...',
                text: 'Mohon tunggu sejenak...',
                allowOutsideClick: false,
                didOpen: function () {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: 'simpan.php',
                type: 'POST',
                data: {
                    action: 'reset_santri',
                    admin_password: password
                },
                dataType: 'json',
                success: function (res) {
                    if (res.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Reset Santri Selesai!',
                            text: res.message,
                            confirmButtonColor: '#198754'
                        }).then(function () {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                },
                error: function () {
                    Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
                }
            });
        });
    });

});

