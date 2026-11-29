/* ============================================================
   SANTRISEHAT — Modul Rawat Inap JS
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

    if ($('#tableDirawat').length) {
        $('#tableDirawat').DataTable($.extend({}, dtOptions, {
            order: [[5, 'desc']],
            columnDefs: [{ targets: [0, 6], orderable: false }]
        }));
    }

    if ($('#tableAntrean').length) {
        $('#tableAntrean').DataTable($.extend({}, dtOptions, {
            order: [[3, 'desc']],
            columnDefs: [{ targets: [0, 5], orderable: false }]
        }));
    }

    if ($('#tableRiwayat').length) {
        $('#tableRiwayat').DataTable($.extend({}, dtOptions, {
            order: [[4, 'desc']],
            columnDefs: [{ targets: [0, 6], orderable: false }]
        }));
    }

    /* ============================================================
       2. PROSES MASUK RAWAT INAP (DARI ANTREAN)
    ============================================================ */

    $(document).on('click', '.btnProsesMasuk', function () {
        var idPendaftaran = $(this).data('idpendaftaran');

        Swal.fire({
            title: 'Memuat Data...',
            allowOutsideClick: false,
            didOpen: function () { Swal.showLoading(); }
        });

        $.ajax({
            url: 'ajax/get_antrean_info.php',
            type: 'GET',
            data: { id_pendaftaran: idPendaftaran },
            dataType: 'json',
            success: function (res) {
                Swal.close();
                if (!res.status) {
                    Swal.fire('Gagal', res.message, 'error');
                    return;
                }
                var d = res.data;
                $('#masuk_id_pendaftaran').val(d.id_pendaftaran);
                $('#masuk_id_pemeriksaan').val(d.id_pemeriksaan || '');
                $('#masuk_id_santri').val(d.id_santri);

                $('#masuk_nama_santri').text(d.nama + (d.umur !== '-' ? ' (' + d.umur + ' Thn)' : ''));
                $('#masuk_no_rm').text(d.no_rm || '-');
                $('#masuk_asrama').text((d.asrama || '-') + ' / Kamar ' + (d.kamar_santri || '-'));
                $('#masuk_sekolah').text((d.sekolah || '-') + ' / Kelas ' + (d.kelas || '-'));

                $('#masuk_td').val(d.tekanan_darah || '');
                $('#masuk_nadi').val(d.nadi || '');
                $('#masuk_respirasi').val(d.respirasi || '');
                $('#masuk_suhu').val(d.suhu || '');

                $('#masuk_keluhan').val(d.keluhan_final || '');
                $('#masuk_diagnosa').val(d.diagnosa_final || '');
                $('#masuk_catatan_resep').val(d.resep_final || '');

                if (d.id_tindakan) {
                    $('#masuk_id_tindakan').val(d.id_tindakan).trigger('change');
                } else {
                    $('#masuk_id_tindakan').val('').trigger('change');
                }
                $('#masuk_tindakan_lain').val(d.tindakan_lain || '');
                $('#masuk_jumlah_tindakan').val(d.jumlah_tindakan || 1);

                $('#masuk_kamar').val('');
                $('#masuk_tempat_tidur').val('');

                var mdEl = document.getElementById('modalMasuk');
                if (mdEl) new bootstrap.Modal(mdEl).show();
            },
            error: function () {
                Swal.fire('Error', 'Tidak dapat terhubung ke server.', 'error');
            }
        });
    });

    // Helper kalkulasi harga tindakan di modal rawat inap & observasi
    function formatRupiah(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function hitungTindakanModal($container) {
        var $sel = $container.find('.select-tindakan-inap');
        var $qty = $container.find('.input-qty-tindakan');
        var $satuan = $container.find('.masuk-satuan-tindakan, .obs-satuan-tindakan');
        var $display = $container.find('.display-biaya-tindakan');

        var $opt = $sel.find('option:selected');
        var harga = parseFloat($opt.data('harga')) || 0;
        var satuan = $opt.data('satuan') || 'kali';
        var qty = parseInt($qty.val()) || 1;
        if (qty < 1) qty = 1;

        $satuan.text(satuan);
        var subtotal = harga * qty;
        $display.text(formatRupiah(subtotal));
    }

    $(document).on('change', '.select-tindakan-inap', function () {
        var $container = $(this).closest('.modal-body');
        hitungTindakanModal($container);
    });

    $(document).on('input keyup change', '.input-qty-tindakan', function () {
        var $container = $(this).closest('.modal-body');
        hitungTindakanModal($container);
    });

    $('#formMasukRawat').on('submit', function (e) {
        e.preventDefault();

        var $btn = $('#btnSimpanMasuk').prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: 'ajax/simpan_masuk.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                if (res.status) {
                    $('#modalMasuk').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Masuk Rawat Inap!',
                        text: res.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(function () { location.reload(); });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function () {
                Swal.fire('Error', 'Tidak dapat menghubungi server.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', false)
                    .html('<i class="bi bi-check-circle me-1"></i> Simpan Masuk Rawat Inap');
            }
        });
    });

    /* ============================================================
       3. TAMBAH OBSERVASI / PEMERIKSAAN HARIAN & PERAWATAN
    ============================================================ */

    $(document).on('click', '.btnObservasi', function () {
        var id   = $(this).data('id');
        var nama = $(this).data('nama');
        var kamar= $(this).data('kamar');

        $('#obs_id_rawat_inap').val(id);
        $('#obs_nama_santri').text(nama);
        $('#obs_kamar').text('Kamar ' + kamar);
        $('#formObservasi')[0].reset();
        $('#obs_id_rawat_inap').val(id);
        $('#obs_id_tindakan').val('').trigger('change');
        $('#obs_jumlah_tindakan').val(1);
        $('#formObservasi .display-biaya-tindakan').text('Rp 0');

        var mdEl = document.getElementById('modalObservasi');
        if (mdEl) new bootstrap.Modal(mdEl).show();
    });

    $('#formObservasi').on('submit', function (e) {
        e.preventDefault();

        var $btn = $('#btnSimpanObservasi').prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: 'ajax/simpan_observasi.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                if (res.status) {
                    $('#modalObservasi').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Disimpan!',
                        text: res.message,
                        timer: 1800,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function () {
                Swal.fire('Error', 'Tidak dapat menghubungi server.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', false)
                    .html('<i class="bi bi-save me-1"></i> Simpan Catatan Harian');
            }
        });
    });

    /* ============================================================
       4. DETAIL RAWAT INAP & TIMELINE PERAWATAN
    ============================================================ */

    $(document).on('click', '.btnDetailRawat', function () {
        var id = $(this).data('id');

        $('#modalDetailBody').html(
            '<div class="text-center py-5">' +
            '<div class="spinner-border text-success" role="status"></div>' +
            '<p class="mt-2 text-muted">Memuat detail rawat inap...</p>' +
            '</div>'
        );

        var mdEl = document.getElementById('modalDetail');
        if (mdEl) new bootstrap.Modal(mdEl).show();

        $.ajax({
            url: 'ajax/detail_rawat.php',
            type: 'GET',
            data: { id: id },
            success: function (html) {
                $('#modalDetailBody').html(html);
            },
            error: function () {
                $('#modalDetailBody').html('<div class="alert alert-danger">Gagal memuat detail rawat inap.</div>');
            }
        });
    });

    /* ============================================================
       5. SELESAIKAN / PULANGKAN PASIEN
    ============================================================ */

    $(document).on('click', '.btnSelesaiRawat', function () {
        var id   = $(this).data('id');
        var nama = $(this).data('nama');

        $('#selesai_id_rawat_inap').val(id);
        $('#selesai_nama_santri').text(nama);
        $('#formSelesaiRawat')[0].reset();
        $('#selesai_id_rawat_inap').val(id);

        var mdEl = document.getElementById('modalSelesai');
        if (mdEl) new bootstrap.Modal(mdEl).show();
    });

    $('#formSelesaiRawat').on('submit', function (e) {
        e.preventDefault();

        var $btn = $('#btnSimpanSelesai').prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-1"></span> Memproses...');

        $.ajax({
            url: 'ajax/simpan_selesai.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                if (res.status) {
                    $('#modalSelesai').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Pasien Berhasil Dipulangkan!',
                        text: res.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(function () { location.reload(); });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function () {
                Swal.fire('Error', 'Tidak dapat menghubungi server.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', false)
                    .html('<i class="bi bi-check-lg me-1"></i> Pulangkan Pasien');
            }
        });
    });

});
