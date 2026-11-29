/* ==========================================================
| SURAT
| Author : M. Saiful Bahri
========================================================== */

(function ($) {
    'use strict';

    window.bahasaIndonesia = window.bahasaIndonesia || {
        sEmptyTable: 'Tidak ada data yang tersedia pada tabel ini',
        sInfo: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ entri',
        sInfoEmpty: 'Menampilkan 0 sampai 0 dari 0 entri',
        sInfoFiltered: '(disaring dari _MAX_ entri keseluruhan)',
        sLengthMenu: 'Tampilkan _MENU_ entri',
        sSearch: 'Cari:',
        oPaginate: {
            sFirst: 'Pertama',
            sLast: 'Terakhir',
            sNext: 'Berikutnya',
            sPrevious: 'Sebelumnya'
        }
    };

    function pilihSantri(item) {
        $('#id_santri').val(item.data('id'));
        $('#txtIdSantri').val(item.data('id'));
        $('#txtNoRM').val(item.data('rm'));
        $('#txtNama').val(item.data('nama'));
        $('#keywordSantri').val(item.data('nama'));
        $('#hasilPencarian').empty();
        $('#formSurat').slideDown(200);
        $('#jenisSurat').val('');
        $('.btnJenisSurat')
            .removeClass('active btn-primary btn-success')
            .addClass('btn-outline-primary btn-outline-success');
    }

    function hitungTanggalKembali() {
        const mulai = $('#tanggal_mulai').val();
        const lama = parseInt($('#lama_hari').val(), 10);

        if (!mulai || isNaN(lama) || lama <= 0) {
            $('#tanggal_selesai').val('');
            return;
        }

        const tgl = new Date(mulai);
        tgl.setDate(tgl.getDate() + lama);

        const hasil = `${tgl.getFullYear()}-${String(tgl.getMonth() + 1).padStart(2, '0')}-${String(tgl.getDate()).padStart(2, '0')}`;

        $('#tanggal_selesai').val(hasil);
    }

    function initLiveSearchSantri() {
        let timer = null;

        $('#keywordSantri').on('keyup', function () {
            clearTimeout(timer);

            const keyword = $(this).val().trim();

            if (keyword.length < 2) {
                $('#hasilPencarian').empty();
                $('#formSurat').slideUp(100);
                $('#id_santri').val('');
                return;
            }

            timer = setTimeout(function () {
                $.ajax({
                    url: 'ajax/search_santri.php',
                    type: 'POST',
                    data: { keyword: keyword },
                    beforeSend: function () {
                        $('#hasilPencarian').html(`
                            <div class="text-center py-3 text-muted">
                                <div class="spinner-border spinner-border-sm me-2"></div>
                                Mencari santri...
                            </div>
                        `);
                    },
                    success: function (response) {
                        $('#hasilPencarian').html(response);
                    },
                    error: function () {
                        $('#hasilPencarian').html(`
                            <div class="text-danger py-3">
                                Gagal mengambil data.
                            </div>
                        `);
                    }
                });
            }, 300);
        });
    }

    function initJenisSuratSelection() {
        $(document).on('click', '.btnJenisSurat', function () {
            $('.btnJenisSurat')
                .removeClass('active btn-primary btn-success')
                .addClass('btn-outline-primary btn-outline-success');

            $(this)
                .removeClass('btn-outline-primary btn-outline-success')
                .addClass($(this).data('jenis') === 'RUJUK' ? 'btn-primary active' : 'btn-success active');

            $('#jenisSurat').val($(this).data('jenis'));
        });
    }

    function initFormValidation() {
        $('#formDaftarSurat').on('submit', function (e) {
            if ($('#id_santri').val() === '') {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Santri belum dipilih',
                    text: 'Silakan pilih santri terlebih dahulu.'
                });
                return false;
            }

            if ($('#jenisSurat').val() === '') {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Jenis surat belum dipilih',
                    text: 'Silakan pilih jenis surat.'
                });
                return false;
            }

            return true;
        });
    }

    function submitHapusDraft(id) {
        $('<form>', {
            method: 'POST',
            action: 'simpan.php'
        })
            .append($('<input>', { type: 'hidden', name: 'aksi', value: 'hapus' }))
            .append($('<input>', { type: 'hidden', name: 'id_surat', value: id }))
            .appendTo('body')
            .submit();
    }

    function initHapusDraft() {
        $(document).on('click', '.btnHapus', function () {
            const id = $(this).data('id');

            Swal.fire({
                title: 'Hapus Draft Surat?',
                text: 'Draft surat yang dihapus tidak dapat dikembalikan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545'
            }).then((result) => {
                if (result.isConfirmed) {
                    submitHapusDraft(id);
                }
            });
        });
    }

    function initTanggalKembali() {
        $('#tanggal_mulai, #lama_hari').on('change input keyup', hitungTanggalKembali);
        hitungTanggalKembali();
    }

    function initPilihanSantri() {
        $(document).on('click', '.pilihSantri', function () {
            pilihSantri($(this));
        });
    }

    function initDataTable() {
        if ($('#tableSurat').length && $.fn.DataTable) {
            const table = $('#tableSurat').DataTable({
                responsive: true,
                pageLength: 10,
                ordering: false,
                language: {
                    search: '',
                    searchPlaceholder: 'Cari data...',
                    url: null,
                    ...window.bahasaIndonesia
                }
            });

            $('#searchSurat').on('keyup', function () {
                table.search($(this).val()).draw();
            });
        }
    }

    $(document).ready(function () {
        initLiveSearchSantri();
        initJenisSuratSelection();
        initFormValidation();
        initPilihanSantri();
        initHapusDraft();
        initTanggalKembali();
        initDataTable();
    });

})(jQuery);
