/**
 * JavaScript Modul Master Obat & Farmasi
 * Standardized AJAX Operations & DataTables Integration
 */

$(document).ready(function () {
    // Inisialisasi DataTables
    const table = $('#tableObat').DataTable({
        responsive: true,
        autoWidth: false,
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Cari nama obat, satuan, rak...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ditemukan data obat yang sesuai.",
            info: "Menampilkan _START_ s/d _END_ dari _TOTAL_ obat",
            infoEmpty: "Menampilkan 0 s/d 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total obat)",
            paginate: {
                first: '<i class="bi bi-chevron-double-left"></i>',
                previous: '<i class="bi bi-chevron-left"></i>',
                next: '<i class="bi bi-chevron-right"></i>',
                last: '<i class="bi bi-chevron-double-right"></i>'
            }
        },
        columnDefs: [
            { orderable: false, targets: [0, 6] },
            { className: "text-center align-middle", targets: [0, 3, 4, 5, 6] },
            { className: "align-middle", targets: [1, 2] }
        ],
        order: [[1, 'asc']]
    });

    // -------------------------------------------------------------
    // MODAL TAMBAH OBAT
    // -------------------------------------------------------------
    $('#modalTambah').on('show.bs.modal', function () {
        $('#formTambahObat')[0].reset();
        $('#stok_minimum').val(10);
        $('#stok').val(0);
        $('#status').val('AKTIF');
    });

    $('#formTambahObat').on('submit', function (e) {
        e.preventDefault();

        const $btn = $('#btnSimpanObat');
        const originalText = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: 'ajax/simpan.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                if (res.status === 'success') {
                    $('#modalTambah').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: res.message || 'Terjadi kesalahan saat menyimpan data.'
                    });
                }
            },
            error: function (xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Sistem!',
                    text: 'Tidak dapat menghubungi server: ' + xhr.statusText
                });
            },
            complete: function () {
                $btn.prop('disabled', false).html(originalText);
            }
        });
    });

    // -------------------------------------------------------------
    // MODAL EDIT OBAT
    // -------------------------------------------------------------
    $(document).on('click', '.btnEdit', function () {
        const id = $(this).data('id');
        if (!id) return;

        Swal.fire({
            title: 'Memuat Data...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: 'ajax/get.php',
            type: 'GET',
            data: { id: id },
            dataType: 'json',
            success: function (res) {
                Swal.close();
                if (res.status === 'success') {
                    const data = res.data;
                    $('#edit_id_obat').val(data.id_obat);
                    $('#edit_nama_obat').val(data.nama_obat);
                    $('#edit_satuan').val(data.satuan);
                    $('#edit_stok').val(data.stok);
                    $('#edit_stok_minimum').val(data.stok_minimum);
                    $('#edit_lokasi_rak').val(data.lokasi_rak || '');
                    $('#edit_keterangan').val(data.keterangan || '');
                    $('#edit_status').val(data.status ? data.status.toUpperCase() : 'AKTIF');

                    $('#modalEdit').modal('show');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: res.message || 'Tidak dapat memuat data obat.'
                    });
                }
            },
            error: function () {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Sistem!',
                    text: 'Gagal terhubung ke server.'
                });
            }
        });
    });

    $('#formEditObat').on('submit', function (e) {
        e.preventDefault();

        const $btn = $('#btnUpdateObat');
        const originalText = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Memperbarui...');

        $.ajax({
            url: 'ajax/simpan.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                if (res.status === 'success') {
                    $('#modalEdit').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: res.message || 'Terjadi kesalahan saat memperbarui data.'
                    });
                }
            },
            error: function (xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Sistem!',
                    text: 'Tidak dapat menghubungi server: ' + xhr.statusText
                });
            },
            complete: function () {
                $btn.prop('disabled', false).html(originalText);
            }
        });
    });

    // -------------------------------------------------------------
    // MODAL DETAIL OBAT
    // -------------------------------------------------------------
    $(document).on('click', '.btnDetail', function () {
        const id = $(this).data('id');
        if (!id) return;

        Swal.fire({
            title: 'Memuat Data...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: 'ajax/get.php',
            type: 'GET',
            data: { id: id },
            dataType: 'json',
            success: function (res) {
                Swal.close();
                if (res.status === 'success') {
                    const data = res.data;
                    $('#detail_id_obat').text('#' + data.id_obat);
                    $('#detail_nama_obat').text(data.nama_obat);
                    $('#detail_satuan').text(data.satuan);
                    $('#detail_stok').text(data.stok);
                    $('#detail_stok_minimum').text(data.stok_minimum);
                    $('#detail_lokasi_rak').text(data.lokasi_rak ? data.lokasi_rak : '-');
                    $('#detail_keterangan').text(data.keterangan ? data.keterangan : '-');
                    $('#detail_created_at').text(data.created_at_fmt || '-');
                    $('#detail_updated_at').text(data.updated_at_fmt || '-');

                    // Status Badge
                    if (data.status && data.status.toUpperCase() === 'AKTIF') {
                        $('#detail_status').html('<span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5"><i class="bi bi-check-circle me-1"></i> AKTIF</span>');
                    } else {
                        $('#detail_status').html('<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1.5"><i class="bi bi-x-circle me-1"></i> NONAKTIF</span>');
                    }

                    // Status Stok Badge
                    const stokVal = parseInt(data.stok) || 0;
                    const minVal = parseInt(data.stok_minimum) || 0;
                    if (stokVal <= minVal) {
                        $('#detail_stok_status').html('<span class="badge bg-danger text-white"><i class="bi bi-exclamation-triangle me-1"></i> Stok Kritis / Menipis</span>');
                    } else {
                        $('#detail_stok_status').html('<span class="badge bg-success text-white"><i class="bi bi-shield-check me-1"></i> Stok Aman</span>');
                    }

                    $('#modalDetail').modal('show');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: res.message || 'Tidak dapat memuat detail obat.'
                    });
                }
            },
            error: function () {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Sistem!',
                    text: 'Gagal terhubung ke server.'
                });
            }
        });
    });

    // -------------------------------------------------------------
    // TOGGLE STATUS 1-CLICK
    // -------------------------------------------------------------
    $(document).on('click', '.btnToggleStatus', function () {
        const id = $(this).data('id');
        const nama = $(this).data('nama');
        const statusSaatIni = $(this).data('status');
        const statusBaru = (statusSaatIni === 'AKTIF') ? 'NONAKTIF' : 'AKTIF';

        Swal.fire({
            title: 'Ubah Status Obat?',
            html: `Apakah Anda ingin mengubah status obat <b>${nama}</b> menjadi <span class="badge bg-${statusBaru === 'AKTIF' ? 'success' : 'danger'}">${statusBaru}</span>?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Ubah Status',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/toggle_status.php',
                    type: 'POST',
                    data: { id: id },
                    dataType: 'json',
                    success: function (res) {
                        if (res.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Status Berhasil Diubah!',
                                text: res.message,
                                timer: 1200,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: res.message || 'Gagal mengubah status obat.'
                            });
                        }
                    },
                    error: function () {
                        Swal.fire({
                            icon: 'error',
                            title: 'Kesalahan Sistem!',
                            text: 'Gagal terhubung ke server.'
                        });
                    }
                });
            }
        });
    });

    // -------------------------------------------------------------
    // HAPUS OBAT
    // -------------------------------------------------------------
    $(document).on('click', '.btnHapus', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        const nama = $(this).data('nama');

        Swal.fire({
            title: 'Hapus Data Obat?',
            html: `Anda yakin ingin menghapus data obat <b>${nama}</b>?<br><small class="text-muted">Data yang dihapus tidak akan muncul di resep pemeriksaan umum.</small>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="bi bi-trash me-1"></i> Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/hapus.php',
                    type: 'POST',
                    data: { id: id },
                    dataType: 'json',
                    success: function (res) {
                        if (res.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Terhapus!',
                                text: res.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: res.message || 'Gagal menghapus obat.'
                            });
                        }
                    },
                    error: function () {
                        Swal.fire({
                            icon: 'error',
                            title: 'Kesalahan Sistem!',
                            text: 'Gagal terhubung ke server.'
                        });
                    }
                });
            }
        });
    });

    // -------------------------------------------------------------
    // IMPORT EXCEL / CSV
    // -------------------------------------------------------------
    $('#formImportObat').on('submit', function (e) {
        e.preventDefault();

        const fileInput = $('#file_excel')[0];
        if (!fileInput.files.length) {
            Swal.fire({
                icon: 'warning',
                title: 'Pilih File!',
                text: 'Silakan pilih file Excel/CSV terlebih dahulu.'
            });
            return;
        }

        const formData = new FormData(this);
        const $btn = $('#btnProsesImport');
        const originalText = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mengimpor Data...');

        $.ajax({
            url: 'ajax/import.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                if (res.status === 'success') {
                    $('#modalImport').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Import Selesai!',
                        html: `
                            <p class="mb-2">${res.message}</p>
                            <div class="text-start bg-light p-3 rounded-3 small">
                                <div><i class="bi bi-check-circle text-success me-1"></i> Data Ditambahkan: <b>${res.total_inserted}</b></div>
                                <div><i class="bi bi-pencil text-primary me-1"></i> Data Diperbarui: <b>${res.total_updated}</b></div>
                                <div><i class="bi bi-slash-circle text-muted me-1"></i> Data Dilewati: <b>${res.total_skipped}</b></div>
                            </div>
                        `,
                        confirmButtonText: 'Selesai'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Import Gagal!',
                        text: res.message || 'Terjadi kesalahan saat mengimpor file.'
                    });
                }
            },
            error: function (xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Sistem!',
                    text: 'Tidak dapat menghubungi server: ' + xhr.statusText
                });
            },
            complete: function () {
                $btn.prop('disabled', false).html(originalText);
            }
        });
    });
});