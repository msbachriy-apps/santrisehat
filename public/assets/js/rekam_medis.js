/* ==========================================================
   SANTRISEHAT — Modul Rekam Medis (Medical Records)
   Standardized & Interactive JavaScript
   ========================================================== */

$(function () {

    /* ============================================================
       1. DATATABLE INITIALIZATION
    ============================================================ */
    if ($('#tableRekamMedis').length) {
        $('#tableRekamMedis').DataTable({
            responsive  : true,
            autoWidth   : false,
            pageLength  : 10,
            lengthMenu  : [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
            order       : [[0, 'desc']], // Order by RM / tanggal terbaru
            columnDefs  : [
                { targets: [7], orderable: false, searchable: false }
            ],
            language: {
                search           : 'Filter Tabel:',
                searchPlaceholder: 'Ketik di tabel...',
                lengthMenu       : 'Tampilkan _MENU_ data',
                info             : 'Menampilkan _START_ - _END_ dari _TOTAL_ rekam medis',
                infoEmpty        : 'Tidak ada data',
                infoFiltered     : '(disaring dari _MAX_ total data)',
                zeroRecords      : '<div class="text-center py-4 text-muted"><i class="bi bi-inbox fs-2 d-block mb-2 text-muted opacity-50"></i>Rekam medis tidak ditemukan</div>',
                paginate: { first: '«', last: '»', next: '›', previous: '‹' }
            }
        });
    }

    /* ============================================================
       2. MODAL DETAIL REKAM MEDIS
    ============================================================ */
    $(document).on('click', '.btnDetailRM', function () {
        var id = $(this).data('id');
        if (!id) return;

        $('#modalDetailBody').html(
            '<div class="text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Memuat berkas rekam medis...</div>'
        );
        $('#modalDetailRM').modal('show');

        $.ajax({
            url: 'detail.php',
            type: 'GET',
            data: { id: id },
            success: function (html) {
                $('#modalDetailBody').html(html);
            },
            error: function () {
                $('#modalDetailBody').html(
                    '<div class="text-center py-4 text-danger"><i class="bi bi-exclamation-triangle fs-2 d-block mb-2"></i>Gagal memuat detail rekam medis. Silakan coba lagi.</div>'
                );
            }
        });
    });

    /* ============================================================
       3. BUKU REKAM MEDIS SANTRI (LIVE SEARCH & TIMELINE)
    ============================================================ */
    var santriTimer;

    $('#searchSantriRM').on('keyup input', function () {
        var keyword = $.trim($(this).val());
        clearTimeout(santriTimer);

        if (keyword.length < 2) {
            $('#resultSantriRM').hide().html('');
            return;
        }

        santriTimer = setTimeout(function () {
            $.ajax({
                url: '../pendaftaran/search_santri.php',
                type: 'POST',
                data: { keyword: keyword },
                beforeSend: function () {
                    $('#resultSantriRM').show().html(
                        '<div class="text-center py-3 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Mencari santri...</div>'
                    );
                },
                success: function (html) {
                    $('#resultSantriRM').show().html(html);
                }
            });
        }, 280);
    });

    // Select Santri for Timeline View
    $(document).on('click', '#resultSantriRM .pilihSantri', function () {
        var idSantri = $(this).data('id');
        if (!idSantri) return;

        $('#resultSantriRM').hide();
        $('#searchSantriRM').val('');

        $('#timelineContainer').html(
            '<div class="text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Membuat timeline rekam medis...</div>'
        );

        $.ajax({
            url: 'timeline_santri.php',
            type: 'GET',
            data: { id_santri: idSantri },
            success: function (html) {
                $('#timelineContainer').html(html);
            },
            error: function () {
                $('#timelineContainer').html(
                    '<div class="text-center py-4 text-danger"><i class="bi bi-exclamation-triangle me-1"></i> Gagal memuat timeline rekam medis santri.</div>'
                );
            }
        });
    });

});
