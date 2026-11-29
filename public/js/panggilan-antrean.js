/**
 * Modul Panggilan Antrean Suara (Compatibility Wrapper)
 * SantriSehat V2 - Clinical Front Office & Queue Paging Engine
 * 
 * Modul ini berfungsi sebagai penyedia fungsi helper kompatibilitas untuk suite pengujian
 * serta delegasi pemanggilan suara tanpa mendaftarkan event listener duplikat.
 */

(function() {
    'use strict';

    // Pastikan tidak ada duplikasi click listener pada window
    window.currentUtterance = window.currentUtterance || null;

    window.formatNamaSantriSuara = window.formatNamaSantriSuara || function(nama) {
        return nama ? nama.trim() : 'Pasien';
    };

    window.ejaNomorAntrean = window.ejaNomorAntrean || function(nomor) {
        if (!nomor) return '';
        return nomor.replace('-', ' ')
            .replace(/([A-Za-z]+)(\d+)/, '$1 $2')
            .replace(/(\d)(?=\d)/g, '$1 ');
    };

    window.formatKalimatTujuan = window.formatKalimatTujuan || function(tujuan) {
        return tujuan ? tujuan.trim() : 'Ruang Pelayanan';
    };

    window.playSynthesizerChime = window.playSynthesizerChime || function() {
        if (window.antreanQueueManager && window.antreanQueueManager.audioBel) {
            window.antreanQueueManager.audioBel.currentTime = 0;
            window.antreanQueueManager.audioBel.play().catch(() => {});
        }
    };
})();
