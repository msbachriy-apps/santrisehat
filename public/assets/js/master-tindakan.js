/* ==========================================================
   SANTRISEHAT — Modul Master Tindakan Medis
   Standardized & Responsive JavaScript
   ========================================================== */

$(function () {

    const elTindakan = document.getElementById("modalTindakan");
    const elDetail   = document.getElementById("modalDetail");

    const modalTindakan = elTindakan ? new bootstrap.Modal(elTindakan) : null;
    const modalDetail   = elDetail ? new bootstrap.Modal(elDetail) : null;

    /* ======================================================
       1. DATATABLE INITIALIZATION
    ====================================================== */
    if ($('#tabelTindakan').length) {
        $('#tabelTindakan').DataTable({
            responsive  : true,
            autoWidth   : false,
            pageLength  : 10,
            lengthMenu  : [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
            order       : [[1, 'asc']], // Urutkan berdasarkan nama tindakan
            columnDefs  : [
                { targets: [0, 6], orderable: false, searchable: false }
            ],
            language: {
                search         : 'Filter Tabel:',
                searchPlaceholder: 'Ketik untuk memfilter...',
                lengthMenu     : 'Tampilkan _MENU_ data',
                info           : 'Menampilkan _START_ - _END_ dari _TOTAL_ tindakan',
                infoEmpty      : 'Tidak ada data',
                infoFiltered   : '(disaring dari _MAX_ total data)',
                zeroRecords    : '<div class="text-center py-4 text-muted"><i class="bi bi-inbox fs-2 d-block mb-2 text-muted opacity-50"></i>Data tindakan tidak ditemukan</div>',
                paginate: { first: '«', last: '»', next: '›', previous: '‹' }
            }
        });
    }

    /* ======================================================
       2. TAMBAH TINDAKAN
    ====================================================== */
    $("#btnTambah").on("click", function () {
        $("#formTindakan")[0].reset();
        $("#id_tindakan").val("");
        $("#harga").val("0");
        $("#satuan").val("kali");
        $("#jenis_input").val("normal");
        $("#status").val("AKTIF");
        $("#modalTitle").html('<i class="bi bi-plus-circle me-2"></i>Tambah Tindakan Medis');
        if (modalTindakan) modalTindakan.show();
    });

    /* ======================================================
       3. EDIT TINDAKAN
    ====================================================== */
    $(document).on("click", ".btnEdit", function () {
        let id = $(this).data("id");

        $.ajax({
            url     : "ajax/get.php",
            type    : "GET",
            data    : { id: id },
            dataType: "json",
            beforeSend: function () {
                Swal.fire({
                    title: 'Memuat data...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });
            },
            success: function (res) {
                Swal.close();

                if (!res.status) {
                    Swal.fire("Gagal", res.message || "Data tidak ditemukan.", "error");
                    return;
                }

                let d = res.data;

                $("#modalTitle").html('<i class="bi bi-pencil-square me-2"></i>Edit Tindakan Medis');
                $("#id_tindakan").val(d.id_tindakan);
                $("#nama_tindakan").val(d.nama_tindakan);
                $("#harga").val(d.harga);
                $("#satuan").val(d.satuan || 'kali');
                $("#jenis_input").val(d.jenis_input || 'normal');
                
                // Pastikan status sesuai di DB (AKTIF / NONAKTIF)
                let statusDb = String(d.status || 'AKTIF').toUpperCase();
                $("#status").val(statusDb);

                $("#keterangan").val(d.keterangan || '');

                if (modalTindakan) modalTindakan.show();
            },
            error: function () {
                Swal.close();
                Swal.fire("Error", "Tidak dapat menghubungi server.", "error");
            }
        });
    });

    /* ======================================================
       4. DETAIL TINDAKAN (VIEW)
    ====================================================== */
    $(document).on("click", ".btnDetail", function () {
        let id = $(this).data("id");

        $.ajax({
            url     : "ajax/get.php",
            type    : "GET",
            data    : { id: id },
            dataType: "json",
            beforeSend: function () {
                Swal.fire({
                    title: 'Memuat detail...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });
            },
            success: function (res) {
                Swal.close();

                if (!res.status) {
                    Swal.fire("Oops!", res.message || "Data tidak ditemukan.", "warning");
                    return;
                }

                let d = res.data;

                // Status Badge sesuai DB (AKTIF / NONAKTIF)
                let isAktif = (String(d.status).toUpperCase() === 'AKTIF');
                let statusBadge = isAktif
                    ? '<span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6"><i class="bi bi-check-circle me-1"></i>Aktif</span>'
                    : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 fs-6"><i class="bi bi-x-circle me-1"></i>Nonaktif</span>';

                // Jenis Input Badge
                let jenisBadge = '<span class="badge bg-primary">Normal (Tarif Tetap 1x)</span>';
                if (d.jenis_input === 'jumlah') {
                    jenisBadge = '<span class="badge bg-warning text-dark"><i class="bi bi-123 me-1"></i>Jumlah (Input Qty)</span>';
                } else if (d.jenis_input === 'lainnya') {
                    jenisBadge = '<span class="badge bg-info"><i class="bi bi-three-dots me-1"></i>Lainnya (Fleksibel)</span>';
                }

                let hargaText = (Number(d.harga) > 0)
                    ? '<strong class="text-success fs-5">' + d.harga_formatted + '</strong>'
                    : '<span class="badge bg-success-subtle text-success fs-6 border border-success-subtle">Gratis (Rp 0)</span>';

                let ketText = (d.keterangan && d.keterangan.trim() !== '')
                    ? '<div class="p-2 border rounded bg-light small mt-1">' + escHtml(d.keterangan) + '</div>'
                    : '<span class="text-muted fst-italic small">Tidak ada keterangan khusus</span>';

                let html = `
                    <div class="card mb-3 border-0 bg-light">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <h6 class="fw-bold mb-1 text-dark">${escHtml(d.nama_tindakan)}</h6>
                                    <small class="text-muted">ID Tindakan: <strong>#${d.id_tindakan}</strong></small>
                                </div>
                                <div>
                                    ${statusBadge}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="p-2 border rounded bg-white">
                                <small class="text-muted d-block" style="font-size:11px;">TARIF / BIAYA</small>
                                ${hargaText}
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 border rounded bg-white">
                                <small class="text-muted d-block" style="font-size:11px;">SATUAN</small>
                                <strong class="text-dark small">${escHtml(d.satuan || 'kali')}</strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 border rounded bg-white">
                                <small class="text-muted d-block" style="font-size:11px;">JENIS INPUT</small>
                                ${jenisBadge}
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 border rounded bg-white">
                                <small class="text-muted d-block" style="font-size:11px;">TERAKHIR DIUBAH</small>
                                <span class="text-dark small">${escHtml(d.updated_at_indo)}</span>
                            </div>
                        </div>
                    </div>

                    <div class="border rounded p-2 bg-white mb-2">
                        <small class="text-muted d-block fw-bold mb-1" style="font-size:11px;">KETERANGAN & PROSEDUR</small>
                        ${ketText}
                    </div>
                `;

                let actionButtons = `
                    <button type="button" class="btn btn-outline-primary btn-sm btnEdit" data-id="${d.id_tindakan}" data-bs-dismiss="modal">
                        <i class="bi bi-pencil-square me-1"></i> Edit Tindakan
                    </button>
                `;

                $("#modalDetailBody").html(html);
                $("#modalDetailActions").html(actionButtons);

                if (modalDetail) modalDetail.show();
            },
            error: function () {
                Swal.close();
                Swal.fire("Error", "Gagal mengambil rincian tindakan.", "error");
            }
        });
    });

    /* ======================================================
       5. SIMPAN (TAMBAH / EDIT)
    ====================================================== */
    $("#formTindakan").on("submit", function (e) {
        e.preventDefault();

        var $btn = $("#btnSimpanTindakan")
            .prop("disabled", true)
            .html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...');

        $.ajax({
            url     : "ajax/simpan.php",
            type    : "POST",
            data    : $(this).serialize(),
            dataType: "json",
            success : function (res) {
                if (res.status) {
                    if (modalTindakan) modalTindakan.hide();

                    Swal.fire({
                        icon : "success",
                        title: "Berhasil",
                        text : res.message,
                        timer: 1600,
                        showConfirmButton: false
                    }).then(function () {
                        location.reload();
                    });
                } else {
                    Swal.fire("Peringatan", res.message, "warning");
                }
            },
            error: function () {
                Swal.fire("Error", "Terjadi kesalahan pada server.", "error");
            },
            complete: function () {
                $btn.prop("disabled", false)
                    .html('<i class="bi bi-check-circle me-1"></i> Simpan Data');
            }
        });
    });

    /* ======================================================
       6. HAPUS TINDAKAN (SOFT DELETE)
    ====================================================== */
    $(document).on("click", ".btnHapus", function () {
        let id   = $(this).data("id");
        let nama = $(this).data("nama");

        Swal.fire({
            title            : 'Hapus Tindakan Medis?',
            html             : `Tindakan <strong>"${escHtml(nama)}"</strong> akan dihapus dari daftar master tindakan.`,
            icon             : 'warning',
            showCancelButton : true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor : '#6c757d',
            confirmButtonText : '<i class="bi bi-trash me-1"></i> Ya, Hapus',
            cancelButtonText  : 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url     : "ajax/hapus.php",
                type    : "POST",
                data    : { id_tindakan: id },
                dataType: "json",
                success : function (res) {
                    if (res.status) {
                        Swal.fire({
                            icon : "success",
                            title: "Terhapus",
                            text : res.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(function () {
                            location.reload();
                        });
                    } else {
                        Swal.fire("Gagal", res.message, "error");
                    }
                },
                error: function () {
                    Swal.fire("Error", "Terjadi kesalahan server.", "error");
                }
            });
        });
    });

    /* ======================================================
       HELPER ESCAPE HTML
    ====================================================== */
    function escHtml(str) {
        if (!str && str !== 0) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

});