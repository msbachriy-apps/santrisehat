<?php

declare(strict_types=1);

use App\Http\Controllers\ApotekController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MasterObatController;
use App\Http\Controllers\MasterPenyakitController;
use App\Http\Controllers\MasterSantriController;
use App\Http\Controllers\MasterTindakanController;
use App\Http\Controllers\PemeriksaanController;
use App\Http\Controllers\RawatInapController;
use App\Http\Controllers\RekamMedisController;
use App\Http\Controllers\ObatController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenyakitController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\SuratController;
use App\Http\Controllers\TindakanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Root: Portal Welcome Kiosk Mandiri & Gerbang Login Staf
Route::get('/', [KioskController::class, 'welcome'])->name('welcome');
Route::get('/welcome', [KioskController::class, 'welcome']);

// Public Kiosk Pendaftaran Mandiri (Pencarian Data & Scan QR Code)
Route::get('/kiosk', [KioskController::class, 'index'])->name('kiosk.index');
Route::get('/pendaftaran/kiosk', [KioskController::class, 'index'])->name('pendaftaran.kiosk');
Route::get('/kiosk/search', [KioskController::class, 'searchSantri'])->middleware('throttle:30,1')->name('kiosk.search');
Route::match(['get', 'post'], '/kiosk/cek-santri', [KioskController::class, 'cekSantri'])->middleware('throttle:30,1')->name('kiosk.cek_santri');
Route::match(['get', 'post'], '/kiosk/cek-santri-alias', [KioskController::class, 'cekSantri'])->middleware('throttle:30,1')->name('kiosk.cek-santri');
Route::post('/kiosk/register', [KioskController::class, 'register'])->middleware('throttle:15,1')->name('kiosk.register');
Route::post('/kiosk/daftar', [KioskController::class, 'daftar'])->middleware('throttle:15,1')->name('kiosk.daftar');
Route::post('/kiosk/daftar-baru', [KioskController::class, 'registerBaru'])->middleware('throttle:10,1')->name('kiosk.register_baru');
Route::get('/kiosk/cetak/{id}', [PendaftaranController::class, 'cetakAntrean'])->name('kiosk.cetak');

// Layar Display Antrean Monitor TV & Polling Real-time Suara (Publik Tanpa Login)
Route::get('/display-antrean', [PendaftaranController::class, 'displayAntrean'])->name('display-antrean');
Route::get('/antrean/display', [PendaftaranController::class, 'displayAntrean'])->name('antrean.display');
Route::get('/tv', [PendaftaranController::class, 'displayAntrean'])->name('tv.display');
Route::get('/display-tv', [PendaftaranController::class, 'displayAntrean'])->name('display.tv');
Route::get('/api/antrean/active-call', [PendaftaranController::class, 'activeCall'])->middleware('throttle:120,1')->name('api.antrean.active-call');
Route::get('/api/antrean/display-data', [PendaftaranController::class, 'displayData'])->middleware('throttle:120,1')->name('api.antrean.display-data');
Route::post('/api/antrean/reset-display', [PendaftaranController::class, 'resetDisplay'])->middleware('throttle:30,1')->name('api.antrean.reset-display');
Route::post('/antrean/reset-display', [PendaftaranController::class, 'resetDisplay'])->middleware('throttle:30,1')->name('antrean.reset-display');
Route::get('/api/antrean/tts', [PendaftaranController::class, 'ttsAudio'])->middleware('throttle:30,1')->name('api.antrean.tts');

// Healthcheck / Ping endpoint for real-time network connectivity status
Route::get('/ping', fn() => response()->json(['status' => 'ok', 'time' => now()->timestamp]))->name('ping');


// Guest Routes (Login & Otentikasi)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

