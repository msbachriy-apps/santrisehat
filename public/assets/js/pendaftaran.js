/* ==========================================================
   SANTRISEHAT — Modul Pendaftaran Pasien
   Standardized & Responsive JavaScript
   ========================================================== */

$(function () {

    /* ============================================================
       1. DATATABLE INITIALIZATION
    ============================================================ */
    if ($('#tablePendaftaran').length) {
        $('#tablePendaftaran').DataTable({
            responsive  : true,
            autoWidth   : false,
            pageLength  : 10,
            lengthMenu  : [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
            order       : [[8, 'desc']], // Urutkan berdasarkan tanggal & jam terbaru
            columnDefs  : [
                { targets: [0, 9], orderable: false, searchable: false }
            ],
            language: {
                search         : 'Filter Tabel:',
                searchPlaceholder: 'Ketik di tabel...',
                lengthMenu     : 'Tampilkan _MENU_ data',
                info           : 'Menampilkan _START_ - _END_ dari _TOTAL_ pendaftaran',
                infoEmpty      : 'Tidak ada data',
                infoFiltered   : '(disaring dari _MAX_ total pendaftaran)',
                zeroRecords    : '<div class="text-center py-4 text-muted"><i class="bi bi-inbox fs-2 d-block mb-2 text-muted opacity-50"></i>Data pendaftaran tidak ditemukan</div>',
                paginate: { first: '«', last: '»', next: '›', previous: '‹' }
            }
        });
    }

    /* ============================================================
       2. LIVE SEARCH SANTRI
    ============================================================ */
    var searchTimer;
    var searchRequest;

    $('#keyword').on('keyup input', function () {
        var keyword = $.trim($(this).val());

        clearTimeout(searchTimer);

        if (keyword.length < 2) {
            if (searchRequest) searchRequest.abort();
            $('#hasilPencarian').hide().html('');
            $('#infoPilihSantri').show();
            return;
        }

        searchTimer = setTimeout(function () {
            if (searchRequest) searchRequest.abort();
            searchRequest = $.ajax({
                url    : 'search_santri.php',
                type   : 'POST',
                data   : { keyword: keyword },
                beforeSend: function () {
                    $('#infoPilihSantri').html(
                        '<div class="text-center py-3 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Mencari santri...</div>'
                    ).show();
                },
                success: function (html) {
                    $('#infoPilihSantri').hide();
                    $('#hasilPencarian').show().html(html);
                },
                error: function () {
                    if (keyword !== $.trim($('#keyword').val())) return;
                    $('#infoPilihSantri').hide();
                    $('#hasilPencarian').show().html(
                        '<div class="text-center text-danger py-3"><i class="bi bi-wifi-off me-1"></i> Gagal terhubung ke server.</div>'
                    );
                },
                complete: function () {
                    searchRequest = null;
                }
            });
        }, 280);
    });

    /* ============================================================
       3. PILIH SANTRI
    ============================================================ */
    $(document).on('click', '.pilihSantri', function () {
        var $el     = $(this);
        var id      = $el.data('id');
        var nis     = $el.data('nis') || id;
        var nama    = $el.data('nama') || '-';
        var rm      = $el.data('rm') || '';
        var asrama  = $el.data('asrama') || '-';
        var kamar   = $el.data('kamar') || '-';
        var kelas   = $el.data('kelas') || '-';
        var sekolah = $el.data('sekolah') || '-';
        var umur    = $el.data('umur') !== '' ? $el.data('umur') + ' Tahun' : '-';
        var avatar  = $el.data('avatar') || 'ST';
        var color   = $el.data('color') || '#198754';

        // Set hidden ID
        $('#id_santri').val(id);

        // Populate patient selected header card
        $('#namaDisplay').text(nama);
        $('#idDisplay').text(nis);
        $('#asramaDisplay').text(asrama);
        $('#kamarDisplay').text(kamar);
        $('#sekolahDisplay').text(sekolah);
        $('#kelasDisplay').text(kelas);
        $('#umurDisplay').text(umur);
        $('#avatarInitials').text(avatar);
        $('#avatarDisplay').css('background-color', color);

        // Status RM badge
        if (!rm || rm === '') {
            $('#statusRMDisplay').html('<span class="badge bg-warning text-dark border border-warning-subtle"><i class="bi bi-exclamation-triangle me-1"></i>No. RM Baru (Otomatis)</span>');
        } else {
            $('#statusRMDisplay').html('<span class="badge bg-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i>RM: ' + escHtml(rm) + '</span>');
        }

        // Tampilkan info panel santri & sembunyikan placeholder
        $('#placeholderPilih').addClass('d-none');
        $('#infoSantri').removeClass('d-none');

        // Highlight item yang dipilih
        $('.pilihSantri').removeClass('active');
        $el.addClass('active');

        // Auto-scroll ke panel form pada layar kecil (< 992px)
        if ($(window).width() < 992) {
            var $target = $('#infoSantri');
            if ($target.length) {
                var modalBody = $('#modalTambah .modal-body');
                modalBody.animate({
                    scrollTop: modalBody.scrollTop() + $target.position().top - 20
                }, 300);
            }
        }
    });

    /* Character Counter for Keluhan Awal */
    $('#keluhan_awal').on('input', function () {
        var len = $(this).val().length;
        $('#charCount').text(len);
    });

    /* ============================================================
       4. PILIH JENIS PELAYANAN (TOMBOL)
    ============================================================ */
    $(document).on('click', '.btn-layanan, .pelayanan-card, .pelayanan-btn', function (e) {
        e.preventDefault();
        var val = $(this).data('value');

        $('.btn-layanan, .pelayanan-card, .pelayanan-btn').removeClass('active selected').attr('aria-pressed', 'false');
        $(this).addClass('active selected').attr('aria-pressed', 'true');
        $('#jenis_pelayanan').val(val);
        $('#infoJenisPelayanan').addClass('d-none');
    });

    // Keyboard support
    $(document).on('keydown', '.btn-layanan, .pelayanan-card, .pelayanan-btn', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $(this).trigger('click');
        }
    });

    /* ============================================================
       5. SIMPAN PENDAFTARAN
    ============================================================ */
    $('#formPendaftaran').on('submit', function (e) {
        e.preventDefault();

        // Validasi: santri harus dipilih
        if (!$('#id_santri').val()) {
            Swal.fire({
                icon : 'warning',
                title: 'Perhatian',
                text : 'Silakan cari dan pilih santri terlebih dahulu dari panel pencarian.'
            });
            return;
        }

        // Validasi: jenis pelayanan harus dipilih
        if (!$('#jenis_pelayanan').val()) {
            $('#infoJenisPelayanan').removeClass('d-none');
            Swal.fire({
                icon : 'warning',
                title: 'Jenis Pelayanan Belum Dipilih',
                text : 'Pilih Rawat Jalan atau Rawat Inap terlebih dahulu.'
            });
            return;
        }
        $('#infoJenisPelayanan').addClass('d-none');

        var $btn = $('#btnSimpanPendaftaran')
            .prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan Data...');

        $.ajax({
            url     : 'simpan.php',
            type    : 'POST',
            data    : $(this).serialize(),
            dataType: 'json',
            success : function (res) {
                if (res.status === 'success') {
                    $('#modalTambah').modal('hide');
                    Swal.fire({
                        icon : 'success',
                        title: 'Pendaftaran Berhasil!',
                        html : '<div class="text-center my-3">' +
                               '<div class="text-muted small mb-1">Nomor Antrean Pasien:</div>' +
                               '<div class="badge bg-success fs-2 px-4 py-2 my-2 fw-bold">' + res.nomor_antrean + '</div>' +
                               '<div class="text-muted small mt-2">No. Pendaftaran: <strong>' + res.no_pendaftaran + '</strong></div>' +
                               '</div>',
                        showCancelButton: true,
                        confirmButtonText: '<i class="bi bi-printer me-1"></i> Cetak Karcis Antrean',
                        cancelButtonText : '<i class="bi bi-check-lg me-1"></i> Selesai',
                        confirmButtonColor: '#198754',
                        cancelButtonColor: '#6c757d'
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            window.open('cetak_antrean.php?id=' + res.id_pendaftaran + '&autoprint=1', '_blank');
                        }
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon : 'warning',
                        title: 'Peringatan',
                        text : res.message || 'Terjadi kesalahan saat menyimpan data.'
                    });
                }
            },
            error: function (xhr) {
                var errorMsg = 'Gagal menghubungi server. Silakan periksa koneksi atau coba lagi.';
                if (xhr.responseText) {
                    try {
                        var parsed = JSON.parse(xhr.responseText);
                        if (parsed.message) errorMsg = parsed.message;
                    } catch (e) {}
                }
                Swal.fire({
                    icon : 'error',
                    title: 'Kesalahan Sistem',
                    text : errorMsg
                });
            },
            complete: function () {
                $btn.prop('disabled', false)
                    .html('<i class="bi bi-check2-circle me-1"></i> Simpan Pendaftaran');
            }
        });
    });

    /* ============================================================
       RESET MODAL SAAT DITUTUP
    ============================================================ */
    $('#modalTambah').on('hidden.bs.modal', function () {
        if (searchRequest) searchRequest.abort();
        $('#formPendaftaran')[0].reset();
        $('#keyword').val('');
        $('#hasilPencarian').hide().html('');
        $('#infoPilihSantri').html(
            '<div class="search-empty-icon mb-2"><i class="bi bi-person-search fs-1 text-success opacity-50"></i></div>' +
            '<div class="fw-semibold text-dark mb-1">Cari Pasien Santri</div>' +
            '<small class="text-muted">Ketik minimal 2 karakter pada kolom pencarian untuk menampilkan data santri</small>'
        ).show();
        $('#infoSantri').addClass('d-none');
        $('#placeholderPilih').removeClass('d-none');
        $('#statusRMDisplay').html('');
        $('#infoJenisPelayanan').addClass('d-none');
        $('#id_santri').val('');
        $('#jenis_pelayanan').val('');
        $('.btn-layanan, .pelayanan-card, .pelayanan-btn').removeClass('active selected').attr('aria-pressed', 'false');
    });

    /* ============================================================
       6. DETAIL PENDAFTARAN MODAL
    ============================================================ */
    $(document).on('click', '.btnDetailPendaftaran', function () {
        var $el       = $(this);
        var idPend    = $el.data('id');
        var nama      = $el.data('nama')      || '-';
        var idSantri  = $el.data('idsantri')  || '-';
        var rm        = $el.data('rm')        || 'Belum memiliki RM';
        var antrean   = $el.data('antrean')   || '-';
        var noDaftar  = $el.data('no')        || '-';
        var asrama    = $el.data('asrama')    || '-';
        var kamar     = $el.data('kamar')     || '-';
        var kelas     = $el.data('kelas')     || '-';
        var sekolah   = $el.data('sekolah')   || '-';
        var pelayanan = $el.data('pelayanan') || '-';
        var status    = $el.data('status')    || '-';
        var keluhan   = $el.data('keluhan')   || '';
        var tanggal   = $el.data('tanggal')   || '-';
        var jam       = $el.data('jam')       || '';
        var petugas   = $el.data('petugas')   || '-';

        var pelBadge = pelayanan === 'RAWAT_INAP'
            ? '<span class="badge bg-danger"><i class="bi bi-hospital me-1"></i>Rawat Inap</span>'
            : '<span class="badge bg-success"><i class="bi bi-heart-pulse me-1"></i>Rawat Jalan</span>';

        var keluhanDisplay = keluhan.trim() !== ''
            ? '<div class="alert alert-light border p-2 mb-0 mt-1 small">' + escHtml(keluhan) + '</div>'
            : '<span class="text-muted fst-italic small">Tidak ada keluhan yang dicatat</span>';

        var html = `
            <div class="card mb-3 border-0 bg-light">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold mb-1 text-dark">${escHtml(nama)}</h6>
                            <div class="text-muted small">
                                ID: <span class="fw-semibold text-primary">${escHtml(idSantri)}</span> • 
                                RM: <span class="fw-semibold text-success">${escHtml(rm)}</span>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="text-muted small">No. Antrean</div>
                            <span class="badge bg-success fs-5 px-3 py-1 fw-bold">${escHtml(antrean)}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <div class="p-2 border rounded bg-white">
                        <small class="text-muted d-block" style="font-size:11px;">NO. PENDAFTARAN</small>
                        <strong class="text-dark small">${escHtml(noDaftar)}</strong>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-2 border rounded bg-white">
                        <small class="text-muted d-block" style="font-size:11px;">PELAYANAN</small>
                        ${pelBadge}
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-2 border rounded bg-white">
                        <small class="text-muted d-block" style="font-size:11px;">LOKASI SANTRI</small>
                        <span class="text-dark small fw-semibold">${escHtml(asrama)} (Kmr ${escHtml(kamar)})</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-2 border rounded bg-white">
                        <small class="text-muted d-block" style="font-size:11px;">SEKOLAH / KELAS</small>
                        <span class="text-dark small fw-semibold">${escHtml(sekolah)} - ${escHtml(kelas)}</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-2 border rounded bg-white">
                        <small class="text-muted d-block" style="font-size:11px;">TANGGAL & WAKTU</small>
                        <span class="text-dark small fw-semibold">${escHtml(tanggal)} ${escHtml(jam)}</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-2 border rounded bg-white">
                        <small class="text-muted d-block" style="font-size:11px;">PETUGAS PENDAFTAR</small>
                        <span class="text-dark small fw-semibold">${escHtml(petugas)}</span>
                    </div>
                </div>
            </div>

            <div class="border rounded p-2 bg-white mb-2">
                <small class="text-muted d-block fw-bold mb-1" style="font-size:11px;">KELUHAN AWAL</small>
                ${keluhanDisplay}
            </div>
        `;

        var actionButtons = `
            <a href="cetak_antrean.php?id=${idPend}&autoprint=1" target="_blank" class="btn btn-outline-success btn-sm">
                <i class="bi bi-printer me-1"></i> Cetak Karcis
            </a>
        `;

        if (status === 'MENUNGGU_PEMERIKSAAN' || status === 'MENUNGGU') {
            actionButtons += `
                <a href="../pemeriksaan/proses.php?id=${idPend}" class="btn btn-primary btn-sm ms-1">
                    <i class="bi bi-clipboard2-pulse me-1"></i> Periksa Pasien
                </a>
            `;
        }

        $('#modalDetailBody').html(html);
        $('#modalDetailActions').html(actionButtons);

        var mdEl = document.getElementById('modalDetail');
        if (mdEl) {
            new bootstrap.Modal(mdEl).show();
        }
    });

    /* ============================================================
       7. BATALKAN PENDAFTARAN
    ============================================================ */
    $(document).on('click', '.btnBatalPendaftaran', function () {
        var id      = $(this).data('id');
        var nama    = $(this).data('nama');
        var antrean = $(this).data('antrean');

        Swal.fire({
            title            : 'Batalkan Pendaftaran?',
            html             : 'Pendaftaran untuk santri <strong>' + escHtml(nama) + '</strong> (Antrean: <strong>' + escHtml(antrean) + '</strong>) akan dibatalkan.',
            icon             : 'warning',
            showCancelButton : true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor : '#6c757d',
            confirmButtonText : '<i class="bi bi-trash me-1"></i> Ya, Batalkan',
            cancelButtonText  : 'Tutup'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url     : 'batal.php',
                type    : 'POST',
                data    : { id_pendaftaran: id },
                dataType: 'json',
                success : function (res) {
                    if (res.status === 'success') {
                        Swal.fire({
                            icon : 'success',
                            title: 'Pendaftaran Dibatalkan',
                            text : res.message || 'Data pendaftaran berhasil dibatalkan.',
                            timer: 1600,
                            showConfirmButton: false
                        }).then(function () {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon : 'warning',
                            title: 'Gagal',
                            text : res.message || 'Tidak dapat membatalkan pendaftaran.'
                        });
                    }
                },
                error: function () {
                    Swal.fire({
                        icon : 'error',
                        title: 'Error',
                        text : 'Gagal terhubung ke server.'
                    });
                }
            });
        });
    });

    /* ============================================================
       HELPER FUNCTION
    ============================================================ */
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
