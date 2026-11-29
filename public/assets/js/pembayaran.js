/* ============================================================
   SANTRISEHAT — Modul Pembayaran / Kasir JS
============================================================ */

$(function () {

    /* ============================================================
       1. DATATABLES INITIALIZATION
    ============================================================ */

    var dtOptions = {
        responsive: true,
        autoWidth : false,
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
        language: {
            search      : 'Cari:',
            lengthMenu  : 'Tampilkan _MENU_ data',
            info        : 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            infoEmpty   : 'Tidak ada data',
            infoFiltered: '(disaring dari _MAX_ total data)',
            zeroRecords : 'Data tidak ditemukan',
            paginate: { first: 'Pertama', last: 'Terakhir', next: '›', previous: '‹' }
        }
    };

    if ($('#tableTagihan').length) {
        $('#tableTagihan').DataTable($.extend({}, dtOptions, {
            order: [[1, 'desc']],
            columnDefs: [{ targets: [0, 7], orderable: false }]
        }));
    }

    if ($('#tableRiwayat').length) {
        $('#tableRiwayat').DataTable($.extend({}, dtOptions, {
            order: [[2, 'desc']],
            columnDefs: [{ targets: [0, 7], orderable: false }]
        }));
    }

    if ($('#tableRekapKeuangan').length) {
        $('#tableRekapKeuangan').DataTable($.extend({}, dtOptions, {
            order: [[2, 'desc']],
            columnDefs: [{ targets: [0, 8], orderable: false }]
        }));
    }

    /* ============================================================
       2. REKALKULASI BIAYA & KEMBALIAN (PROSES PEMBAYARAN)
    ============================================================ */

    function formatRupiah(angka) {
        return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
    }

    function hitungTotalKasir() {
        if (!$('#formProsesPembayaran').length) return;

        var dftr = parseFloat($('#biaya_pendaftaran').val()) || 0;
        var tndk = parseFloat($('#biaya_tindakan').val())    || 0;
        var rwt  = parseFloat($('#biaya_rawat_inap').val())  || 0;
        var srat = parseFloat($('#biaya_surat').val())       || 0;
        var obat = parseFloat($('#biaya_lain').val())        || 0;
        var dskn = parseFloat($('#diskon').val())            || 0;

        var grand = (dftr + tndk + rwt + srat + obat) - dskn;
        if (grand < 0) grand = 0;

        $('#grand_total').val(Math.round(grand));
        $('#displayGrandTotal').text(formatRupiah(grand));

        // Jika opsi Uang Pas aktif, sinkronkan total_bayar sama dengan grand_total
        if ($('#checkUangPas').is(':checked')) {
            $('#total_bayar').val(Math.round(grand));
        }

        // Kembalian
        var bayar = parseFloat($('#total_bayar').val()) || 0;
        var kembalian = bayar - grand;
        if (kembalian < 0) kembalian = 0;

        $('#displayKembalian').val(formatRupiah(kembalian));
    }

    if ($('#formProsesPembayaran').length) {
        $('.hitung-biaya').on('input keyup change', function () {
            hitungTotalKasir();
        });

        $('#checkUangPas').on('change', function () {
            if ($(this).is(':checked')) {
                var grand = parseFloat($('#grand_total').val()) || 0;
                $('#total_bayar').val(Math.round(grand));
            }
            hitungTotalKasir();
        });

        $('#total_bayar').on('input keyup change', function () {
            var bayar = parseFloat($(this).val()) || 0;
            var grand = parseFloat($('#grand_total').val()) || 0;
            if (bayar !== grand) {
                $('#checkUangPas').prop('checked', false);
            } else {
                $('#checkUangPas').prop('checked', true);
            }
            hitungTotalKasir();
        });

        // Event saat submit form kasir
        $('#formProsesPembayaran').on('submit', function () {
            $('#btnSimpanPembayaran')
                .prop('disabled', true)
                .html('<span class="spinner-border spinner-border-sm me-1"></span> Memproses Pembayaran...');
        });

        // Inisialisasi awal saat halaman dimuat
        hitungTotalKasir();
    }

});