// Authenticated Routes
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard Utama (Semua Role Terotentikasi)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Modul Profil Pengguna & Keamanan (Semua Role Terotentikasi)
    Route::get('/profil', [ProfileController::class, 'index'])->name('profil.index');
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password');

    // Live AJAX Search Santri (Dapat diakses di seluruh menu sistem)
    Route::get('/santri/search', [SantriController::class, 'search'])->name('santri.search');

    // Endpoint Status Klinis Santri Hari Ini (Terotentikasi untuk staf pendaftaran & medis)
    Route::get('/api/santri/{id}/status-hari-ini', [PendaftaranController::class, 'statusHariIni'])->name('api.santri.status-hari-ini');
    Route::get('/santri/{id}/status-hari-ini', [PendaftaranController::class, 'statusHariIni'])->name('santri.status-hari-ini');

    // Modul Pemeriksaan Klinis (ADMIN, DOKTER, PERAWAT)
    Route::middleware('role:ADMIN,DOKTER,PERAWAT')->group(function (): void {
        Route::get('/pemeriksaan', [PemeriksaanController::class, 'index'])->name('pemeriksaan.index');
        Route::get('/pemeriksaan/antrean', [PemeriksaanController::class, 'antrean'])->name('pemeriksaan.antrean');
        Route::get('/pemeriksaan/create/{id}', [PemeriksaanController::class, 'create'])->name('pemeriksaan.create')->whereNumber('id');
        Route::get('/pemeriksaan/{id}/periksa', [PemeriksaanController::class, 'create'])->name('pemeriksaan.periksa')->whereNumber('id');
        Route::get('/pemeriksaan/{id}/proses', [PemeriksaanController::class, 'create'])->name('pemeriksaan.proses')->whereNumber('id');
        Route::post('/pemeriksaan', [PemeriksaanController::class, 'store'])->name('pemeriksaan.store');
        Route::get('/pemeriksaan/{id}', [PemeriksaanController::class, 'show'])->name('pemeriksaan.show')->whereNumber('id');
        Route::get('/pemeriksaan/{id}/edit', [PemeriksaanController::class, 'edit'])->name('pemeriksaan.edit')->whereNumber('id');
        Route::put('/pemeriksaan/{id}', [PemeriksaanController::class, 'update'])->name('pemeriksaan.update')->whereNumber('id');
    });

    // Modul Apotek & Dispensing Resep (ADMIN, APOTEKER)
    Route::middleware('role:ADMIN,APOTEKER')->group(function (): void {
        Route::get('/apotek', [ApotekController::class, 'index'])->name('apotek.index');
        Route::get('/apotek/antrean', [ApotekController::class, 'antrean'])->name('apotek.antrean');
        Route::get('/apotek/{id}', [ApotekController::class, 'show'])->name('apotek.show')->whereNumber('id');
        Route::get('/apotek/{id}/cetak-etiket', [ApotekController::class, 'cetakEtiket'])->name('apotek.cetak-etiket')->whereNumber('id');
        Route::put('/apotek/{id}/riwayat', [ApotekController::class, 'updateRiwayat'])->name('apotek.update-riwayat')->whereNumber('id');
        Route::post('/apotek/dispense', [ApotekController::class, 'dispense'])->name('apotek.dispense');
        Route::post('/apotek/{id}/dispense', [ApotekController::class, 'dispense'])->name('apotek.dispense.id')->whereNumber('id');
        Route::post('/apotek/{id}/serahkan', [ApotekController::class, 'dispense'])->name('apotek.serahkan')->whereNumber('id');

        // Aliases for /resep and /farmasi routes
        Route::get('/resep', [ApotekController::class, 'index'])->name('resep.index');
        Route::get('/resep/antrean', [ApotekController::class, 'antrean'])->name('resep.antrean');
        Route::get('/resep/{id}', [ApotekController::class, 'show'])->name('resep.show')->whereNumber('id');
        Route::get('/farmasi', [ApotekController::class, 'index'])->name('farmasi.index');
        Route::get('/farmasi/antrean', [ApotekController::class, 'antrean'])->name('farmasi.antrean');
    });

    // Modul Rekam Medis / EMR (ADMIN, DOKTER, PERAWAT, PENGURUS)
    Route::middleware('role:ADMIN,DOKTER,PERAWAT,PENGURUS')->group(function (): void {
        Route::get('/rekam-medis', [RekamMedisController::class, 'index'])->name('rekam-medis.index');
        Route::get('/rekam-medis/{id}', [RekamMedisController::class, 'showSantri'])->name('rekam-medis.show');
        Route::get('/rekam-medis/santri/{id}', [RekamMedisController::class, 'showSantri'])->name('rekam-medis.santri');
        Route::get('/rekam-medis/{id}/cetak', [RekamMedisController::class, 'cetakResume'])->name('rekam-medis.cetak');
        Route::get('/rekam-medis/{id}/cetak-resume', [RekamMedisController::class, 'cetakResume'])->name('rekam-medis.cetak_resume');
    });

    // Modul Kasir & Pembayaran (ADMIN, FO, KASIR, PENGURUS)
    Route::middleware('role:ADMIN,FO,KASIR,PENGURUS')->group(function (): void {
        Route::get('/pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('/pembayaran/{id}', [PembayaranController::class, 'show'])->name('pembayaran.show')->whereNumber('id');
        Route::post('/pembayaran/{id}/bayar', [PembayaranController::class, 'bayar'])->name('pembayaran.bayar')->whereNumber('id');
        Route::post('/pembayaran/{id}/proses', [PembayaranController::class, 'bayar'])->name('pembayaran.proses')->whereNumber('id');
        Route::post('/pembayaran/bayar', [PembayaranController::class, 'bayar'])->name('pembayaran.bayar.post');
        Route::post('/pembayaran/proses', [PembayaranController::class, 'bayar'])->name('pembayaran.proses.post');
        Route::post('/pembayaran/{id}/refund-surat', [PembayaranController::class, 'refundSurat'])->name('pembayaran.refund_surat')->whereNumber('id');
        Route::post('/pembayaran/{id}/refund', [PembayaranController::class, 'refundSurat'])->name('pembayaran.refund')->whereNumber('id');
        Route::get('/pembayaran/{id}/cetak', [PembayaranController::class, 'cetakNota'])->name('pembayaran.cetak')->whereNumber('id');
        Route::get('/pembayaran/{id}/cetak-nota', [PembayaranController::class, 'cetakNota'])->name('pembayaran.cetak_nota')->whereNumber('id');

        // Aliases for /kasir routes
        Route::get('/kasir', [PembayaranController::class, 'index'])->name('kasir.index');
        Route::get('/kasir/antrean', [KasirController::class, 'antrean'])->name('kasir.antrean');
        Route::get('/kasir/{id}', [PembayaranController::class, 'show'])->name('kasir.show')->whereNumber('id');
        Route::post('/kasir/{id}/bayar', [PembayaranController::class, 'bayar'])->name('kasir.bayar.id')->whereNumber('id');
        Route::post('/kasir/bayar', [KasirController::class, 'bayar'])->name('kasir.bayar');
        Route::post('/kasir/{id}/refund-surat', [PembayaranController::class, 'refundSurat'])->name('kasir.refund_surat')->whereNumber('id');
        Route::get('/kasir/{id}/cetak', [PembayaranController::class, 'cetakNota'])->name('kasir.cetak')->whereNumber('id');

        // Fitur Kelola Keuangan (Arus Kas, Uang Masuk Otomatis/Manual & Uang Keluar)
        Route::get('/keuangan', [PembayaranController::class, 'keuangan'])->name('keuangan.index');
        Route::post('/keuangan/transaksi', [PembayaranController::class, 'storeTransaksiKeuangan'])->name('keuangan.store');
        Route::delete('/keuangan/transaksi/{id}', [PembayaranController::class, 'destroyTransaksiKeuangan'])->name('keuangan.destroy')->whereNumber('id');
        Route::get('/keuangan/cetak-rekap', [PembayaranController::class, 'cetakRekapKeuangan'])->name('keuangan.cetak_rekap');
    });

    // Modul Rawat Inap (ADMIN, DOKTER, PERAWAT)
    Route::middleware('role:ADMIN,DOKTER,PERAWAT')->group(function (): void {
        Route::get('/rawat-inap', [RawatInapController::class, 'index'])->name('rawat-inap.index');
        Route::get('/rawat-inap/create', [RawatInapController::class, 'create'])->name('rawat-inap.create');
        Route::post('/rawat-inap', [RawatInapController::class, 'admisi'])->name('rawat-inap.store');
        Route::post('/rawat-inap/admisi', [RawatInapController::class, 'admisi'])->name('rawat-inap.admisi');
        Route::get('/rawat-inap/{id}', [RawatInapController::class, 'show'])->name('rawat-inap.show')->whereNumber('id');
        Route::post('/rawat-inap/{id}/visit', [RawatInapController::class, 'visit'])->name('rawat-inap.visit')->whereNumber('id');
        Route::post('/rawat-inap/{id}/observasi', [RawatInapController::class, 'visit'])->name('rawat-inap.observasi')->whereNumber('id');
        Route::post('/rawat-inap/{id}/checkout', [RawatInapController::class, 'checkout'])->name('rawat-inap.checkout')->whereNumber('id');
        Route::post('/rawat-inap/{id}/permintaan-apotek/{apotekId}/batal', [RawatInapController::class, 'batalPermintaanApotek'])->name('rawat-inap.permintaan-apotek.batal')->whereNumber(['id', 'apotekId']);
        Route::post('/rawat-inap/kamar', [RawatInapController::class, 'storeKamar'])->name('rawat-inap.kamar.store');
        Route::put('/rawat-inap/kamar/{id}', [RawatInapController::class, 'updateKamar'])->name('rawat-inap.kamar.update')->whereNumber('id');
        Route::post('/rawat-inap/kamar/{id}/toggle', [RawatInapController::class, 'toggleKamar'])->name('rawat-inap.kamar.toggle')->whereNumber('id');
        Route::delete('/rawat-inap/kamar/{id}', [RawatInapController::class, 'destroyKamar'])->name('rawat-inap.kamar.destroy')->whereNumber('id');
    });

    // Modul Persuratan (ADMIN, DOKTER, PERAWAT, PENGURUS)
    Route::middleware('role:ADMIN,DOKTER,PERAWAT,PENGURUS')->group(function (): void {
        Route::get('/surat', [SuratController::class, 'index'])->name('surat.index');
        Route::get('/surat/create', [SuratController::class, 'create'])->name('surat.create');
        Route::post('/surat', [SuratController::class, 'store'])->name('surat.store');
        Route::get('/surat/{id}', [SuratController::class, 'show'])->name('surat.show')->whereNumber('id');
        Route::get('/surat/{id}/edit', [SuratController::class, 'edit'])->name('surat.edit')->whereNumber('id');
        Route::put('/surat/{id}', [SuratController::class, 'update'])->name('surat.update')->whereNumber('id');
        Route::post('/surat/{id}/approve', [SuratController::class, 'approve'])->name('surat.approve')->whereNumber('id');
        Route::get('/surat/{id}/cetak', [SuratController::class, 'cetak'])->name('surat.cetak')->whereNumber('id');
        Route::post('/surat/{id}/batal', [SuratController::class, 'batal'])->name('surat.batal')->whereNumber('id');
        Route::delete('/surat/{id}', [SuratController::class, 'destroy'])->name('surat.destroy')->whereNumber('id');

        // Alias rute /surat-medis
        Route::get('/surat-medis', [SuratController::class, 'index'])->name('surat-medis.index');
        Route::post('/surat-medis/{id}/approve', [SuratController::class, 'approve'])->name('surat-medis.approve')->whereNumber('id');
        Route::get('/surat-medis/{id}/cetak', [SuratController::class, 'cetak'])->name('surat-medis.cetak')->whereNumber('id');
    });

    // Modul Laporan & Statistik (ADMIN, ADMIN_MASTER, PENGURUS, DOKTER, PERAWAT)
    Route::middleware('role:ADMIN,ADMIN_MASTER,PENGURUS,DOKTER,PERAWAT')->group(function (): void {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/kunjungan', [LaporanController::class, 'kunjungan'])->name('laporan.kunjungan');
        Route::get('/laporan/top-penyakit', [LaporanController::class, 'topPenyakit'])->name('laporan.top-penyakit');
        Route::get('/laporan/pengeluaran-obat', [LaporanController::class, 'pengeluaranObat'])->name('laporan.pengeluaran-obat');
        Route::get('/laporan/mutasi-obat', [LaporanController::class, 'mutasiObat'])->name('laporan.mutasi-obat');
        Route::get('/laporan/keuangan-kasir', [LaporanController::class, 'keuanganKasir'])->name('laporan.keuangan-kasir');
        Route::get('/laporan/export/kunjungan', [LaporanController::class, 'exportKunjunganCsv'])->name('laporan.export.kunjungan');
        Route::get('/laporan/export/morbiditas', [LaporanController::class, 'exportMorbiditasCsv'])->name('laporan.export.morbiditas');
        Route::get('/laporan/export/obat', [LaporanController::class, 'exportObatCsv'])->name('laporan.export.obat');
        Route::get('/laporan/export/keuangan', [LaporanController::class, 'exportKeuanganCsv'])->name('laporan.export.keuangan');
        Route::get('/laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');
    });

    // Aksi Pemanggilan Antrean Suara (ADMIN, ADMIN_MASTER, SUPERADMIN, SUPER_ADMIN, FO, PERAWAT, DOKTER, APOTEKER, KASIR, PENGURUS)
    Route::middleware('role:ADMIN,ADMIN_MASTER,SUPERADMIN,SUPER_ADMIN,FO,PERAWAT,DOKTER,APOTEKER,KASIR,PENGURUS')->group(function (): void {
        Route::post('/pendaftaran/{id}/panggil', [PendaftaranController::class, 'panggil'])->name('pendaftaran.panggil')->whereNumber('id');
    });

    // Modul Pendaftaran Pasien (ADMIN, FO, PERAWAT)
    Route::middleware('role:ADMIN,FO,PERAWAT')->group(function (): void {
        Route::get('/pendaftaran/search-santri', [SantriController::class, 'search'])->name('pendaftaran.search-santri');
        Route::get('/pendaftaran', [PendaftaranController::class, 'index'])->name('pendaftaran.index');
        Route::get('/pendaftaran/history', [PendaftaranController::class, 'history'])->name('pendaftaran.history');
        Route::get('/pendaftaran/antrean', [PendaftaranController::class, 'index'])->name('pendaftaran.antrean');
        Route::get('/pendaftaran/create', [PendaftaranController::class, 'create'])->name('pendaftaran.create');
        Route::post('/pendaftaran', [PendaftaranController::class, 'store'])->name('pendaftaran.store');
        Route::post('/pendaftaran/baru', [PendaftaranController::class, 'storeBaru'])->name('pendaftaran.store-baru');
        Route::post('/pendaftaran/store-baru', [PendaftaranController::class, 'storeBaru'])->name('pendaftaran.store_baru');
        Route::get('/pendaftaran/{id}', [PendaftaranController::class, 'show'])->name('pendaftaran.show')->whereNumber('id');
        Route::get('/pendaftaran/{id}/edit', [PendaftaranController::class, 'edit'])->name('pendaftaran.edit')->whereNumber('id');
        Route::put('/pendaftaran/{id}', [PendaftaranController::class, 'update'])->name('pendaftaran.update')->whereNumber('id');
        Route::get('/pendaftaran/{id}/cetak', [PendaftaranController::class, 'cetakAntrean'])->name('pendaftaran.cetak')->whereNumber('id');
        Route::post('/pendaftaran/{id}/status', [PendaftaranController::class, 'updateStatus'])->name('pendaftaran.status')->whereNumber('id');
        Route::post('/pendaftaran/{id}/batal', [PendaftaranController::class, 'batal'])->name('pendaftaran.batal')->whereNumber('id');
        Route::delete('/pendaftaran/{id}', [PendaftaranController::class, 'destroy'])->name('pendaftaran.destroy')->whereNumber('id');
    });

    // Modul Master Santri (ADMIN, ADMIN_MASTER, FO, PERAWAT)
    Route::middleware('role:ADMIN,ADMIN_MASTER,FO,PERAWAT')->group(function (): void {
        Route::get('/santri/template', [SantriController::class, 'downloadTemplate'])->name('santri.template');
        Route::get('/santri/template-import', [SantriController::class, 'downloadTemplate'])->name('santri.template-import');
        Route::post('/santri/import', [SantriController::class, 'import'])->name('santri.import');
        Route::post('/santri/import/rollback', [SantriController::class, 'rollbackImport'])->name('santri.import.rollback');
        Route::post('/santri/import/approve', [SantriController::class, 'approveImport'])->name('santri.import.approve');
        Route::get('/santri/cetak-kartu', [SantriController::class, 'cetakKartuMassal'])->name('santri.cetak-kartu');
        Route::get('/santri/{id}/kartu', [SantriController::class, 'cetakKartu'])->name('santri.kartu');
        Route::get('/santri', [SantriController::class, 'index'])->name('santri.index');
        Route::get('/santri/create', [SantriController::class, 'create'])->name('santri.create');
        Route::post('/santri', [SantriController::class, 'store'])->name('santri.store');
        Route::get('/santri/{id}', [SantriController::class, 'show'])->name('santri.show');
        Route::get('/santri/{id}/edit', [SantriController::class, 'edit'])->name('santri.edit');
        Route::put('/santri/{id}', [SantriController::class, 'update'])->name('santri.update');
        Route::delete('/santri/{id}', [SantriController::class, 'destroy'])->name('santri.destroy');

        // Aliases for /master/santri
        Route::get('/master/santri', [SantriController::class, 'index'])->name('master.santri.index');
        Route::post('/master/santri', [SantriController::class, 'store'])->name('master.santri.store');
        Route::get('/master/santri/{id}', [SantriController::class, 'show'])->name('master.santri.show');
        Route::put('/master/santri/{id}', [SantriController::class, 'update'])->name('master.santri.update');
        Route::delete('/master/santri/{id}', [SantriController::class, 'destroy'])->name('master.santri.destroy');
    });

    // Endpoint AJAX Pencarian Obat (ADMIN, APOTEKER, DOKTER, PERAWAT)
    Route::middleware('role:ADMIN,APOTEKER,DOKTER,PERAWAT')->group(function (): void {
        Route::get('/obat/search', [ObatController::class, 'search'])->name('obat.search');
    });

    // Modul Master Data Farmasi / Obat (ADMIN, APOTEKER)
    Route::middleware('role:ADMIN,APOTEKER')->group(function (): void {
        Route::get('/obat', [ObatController::class, 'index'])->name('obat.index');
        Route::get('/obat/create', [ObatController::class, 'create'])->name('obat.create');
        Route::post('/obat', [ObatController::class, 'store'])->name('obat.store');
        Route::get('/obat/{id}', [ObatController::class, 'show'])->name('obat.show')->whereNumber('id');
        Route::get('/obat/{id}/edit', [ObatController::class, 'edit'])->name('obat.edit')->whereNumber('id');
        Route::put('/obat/{id}', [ObatController::class, 'update'])->name('obat.update')->whereNumber('id');
        Route::delete('/obat/{id}', [ObatController::class, 'destroy'])->name('obat.destroy')->whereNumber('id');
        Route::post('/obat/{id}/adjust-stock', [ObatController::class, 'adjustStock'])->name('obat.adjust-stock')->whereNumber('id');
        Route::post('/obat/{id}/stok-masuk', [ObatController::class, 'stokMasuk'])->name('obat.stok-masuk.id')->whereNumber('id');
        Route::post('/obat/stok-masuk', [ObatController::class, 'stokMasuk'])->name('obat.stok-masuk');
        Route::get('/obat/{id}/kartu-stok', [ObatController::class, 'kartuStok'])->name('obat.kartu-stok')->whereNumber('id');

        // Template & CSV Import routes
        Route::get('/master-obat/template', [MasterObatController::class, 'downloadTemplate'])->name('master-obat.template');
        Route::get('/master-obat/export-stok', [MasterObatController::class, 'exportStok'])->name('master-obat.export-stok');
        Route::post('/master-obat/import', [MasterObatController::class, 'import'])->name('master-obat.import');
        Route::post('/master-obat/import/rollback', [MasterObatController::class, 'rollbackImport'])->name('master-obat.import.rollback');
        Route::post('/master-obat/import/approve', [MasterObatController::class, 'approveImport'])->name('master-obat.import.approve');
        Route::get('/obat/template', [ObatController::class, 'downloadTemplate'])->name('obat.template');
        Route::post('/obat/import', [ObatController::class, 'import'])->name('obat.import');
        Route::post('/obat/import/rollback', [MasterObatController::class, 'rollbackImport'])->name('obat.import.rollback');
        Route::post('/obat/import/approve', [MasterObatController::class, 'approveImport'])->name('obat.import.approve');

        // Aliases for /master/obat
        Route::get('/master/obat', [ObatController::class, 'index'])->name('master.obat.index');
        Route::get('/master-obat', [ObatController::class, 'index'])->name('master-obat.index');
        Route::post('/master/obat', [ObatController::class, 'store'])->name('master.obat.store');
        Route::get('/master/obat/{id}', [ObatController::class, 'show'])->name('master.obat.show')->whereNumber('id');
        Route::put('/master/obat/{id}', [ObatController::class, 'update'])->name('master.obat.update')->whereNumber('id');
        Route::delete('/master/obat/{id}', [ObatController::class, 'destroy'])->name('master.obat.destroy')->whereNumber('id');
        Route::post('/master/obat/{id}/adjust-stock', [ObatController::class, 'adjustStock'])->name('master.obat.adjust-stock')->whereNumber('id');
        Route::post('/master/obat/{id}/stok-masuk', [ObatController::class, 'stokMasuk'])->name('master.obat.stok-masuk.id')->whereNumber('id');
        Route::post('/master/obat/stok-masuk', [ObatController::class, 'stokMasuk'])->name('master.obat.stok-masuk');
        Route::get('/master/obat/{id}/kartu-stok', [ObatController::class, 'kartuStok'])->name('master.obat.kartu-stok')->whereNumber('id');
    });

    // Modul Master Diagnosa / Penyakit (ADMIN, ADMIN_MASTER, DOKTER, PERAWAT)
    Route::middleware('role:ADMIN,ADMIN_MASTER,DOKTER,PERAWAT')->group(function (): void {
        Route::get('/penyakit/search', [PenyakitController::class, 'search'])->name('penyakit.search');
        Route::get('/penyakit', [PenyakitController::class, 'index'])->name('penyakit.index');
        Route::get('/penyakit/create', [PenyakitController::class, 'create'])->name('penyakit.create');
        Route::post('/penyakit', [PenyakitController::class, 'store'])->name('penyakit.store');
        Route::get('/penyakit/{id}', [PenyakitController::class, 'show'])->name('penyakit.show')->whereNumber('id');
        Route::get('/penyakit/{id}/edit', [PenyakitController::class, 'edit'])->name('penyakit.edit')->whereNumber('id');
        Route::put('/penyakit/{id}', [PenyakitController::class, 'update'])->name('penyakit.update')->whereNumber('id');
        Route::delete('/penyakit/{id}', [PenyakitController::class, 'destroy'])->name('penyakit.destroy')->whereNumber('id');

        // Template & CSV Import routes
        Route::get('/master-penyakit/template', [MasterPenyakitController::class, 'downloadTemplate'])->name('master-penyakit.template');
        Route::post('/master-penyakit/import', [MasterPenyakitController::class, 'import'])->name('master-penyakit.import');
        Route::post('/master-penyakit/import/rollback', [MasterPenyakitController::class, 'rollbackImport'])->name('master-penyakit.import.rollback');
        Route::post('/master-penyakit/import/approve', [MasterPenyakitController::class, 'approveImport'])->name('master-penyakit.import.approve');
        Route::get('/penyakit/template', [PenyakitController::class, 'downloadTemplate'])->name('penyakit.template');
        Route::post('/penyakit/import', [PenyakitController::class, 'import'])->name('penyakit.import');
        Route::post('/penyakit/import/rollback', [MasterPenyakitController::class, 'rollbackImport'])->name('penyakit.import.rollback');
        Route::post('/penyakit/import/approve', [MasterPenyakitController::class, 'approveImport'])->name('penyakit.import.approve');

        // Aliases for /master/penyakit
        Route::get('/master/penyakit', [PenyakitController::class, 'index'])->name('master.penyakit.index');
        Route::post('/master/penyakit', [PenyakitController::class, 'store'])->name('master.penyakit.store');
        Route::get('/master/penyakit/{id}', [PenyakitController::class, 'show'])->name('master.penyakit.show')->whereNumber('id');
        Route::put('/master/penyakit/{id}', [PenyakitController::class, 'update'])->name('master.penyakit.update')->whereNumber('id');
        Route::delete('/master/penyakit/{id}', [PenyakitController::class, 'destroy'])->name('master.penyakit.destroy')->whereNumber('id');
    });

    // Modul Master Tindakan Medis (ADMIN, ADMIN_MASTER, DOKTER, PERAWAT)
    Route::middleware('role:ADMIN,ADMIN_MASTER,DOKTER,PERAWAT')->group(function (): void {
        Route::get('/tindakan/search', [TindakanController::class, 'search'])->name('tindakan.search');
        Route::get('/tindakan', [TindakanController::class, 'index'])->name('tindakan.index');
        Route::get('/tindakan/create', [TindakanController::class, 'create'])->name('tindakan.create');
        Route::post('/tindakan', [TindakanController::class, 'store'])->name('tindakan.store');
        Route::get('/tindakan/{id}', [TindakanController::class, 'show'])->name('tindakan.show')->whereNumber('id');
        Route::get('/tindakan/{id}/edit', [TindakanController::class, 'edit'])->name('tindakan.edit')->whereNumber('id');
        Route::put('/tindakan/{id}', [TindakanController::class, 'update'])->name('tindakan.update')->whereNumber('id');
        Route::delete('/tindakan/{id}', [TindakanController::class, 'destroy'])->name('tindakan.destroy')->whereNumber('id');

        // Template & CSV Import routes
        Route::get('/master-tindakan/template', [MasterTindakanController::class, 'downloadTemplate'])->name('master-tindakan.template');
        Route::post('/master-tindakan/import', [MasterTindakanController::class, 'import'])->name('master-tindakan.import');
        Route::post('/master-tindakan/import/rollback', [MasterTindakanController::class, 'rollbackImport'])->name('master-tindakan.import.rollback');
        Route::post('/master-tindakan/import/approve', [MasterTindakanController::class, 'approveImport'])->name('master-tindakan.import.approve');
        Route::get('/tindakan/template', [TindakanController::class, 'downloadTemplate'])->name('tindakan.template');
        Route::post('/tindakan/import', [TindakanController::class, 'import'])->name('tindakan.import');
        Route::post('/tindakan/import/rollback', [MasterTindakanController::class, 'rollbackImport'])->name('tindakan.import.rollback');
        Route::post('/tindakan/import/approve', [MasterTindakanController::class, 'approveImport'])->name('tindakan.import.approve');

        // Aliases for /master/tindakan
        Route::get('/master/tindakan', [TindakanController::class, 'index'])->name('master.tindakan.index');
        Route::post('/master/tindakan', [TindakanController::class, 'store'])->name('master.tindakan.store');
        Route::get('/master/tindakan/{id}', [TindakanController::class, 'show'])->name('master.tindakan.show')->whereNumber('id');
        Route::put('/master/tindakan/{id}', [TindakanController::class, 'update'])->name('master.tindakan.update')->whereNumber('id');
        Route::delete('/master/tindakan/{id}', [TindakanController::class, 'destroy'])->name('master.tindakan.destroy')->whereNumber('id');
    });

    // Modul User Management & Pengaturan (Khusus Super Admin: ADMIN)
    Route::middleware('role:ADMIN')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{id}', [UserController::class, 'show'])->name('users.show');
        Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');

        // Modul Pengaturan Profil & Branding Sistem
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::post('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update.put');
        Route::post('/pengaturan/roles', [PengaturanController::class, 'updateRoles'])->name('pengaturan.update-roles');
        Route::post('/pengaturan/reset-data', [PengaturanController::class, 'resetData'])->name('pengaturan.reset-data');
        Route::post('/pengaturan/reset-santri', [PengaturanController::class, 'resetSantri'])->name('pengaturan.reset-santri');
        Route::post('/pengaturan/clear-logs', [PengaturanController::class, 'clearLogs'])->name('pengaturan.clear-logs');
    });
});

