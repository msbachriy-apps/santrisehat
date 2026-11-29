$(function () {

    console.log("=== Pembayaran Proses Loaded ===");

    const biayaPendaftaran = Number($("#formPembayaran").data("biaya")) || 0;
    const hargaManual = $("#harga_manual");
    const textBiaya = $("#textBiayaTindakan");
    const textTotal = $("#textTotal");
    const btnBayar = $("#btnBayar");

    function rupiah(angka) {
        return "Rp " + Number(angka).toLocaleString("id-ID");
    }

    function hitungTotal() {
        if (!hargaManual.length) return;

        let biaya = parseFloat(hargaManual.val()) || 0;
        let total = biayaPendaftaran + biaya;

        textBiaya.text(rupiah(biaya));
        textTotal.text(rupiah(total));
    }

    if (hargaManual.length) {
        hargaManual.on("keyup change input", function () {
            hitungTotal();
        });
    }

    $("form").on("submit", function () {
        btnBayar
            .prop("disabled", true)
            .html('<span class="spinner-border spinner-border-sm"></span> Memproses...');
    });

    hitungTotal();

});
