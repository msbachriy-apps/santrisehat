/* ============================================================
   SANTRISEHAT — Modul Apotek & Farmasi JS
   DataTables, Dynamic Medicine Rows, Real-Time Stock & SweetAlert2
============================================================ */

$(function () {
    'use strict';

    // Konfigurasi Standar Bahasa DataTables
    var dtLanguage = {
        search: 'Cari:',
        searchPlaceholder: 'Ketik untuk mencari...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
        infoEmpty: 'Tidak ada data tersedia',
        infoFiltered: '(disaring dari _MAX_ total data)',
        zeroRecords: 'Tidak ada data yang cocok',
        paginate: {
            first: 'Pertama',
            last: 'Terakhir',
            next: '›',
            previous: '‹'
        }
    };

    var defaultDtOptions = {
        responsive: true,
        autoWidth: false,
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
        language: dtLanguage
    };

    // 1. Inisialisasi DataTables Antrean Apotek
    if ($('#tableApotek').length && !$.fn.DataTable.isDataTable('#tableApotek')) {
        $('#tableApotek').DataTable($.extend({}, defaultDtOptions, {
            order: [[0, 'asc']],
            columnDefs: [{ targets: [0, 7], orderable: false }]
        }));
    }

    // 2. Inisialisasi DataTables Draft Kasir
    if ($('#tableDraftApotek').length && !$.fn.DataTable.isDataTable('#tableDraftApotek')) {
        $('#tableDraftApotek').DataTable($.extend({}, defaultDtOptions, {
            order: [[0, 'asc']],
            columnDefs: [{ targets: [0, 7], orderable: false }]
        }));
    }

    // 3. Inisialisasi DataTables Riwayat Penyerahan Obat
    if ($('#tableRiwayatApotek').length && !$.fn.DataTable.isDataTable('#tableRiwayatApotek')) {
        $('#tableRiwayatApotek').DataTable($.extend({}, defaultDtOptions, {
            order: [[5, 'desc']],
            columnDefs: [{ targets: [0, 7], orderable: false }]
        }));
    }

    // 4. Inisialisasi DataTables Monitoring Stok Obat
    if ($('#tableStokObat').length && !$.fn.DataTable.isDataTable('#tableStokObat')) {
        $('#tableStokObat').DataTable($.extend({}, defaultDtOptions, {
            pageLength: 10,
            order: [[3, 'asc']]
        }));
    }

    // 5. Buka Modal Detail Resep & Penyerahan Obat
    $(document).on('click', '.btnDetail', function () {
        var id = $(this).data('id');
        if (!id) return;

        $('#modalDetailBody').html(
            '<div class="text-center py-4 text-muted">' +
            '<div class="spinner-border text-success" role="status"></div>' +
            '<p class="mt-2 mb-0">Memuat detail resep obat...</p>' +
            '</div>'
        );

        var mdEl = document.getElementById('modalDetail');
        if (mdEl) {
            var modalInstance = bootstrap.Modal.getInstance(mdEl);
            if (!modalInstance) {
                modalInstance = new bootstrap.Modal(mdEl);
            }
            modalInstance.show();
        }

        $.ajax({
            url: 'detail.php',
            type: 'GET',
            data: { id: id },
            success: function (html) {
                $('#modalDetailBody').html(html);
            },
            error: function () {
                $('#modalDetailBody').html('<div class="alert alert-danger mb-0">Gagal memuat detail resep dari server.</div>');
            }
        });
    });

    // 6. Dynamic Row Tambah Item Obat untuk Pemotongan Stok
    var rowCounter = 1;
    $(document).on('click', '#btnTambahRowObat', function () {
        var $firstRow = $('#containerItemObat .item-obat-row:first');
        if (!$firstRow.length) return;

        var $newRow = $firstRow.clone();
        $newRow.find('select').attr('name', 'items[' + rowCounter + '][id_obat]').val('');
        $newRow.find('.input-qty').attr('name', 'items[' + rowCounter + '][jumlah]').val('');
        $newRow.find('.label-satuan').text('Pcs');
        $newRow.find('.btnHapusRowObat').removeClass('d-none');

        $('#containerItemObat').append($newRow);
        rowCounter++;
    });

    // 7. Hapus Row Item Obat
    $(document).on('click', '.btnHapusRowObat', function () {
        if ($('#containerItemObat .item-obat-row').length > 1) {
            $(this).closest('.item-obat-row').remove();
        }
    });

    // 8. Update Label Satuan Obat Otomatis Saat Obat Dipilih
    $(document).on('change', '.select-obat-item', function () {
        var $selectedOption = $(this).find(':selected');
        var satuan = $selectedOption.data('satuan') || 'Pcs';
        var stok = $selectedOption.data('stok');

        var $row = $(this).closest('.item-obat-row');
        $row.find('.label-satuan').text(satuan);
        
        if (stok !== undefined) {
            $row.find('.input-qty').attr('max', stok);
        }
    });

    // 9. Submit Form Penyerahan Obat & Pemotongan Stok Otomatis
    $(document).on('submit', '#formSerahObat', function (e) {
        e.preventDefault();
        var formData = $(this).serialize();

        // Validasi: Cek apakah ada obat yang dipilih jika form diisi
        var hasSelectedMedicine = false;
        $('.select-obat-item').each(function () {
            if ($(this).val() !== '') {
                hasSelectedMedicine = true;
            }
        });

        var confirmTitle = hasSelectedMedicine ? 'Serahkan Obat & Potong Stok?' : 'Selesaikan Penyerahan Obat?';
        var confirmText  = hasSelectedMedicine 
            ? 'Stok obat yang dipilih akan dipotong dari Master Obat dan status pendaftaran akan diselesaikan.' 
            : 'Status pendaftaran akan ditandai selesai tanpa rincian pemotongan stok obat.';

        Swal.fire({
            title: confirmTitle,
            text: confirmText,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#168255',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="bi bi-check-circle-fill me-1"></i> Ya, Serahkan Sekarang',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            var $btnSubmit = $('#btnSubmitSerahObat');
            var originalBtnHtml = $btnSubmit.html();

            $.ajax({
                url: 'proses_serah_obat.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                beforeSend: function () {
                    $btnSubmit.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Memproses...');
                },
                success: function (res) {
                    if (res.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Penyerahan Selesai!',
                            text: res.message,
                            timer: 1600,
                            showConfirmButton: false
                        }).then(function () {
                            location.reload();
                        });
                    } else {
                        $btnSubmit.prop('disabled', false).html(originalBtnHtml);
                        Swal.fire('Gagal', res.message, 'error');
                    }
                },
                error: function (xhr) {
                    $btnSubmit.prop('disabled', false).html(originalBtnHtml);
                    var errMsg = 'Gagal terhubung ke server.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    }
                    Swal.fire('Error', errMsg, 'error');
                }
            });
        });
    });

    // 10. Quick Serahkan / Selesaikan Tanpa Pemotongan Rincian Stok
    $(document).on('click', '.btnSerahkanQuick, .btnSerahkan', function () {
        var id = $(this).data('id');
        if (!id) return;

        Swal.fire({
            title: 'Selesaikan Pelayanan Obat?',
            text: 'Tandai bahwa obat telah diserahkan dan seluruh pelayanan santri selesai.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#168255',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="bi bi-check-circle me-1"></i> Ya, Selesaikan',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url: 'simpan.php',
                type: 'POST',
                data: { id_pendaftaran: id },
                dataType: 'json',
                success: function (res) {
                    if (res.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil Diselesaikan!',
                            text: res.message,
                            timer: 1600,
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

});
