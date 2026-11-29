/* ============================================================
   SANTRISEHAT — Modul Profil Saya & Ubah Password JS
============================================================ */

$(function () {

    // Toggle Password Visibility
    $(document).on('click', '.toggle-password', function () {
        var input = $($(this).attr('data-target'));
        var icon = $(this).find('i');

        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('bi-eye').addClass('bi-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('bi-eye-slash').addClass('bi-eye');
        }
    });

    // Handle Hash Fragment for Tab Switching (e.g. index.php#tab-password)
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

    // Submit Form Edit Profil
    $('#formEditProfil').on('submit', function (e) {
        e.preventDefault();
        var formData = $(this).serialize() + '&action=update_profil';

        $.ajax({
            url: 'simpan.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            beforeSend: function () {
                $('#btnSubmitProfil').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...');
            },
            success: function (res) {
                $('#btnSubmitProfil').prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i> Simpan Perubahan Profil');
                if (res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Profil Diperbarui!',
                        text: res.message,
                        timer: 1800,
                        showConfirmButton: false
                    }).then(function () { location.reload(); });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function () {
                $('#btnSubmitProfil').prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i> Simpan Perubahan Profil');
                Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
            }
        });
    });

    // Submit Form Ubah Password
    $('#formUbahPassword').on('submit', function (e) {
        e.preventDefault();

        var passLama = $('#password_lama').val();
        var passBaru = $('#password_baru').val();
        var passKonf = $('#konfirmasi_password').val();

        if (passBaru !== passKonf) {
            Swal.fire('Perhatian', 'Password baru dan konfirmasi password tidak cocok!', 'warning');
            return;
        }

        if (passBaru.length < 5) {
            Swal.fire('Perhatian', 'Password baru minimal harus 5 karakter!', 'warning');
            return;
        }

        var formData = $(this).serialize() + '&action=ubah_password';

        $.ajax({
            url: 'simpan.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            beforeSend: function () {
                $('#btnSubmitPassword').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Memproses...');
            },
            success: function (res) {
                $('#btnSubmitPassword').prop('disabled', false).html('<i class="bi bi-key-fill me-1"></i> Perbarui Password Saya');
                if (res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Password Berhasil Diubah!',
                        text: res.message,
                        timer: 1800,
                        showConfirmButton: false
                    }).then(function () { 
                        $('#formUbahPassword')[0].reset();
                        location.reload(); 
                    });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function () {
                $('#btnSubmitPassword').prop('disabled', false).html('<i class="bi bi-key-fill me-1"></i> Perbarui Password Saya');
                Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
            }
        });
    });

});
