/* ==========================================================
   SANTRISEHAT — Modul Master Data Santri
   Standardized & Responsive JavaScript
   ========================================================== */

$(function () {

    /* ============================================================
       1. DATATABLE INITIALIZATION
    ============================================================ */
    var table;

    if ($("#tableSantri").length) {
        table = $("#tableSantri").DataTable({
            responsive   : true,
            autoWidth    : false,
            pageLength   : 10,
            lengthMenu   : [[10, 25, 50, 100], [10, 25, 50, 100]],
            order        : [[3, "asc"]], // Urutkan berdasarkan nama santri (index 3)
            columnDefs   : [
                { targets: [0, 1, 8], orderable: false, searchable: false },
            ],
            language: {
                search         : "Filter Tabel:",
                searchPlaceholder: "Ketik untuk memfilter...",
                lengthMenu     : "Tampilkan _MENU_ data",
                info           : "Menampilkan _START_ - _END_ dari _TOTAL_ santri",
                infoEmpty      : "Tidak ada data",
                infoFiltered   : "(disaring dari _MAX_ total data)",
                zeroRecords    : '<div class="text-center py-4 text-muted"><i class="bi bi-inbox fs-2 d-block mb-2 text-muted opacity-50"></i>Data santri tidak ditemukan</div>',
                paginate: {
                    first    : "«",
                    last     : "»",
                    next     : "›",
                    previous : "‹"
                }
            }
        });
    }

    /* ── Checkbox Selection & Bulk Print ── */
    function updateSelectedCount() {
        var selected = $(".checkSantri:checked").length;
        $("#countSelected").text(selected);
        if (selected > 0) {
            $("#btnCetakTerpilih").fadeIn(200);
        } else {
            $("#btnCetakTerpilih").fadeOut(150);
        }
    }

    $("#checkAllSantri").on("change", function () {
        var isChecked = $(this).is(":checked");
        $(".checkSantri").prop("checked", isChecked);
        updateSelectedCount();
    });

    $(document).on("change", ".checkSantri", function () {
        var allChecked = $(".checkSantri").length > 0 && $(".checkSantri:checked").length === $(".checkSantri").length;
        $("#checkAllSantri").prop("checked", allChecked);
        updateSelectedCount();
    });

    $("#btnCetakTerpilih").on("click", function () {
        var ids = [];
        $(".checkSantri:checked").each(function () {
            ids.push($(this).val());
        });

        if (ids.length === 0) {
            Swal.fire("Peringatan", "Pilih minimal satu santri untuk dicetak.", "warning");
            return;
        }

        var url = "cetak_kartu.php?ids=" + encodeURIComponent(ids.join(","));
        window.open(url, "_blank");
    });

    /* ============================================================
       2. REFERENSI MODAL
    ============================================================ */
    var modalDetailEl = document.getElementById("modalDetail");
    var modalDetail   = modalDetailEl ? new bootstrap.Modal(modalDetailEl) : null;
    var modalDetailBody = document.getElementById("modalDetailBody");

    var modalFormEl  = document.getElementById("modalForm");
    var modalForm    = modalFormEl ? new bootstrap.Modal(modalFormEl) : null;
    var modalFormTitle = document.getElementById("modalFormTitle");

    var modalImportEl = document.getElementById("modalImport");
    var modalImport   = modalImportEl ? new bootstrap.Modal(modalImportEl) : null;

    var $form = $("#formSantri");

    /* ============================================================
       3. TAMBAH SANTRI
    ============================================================ */
    $("#btnTambahSantri").on("click", function () {
        if (modalFormTitle) {
            modalFormTitle.innerHTML = '<i class="bi bi-person-plus-fill me-2"></i> Tambah Santri Baru';
        }
        resetForm();
        // Aktifkan tab pertama
        var firstTab = document.querySelector('#santriFormTab button:first-child');
        if (firstTab) {
            bootstrap.Tab.getInstance(firstTab)?.show() || new bootstrap.Tab(firstTab).show();
        }
        if (modalForm) modalForm.show();
    });

    /* ============================================================
       4. DETAIL SANTRI (VIEW)
    ============================================================ */
    $(document).on("click", ".btnDetail", function (e) {
        e.preventDefault();
        var id = $(this).data("id");

        if (modalDetailBody) {
            modalDetailBody.innerHTML =
                '<div class="text-center py-5">' +
                '<div class="spinner-border text-success" role="status"></div>' +
                '<p class="mt-3 mb-0 text-muted">Memuat rincian data santri...</p>' +
                '</div>';
        }

        if (modalDetail) modalDetail.show();

        $.ajax({
            url    : "ajax/detail.php",
            type   : "GET",
            data   : { id: id },
            success: function (html) {
                if (modalDetailBody) $(modalDetailBody).html(html);
            },
            error  : function (xhr) {
                if (modalDetailBody) {
                    modalDetailBody.innerHTML =
                        '<div class="alert alert-danger m-3">Gagal memuat data. HTTP ' + xhr.status + '</div>';
                }
            }
        });
    });

    /* ============================================================
       5. EDIT SANTRI
    ============================================================ */
    $(document).on("click", ".btnEdit", function (e) {
        e.preventDefault();
        var id = $(this).data("id");

        if (modalFormTitle) {
            modalFormTitle.innerHTML = '<i class="bi bi-pencil-square me-2"></i> Edit Data Santri';
        }
        resetForm();

        $.ajax({
            url     : "ajax/get.php",
            type    : "GET",
            data    : { id: id },
            dataType: "json",
            beforeSend: function () {
                Swal.fire({
                    title: 'Memuat data santri...',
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

                var d = res.data;
                $("#id_santri").val(d.id_santri             || "");
                $("#nama").val(d.nama                       || "");
                $("#jenis_kelamin").val(d.jenis_kelamin     || "L");
                $("#no_induk").val(d.no_induk               || "");
                $("#tempat_lahir").val(d.tempat_lahir       || "");
                $("#tanggal_lahir").val(d.tanggal_lahir     || "");
                $("#asrama").val(d.asrama                   || "");
                $("#kamar").val(d.kamar                     || "");
                $("#sekolah").val(d.sekolah                 || "");
                $("#kelas").val(d.kelas                     || "");
                $("#nama_ayah").val(d.nama_ayah             || "");
                $("#nama_ibu").val(d.nama_ibu               || "");
                $("#no_hp_wali").val(d.no_hp_wali           || "");
                $("#alamat").val(d.alamat                   || "");
                $("#kelurahan").val(d.kelurahan             || "");
                $("#kecamatan").val(d.kecamatan             || "");
                $("#kabupaten").val(d.kabupaten             || "");
                $("#provinsi").val(d.provinsi               || "");
                $("#golongan_darah").val(d.golongan_darah   || "");
                $("#alergi").val(d.alergi                   || "");
                $("#riwayat_penyakit").val(d.riwayat_penyakit || "");
                $("#status").val(d.status                   || "AKTIF");

                // Aktifkan tab pertama
                var firstTab = document.querySelector('#santriFormTab button:first-child');
                if (firstTab) {
                    bootstrap.Tab.getInstance(firstTab)?.show() || new bootstrap.Tab(firstTab).show();
                }

                if (modalForm) modalForm.show();
            },
            error: function () {
                Swal.close();
                Swal.fire("Gagal", "Tidak dapat menghubungi server.", "error");
            }
        });
    });

    /* ============================================================
       6. SIMPAN SANTRI (TAMBAH / EDIT)
    ============================================================ */
    $form.on("submit", function (e) {
        e.preventDefault();

        var nama = $.trim($("#nama").val());
        if (!nama) {
            Swal.fire("Perhatian", "Nama santri wajib diisi.", "warning");
            return;
        }

        var $btn = $("#btnSimpanSantri")
            .prop("disabled", true)
            .html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...');

        $.ajax({
            url     : "ajax/simpan.php",
            type    : "POST",
            data    : $form.serialize(),
            dataType: "json",
            success : function (res) {
                if (res.status) {
                    if (modalForm) modalForm.hide();

                    Swal.fire({
                        icon : "success",
                        title: "Berhasil",
                        text : res.message || "Data santri berhasil disimpan.",
                        timer: 1600,
                        showConfirmButton: false
                    }).then(function () {
                        location.reload();
                    });
                } else {
                    Swal.fire("Gagal", res.message || "Terjadi kesalahan.", "error");
                }
            },
            error: function () {
                Swal.fire("Error", "Gagal menghubungi server.", "error");
            },
            complete: function () {
                $btn.prop("disabled", false)
                    .html('<i class="bi bi-check-circle me-1"></i> Simpan Data Santri');
            }
        });
    });

    /* ============================================================
       7. HAPUS SANTRI (SOFT DELETE)
    ============================================================ */
    $(document).on("click", ".btnHapus", function (e) {
        e.preventDefault();

        var id   = $(this).data("id");
        var nama = $(this).data("nama") || "santri ini";

        Swal.fire({
            title             : "Hapus Santri?",
            html              : "Data santri <strong>" + escHtml(nama) + "</strong> akan dihapus.",
            icon              : "warning",
            showCancelButton  : true,
            confirmButtonColor: "#dc3545",
            cancelButtonColor : "#6c757d",
            confirmButtonText : '<i class="bi bi-trash me-1"></i> Ya, Hapus',
            cancelButtonText  : "Batal"
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url     : "ajax/hapus.php",
                type    : "POST",
                data    : { id: id },
                dataType: "json",
                success : function (res) {
                    if (res.status) {
                        Swal.fire({
                            icon : "success",
                            title: "Berhasil",
                            text : res.message || "Data santri berhasil dihapus.",
                            timer: 1500,
                            showConfirmButton: false
                        }).then(function () {
                            location.reload();
                        });
                    } else {
                        Swal.fire("Gagal", res.message || "Tidak dapat menghapus data.", "error");
                    }
                },
                error: function () {
                    Swal.fire("Error", "Gagal menghubungi server.", "error");
                }
            });
        });
    });

    /* ============================================================
       8. IMPORT EXCEL / CSV & UPDATE DATA
    ============================================================ */
    $("#formImportExcel").on("submit", function (e) {
        e.preventDefault();

        var fileInput = document.getElementById("file_excel");
        if (!fileInput || !fileInput.files.length) {
            Swal.fire("Perhatian", "Pilih file Excel / CSV terlebih dahulu.", "warning");
            return;
        }

        var formData = new FormData(this);
        var $btn = $("#btnProsesImport")
            .prop("disabled", true)
            .html('<span class="spinner-border spinner-border-sm me-2"></span>Memproses Import...');

        $.ajax({
            url        : "ajax/import.php",
            type       : "POST",
            data       : formData,
            processData: false,
            contentType: false,
            dataType   : "json",
            success    : function (res) {
                var errHtml = '';
                if (res.errors && res.errors.length > 0) {
                    errHtml = '<details class="mt-3 text-start" style="cursor:pointer">' +
                        '<summary class="fw-semibold text-danger small"><i class="bi bi-exclamation-triangle-fill me-1"></i>' +
                        'Detail Kegagalan (' + res.total_gagal + ' baris)</summary>' +
                        '<ul class="mt-2 mb-0 ps-3" style="font-size:12px;max-height:200px;overflow-y:auto;">';
                    res.errors.forEach(function(e) {
                        errHtml += '<li class="text-danger py-1 border-bottom">' + escHtml(e) + '</li>';
                    });
                    if (res.total_gagal > res.errors.length) {
                        errHtml += '<li class="text-muted fst-italic">... dan ' + (res.total_gagal - res.errors.length) + ' baris lainnya.</li>';
                    }
                    errHtml += '</ul></details>';
                }

                if (res.status) {
                    if (modalImport) modalImport.hide();

                    var detailHtml = '<div class="text-start p-3 bg-light rounded mt-2 small">' +
                        '<div class="mb-1 text-success fw-bold"><i class="bi bi-check-circle me-1"></i> Data Baru Ditambahkan: ' + res.total_insert + '</div>' +
                        '<div class="mb-1 text-primary fw-bold"><i class="bi bi-arrow-repeat me-1"></i> Data Diperbarui (Update): ' + res.total_update + '</div>' +
                        '<div class="' + (res.total_gagal > 0 ? 'text-danger' : 'text-secondary') + '"><i class="bi bi-dash-circle me-1"></i> Data Dilewati / Gagal: ' + res.total_gagal + '</div>' +
                        '</div>' + errHtml;

                    Swal.fire({
                        icon : "success",
                        title: "Import Data Selesai!",
                        html : detailHtml,
                        confirmButtonText: '<i class="bi bi-check-lg me-1"></i> Selesai',
                        confirmButtonColor: '#198754'
                    }).then(function () {
                        location.reload();
                    });
                } else {
                    var failHtml = '<div class="text-muted small">' + (res.message || 'Tidak ada data yang berhasil diimport.') + '</div>' + errHtml;
                    Swal.fire({
                        icon : "warning",
                        title: "Import Gagal / Tidak Ada Data",
                        html : failHtml
                    });
                }
            },
            error: function (xhr, status, error) {
                var responseText = xhr.responseText || "";
                var errorMsg = "Terjadi kesalahan saat mengunggah file.";
                if (status === "parsererror") {
                    errorMsg = "Gagal mengurai respons server (Format JSON tidak valid).";
                }
                
                var detailHtml = '<div class="text-start mt-2 p-2 bg-light border rounded small" style="max-height: 150px; overflow-y: auto; font-family: monospace; font-size: 11px;">' +
                    '<strong>Status:</strong> ' + status + ' (' + error + ')<br>' +
                    '<strong>Respons Server:</strong><br>' + escHtml(responseText.substring(0, 500)) +
                    '</div>';
                
                Swal.fire({
                    icon : "error",
                    title: "Import Gagal",
                    html : '<p class="mb-1 text-danger">' + errorMsg + '</p>' + detailHtml
                });
            },
            complete: function () {
                $btn.prop("disabled", false)
                    .html('<i class="bi bi-check-circle me-1"></i> Mulai Proses Import');
            }
        });
    });

    /* ============================================================
       HELPER FUNCTIONS
    ============================================================ */
    function resetForm() {
        if ($form.length) $form[0].reset();
        $("#id_santri").val("");
        $("#status").val("AKTIF");
        $("#jenis_kelamin").val("L");
    }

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