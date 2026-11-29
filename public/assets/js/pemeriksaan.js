/* ==========================================================
   SANTRISEHAT
   Modul : Pemeriksaan
========================================================== */

$(function () {

    var dtOptions = {
        responsive: true,
        language: {
            search:            'Filter:',
            searchPlaceholder: 'Cari data...',
            lengthMenu:        'Tampilkan _MENU_ data',
            info:              'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            infoEmpty:         'Tidak ada data',
            infoFiltered:      '(disaring dari _MAX_ total data)',
            zeroRecords:       '<div class="text-center py-3 text-muted"><i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>Data tidak ditemukan</div>',
            paginate:          { first: '«', last: '»', next: '›', previous: '‹' }
        }
    };

    if ($('#tablePemeriksaan').length) {
        $('#tablePemeriksaan').DataTable($.extend({}, dtOptions, {
            order: [[0, 'asc']],
            columnDefs: [{ targets: -1, orderable: false }]
        }));
    }

    if ($('#tableRiwayatPemeriksaan').length) {
        $('#tableRiwayatPemeriksaan').DataTable($.extend({}, dtOptions, {
            order: [[0, 'asc']],
            columnDefs: [{ targets: -1, orderable: false }]
        }));
    }

    // Modal Detail Rekam Medis dari Riwayat Pemeriksaan
    $(document).on('click', '.btnDetailPemeriksaan', function () {
        var id = $(this).data('id');
        var modalEl = document.getElementById('modalDetailPemeriksaan');
        if (modalEl) {
            var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            $('#modalDetailPemeriksaanBody').html(
                '<div class="text-center py-4 text-muted">' +
                '<div class="spinner-border text-success" role="status"></div>' +
                '<p class="mt-2 mb-0">Memuat detail rekam medis...</p>' +
                '</div>'
            );
            modal.show();

            $.ajax({
                url: '../rekam_medis/detail.php',
                type: 'GET',
                data: { id: id },
                success: function (html) {
                    $('#modalDetailPemeriksaanBody').html(html);
                },
                error: function () {
                    $('#modalDetailPemeriksaanBody').html(
                        '<div class="alert alert-danger mb-0">Gagal memuat detail rekam medis pasien.</div>'
                    );
                }
            });
        }
    });

    /* ======================================================
        KOMPONEN
    ====================================================== */

    const tindakan = $("#id_tindakan");

    const boxJumlah = $("#boxJumlah");

    const boxLain = $("#boxLain");

    const jumlah = $("#jumlah_tindakan");

    const satuan = $("#satuanTindakan");

    const estimasi = $("#estimasiBiaya");

    const form = $("#formPemeriksaan");



    /* ======================================================
        DEFAULT
    ====================================================== */

    boxJumlah.hide();

    boxLain.hide();

    estimasi.text("Rp 0");



    /* ======================================================
        FORMAT RUPIAH
    ====================================================== */

    function rupiah(angka){

        return "Rp " + Number(angka).toLocaleString("id-ID");

    }



    /* ======================================================
    PILIH TINDAKAN
    ====================================================== */

    tindakan.on("change", function () {

        let selected = $(this).find(":selected");

        let jenis = String(selected.data("jenis") || "").toLowerCase();

        let satuanTindakan = selected.data("satuan") || "kali";

        jumlah.val(1);

        boxJumlah.hide();

        boxLain.hide();

        if ($(this).val() == "") {

            estimasi.text("Rp 0");

            return;

        }

        if (jenis === "jumlah") {

            boxJumlah.slideDown(200);

            satuan.text(satuanTindakan);

        }
        else if (jenis === "lainnya") {

            boxLain.slideDown(200);

        }

        hitungEstimasi();

    });

    function hitungEstimasi(){

        let selected = tindakan.find(":selected");

        let harga = Number(selected.data("harga")) || 0;

        let jenis = String(selected.data("jenis") || "").toLowerCase();

        let total = harga;

        if(jenis === "jumlah"){

            total = harga * (Number(jumlah.val()) || 1);

        }

        estimasi.text(rupiah(total));

    }



    /* ======================================================
        BUTTON PLUS
    ====================================================== */

    $("#btnPlus").on("click", function(){

        jumlah.val(

            parseInt(jumlah.val()) + 1

        );

        hitungEstimasi();

    });



    /* ======================================================
        BUTTON MINUS
    ====================================================== */

    $("#btnMinus").on("click", function(){

        let nilai = parseInt(jumlah.val());

        if(nilai > 1){

            jumlah.val(nilai - 1);

            hitungEstimasi();

        }

    });
        /* ======================================================
        VALIDASI FORM
    ====================================================== */

    form.on("submit", function(e){

        e.preventDefault();

        if($("#keluhan").val().trim() == ""){

            Swal.fire({

                icon: "warning",

                title: "Perhatian",

                text: "Keluhan pasien wajib diisi."

            });

            $("#keluhan").focus();

            return;

        }

        if($("input[name='keputusan_akhir']:checked").length == 0){

            Swal.fire({

                icon: "warning",

                title: "Perhatian",

                text: "Pilih keputusan akhir."

            });

            return;

        }

        simpanPemeriksaan();

    });



    /* ======================================================
        AJAX SIMPAN
    ====================================================== */

    function simpanPemeriksaan(){

        $.ajax({

            url: "simpan.php",

            type: "POST",

            data: form.serialize(),

            dataType: "json",

            beforeSend: function(){

                Swal.fire({

                    title: "Menyimpan Pemeriksaan...",

                    text: "Mohon tunggu.",

                    allowOutsideClick: false,

                    didOpen: function(){

                        Swal.showLoading();

                    }

                });

            },

            success: function(res){

                if(res.status == "success"){

                    Swal.fire({

                        icon: "success",

                        title: "Berhasil",

                        text: res.message,

                        confirmButtonText: "OK"

                    }).then(function(){

                        window.location.href = "index.php";

                    });

                }else{

                    Swal.fire({

                        icon: "error",

                        title: "Gagal",

                        text: res.message

                    });

                }

            },

            error: function(xhr){

                console.log(xhr.responseText);

                Swal.fire({

                    icon: "error",

                    title: "Server Error",

                    text: "Terjadi kesalahan saat menyimpan data."

                });

            }

        });

    }
});