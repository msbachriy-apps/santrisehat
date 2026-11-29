<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\MasterStatus;
use App\Enums\PembayaranStatus;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Apotek;
use App\Models\ApotekDetail;
use App\Models\LogAktivitas;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\Pembayaran;
use App\Models\PembayaranDetail;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\RawatInapObservasi;
use App\Models\Santri;
use App\Models\StokKeluar;
use App\Models\StokMasuk;
use App\Models\Surat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DummyKlinikSeeder extends Seeder
{
    /**
     * Run the database seeds with realistic clinical workflow integration.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $now = Carbon::now('Asia/Jakarta');
            $today = $now->toDateString();

            // -------------------------------------------------------------
            // 0. PENGATURAN KLINIK
            // -------------------------------------------------------------
            Pengaturan::firstOrCreate(
                ['id_pengaturan' => 1],
                [
                    'nama_klinik' => 'Balai Pengobatan Masyarakat & Santri (BPMS)',
                    'pimpinan' => 'dr. H. Rahmat Hidayat, Sp.A',
                    'alamat' => 'Potoan Dajah, Palengaan, Pamekasan, Jawa Timur 69362',
                    'telepon' => '(0324) 123456',
                    'email' => 'poskestren@banyuanyar.net',
                    'website' => 'https://banyuanyar.net',
                    'biaya_pendaftaran' => 3000.00,
                    'biaya_surat' => 5000.00,
                ]
            );

            // -------------------------------------------------------------
            // 1. PENGGUNA SISTEM (USERS RBAC)
            // -------------------------------------------------------------
            // Super Admin
            User::updateOrCreate(
                ['username' => 'admin'],
                [
                    'nama_lengkap' => 'Super Administrator Poskestren',
                    'password' => Hash::make('password123'),
                    'role' => UserRole::Admin,
                    'status' => UserStatus::Aktif,
                ]
            );

            // Admin Master (Khusus data santri)
            User::updateOrCreate(
                ['username' => 'adminmaster'],
                [
                    'nama_lengkap' => 'Admin Master Data Santri',
                    'password' => Hash::make('password123'),
                    'role' => UserRole::AdminMaster,
                    'status' => UserStatus::Aktif,
                ]
            );

            // Dokter
            $dokter = User::updateOrCreate(
                ['username' => 'dokter1'],
                [
                    'nama_lengkap' => 'dr. H. Rahmat Hidayat, Sp.A',
                    'password' => Hash::make('password123'),
                    'role' => UserRole::Dokter,
                    'status' => UserStatus::Aktif,
                ]
            );

            // Perawat
            $perawat = User::updateOrCreate(
                ['username' => 'perawat1'],
                [
                    'nama_lengkap' => 'Ns. Nurul Hidayah, S.Kep.',
                    'password' => Hash::make('password123'),
                    'role' => UserRole::Perawat,
                    'status' => UserStatus::Aktif,
                ]
            );

            // Front Office / Kasir
            $fo = User::updateOrCreate(
                ['username' => 'fo1'],
                [
                    'nama_lengkap' => 'Ahmad Zaki (Front Office & Kasir)',
                    'password' => Hash::make('password123'),
                    'role' => UserRole::Fo,
                    'status' => UserStatus::Aktif,
                ]
            );

            // Apoteker
            $apoteker = User::updateOrCreate(
                ['username' => 'apoteker1'],
                [
                    'nama_lengkap' => 'apt. Siti Maryam, S.Farm.',
                    'password' => Hash::make('password123'),
                    'role' => UserRole::Apoteker,
                    'status' => UserStatus::Aktif,
                ]
            );

            // Pengurus
            $pengurus = User::updateOrCreate(
                ['username' => 'pengurus1'],
                [
                    'nama_lengkap' => 'Ustadz Zainal Arifin (Pengurus Poskestren)',
                    'password' => Hash::make('password123'),
                    'role' => UserRole::Pengurus,
                    'status' => UserStatus::Aktif,
                ]
            );

            // -------------------------------------------------------------
            // 2. MASTER DATA
            // -------------------------------------------------------------
            // A. Master Santri (5 Data Lengkap)
            $santriFaiz = Santri::updateOrCreate(
                ['id_santri' => 'SIS-2026-0001'],
                [
                    'no_induk' => '2026001',
                    'no_rm' => 'RM-00001',
                    'nama' => 'Muhammad Faiz',
                    'jenis_kelamin' => SantriGender::L,
                    'tempat_lahir' => 'Pamekasan',
                    'tanggal_lahir' => '2010-05-14',
                    'asrama' => 'Al-Hikmah',
                    'kamar' => 'Kamar 01',
                    'kelas' => 'VII-A',
                    'sekolah' => 'MTs Darul Ulum',
                    'alamat' => 'Jl. Raya Larangan No. 45',
                    'kelurahan' => 'Larangan Luar',
                    'kecamatan' => 'Larangan',
                    'kabupaten' => 'Pamekasan',
                    'provinsi' => 'Jawa Timur',
                    'nama_ayah' => 'Ahmad Sholihin',
                    'nama_ibu' => 'Siti Rohmah',
                    'status' => SantriStatus::Aktif,
                    'created_by' => $fo->id_user,
                ]
            );

            $santriZaelani = Santri::updateOrCreate(
                ['id_santri' => 'SIS-2026-0002'],
                [
                    'no_induk' => '2026002',
                    'no_rm' => 'RM-00002',
                    'nama' => 'Ahmad Zaelani',
                    'jenis_kelamin' => SantriGender::L,
                    'tempat_lahir' => 'Pamekasan',
                    'tanggal_lahir' => '2009-08-20',
                    'asrama' => 'Al-Falah',
                    'kamar' => 'Kamar 03',
                    'kelas' => 'VIII-B',
                    'sekolah' => 'MTs Darul Ulum',
                    'alamat' => 'Dusun Sumber Bintang RT 02 RW 01',
                    'kelurahan' => 'Pangbatok',
                    'kecamatan' => 'Proppo',
                    'kabupaten' => 'Pamekasan',
                    'provinsi' => 'Jawa Timur',
                    'nama_ayah' => 'Mohammad Syarif',
                    'nama_ibu' => 'Halimatus Sa\'diyah',
                    'status' => SantriStatus::Aktif,
                    'created_by' => $fo->id_user,
                ]
            );

            $santriFatimah = Santri::updateOrCreate(
                ['id_santri' => 'SIS-2026-0003'],
                [
                    'no_induk' => '2026003',
                    'no_rm' => 'RM-00003',
                    'nama' => 'Fatimah Zahra',
                    'jenis_kelamin' => SantriGender::P,
                    'tempat_lahir' => 'Sampang',
                    'tanggal_lahir' => '2008-11-03',
                    'asrama' => 'Khadijah',
                    'kamar' => 'Kamar 02',
                    'kelas' => 'IX-A',
                    'sekolah' => 'SMP Islam Darul Ulum',
                    'alamat' => 'Jl. KH. Agus Salim No. 10',
                    'kelurahan' => 'Palengaan Dajah',
                    'kecamatan' => 'Palengaan',
                    'kabupaten' => 'Pamekasan',
                    'provinsi' => 'Jawa Timur',
                    'nama_ayah' => 'Drs. H. Mansyur',
                    'nama_ibu' => 'Hj. Zubaidah',
                    'status' => SantriStatus::Aktif,
                    'created_by' => $fo->id_user,
                ]
            );

            $santriRizky = Santri::updateOrCreate(
                ['id_santri' => 'SIS-2026-0004'],
                [
                    'no_induk' => '2026004',
                    'no_rm' => 'RM-00004',
                    'nama' => 'M. Rizky Maulana',
                    'jenis_kelamin' => SantriGender::L,
                    'tempat_lahir' => 'Surabaya',
                    'tanggal_lahir' => '2007-02-18',
                    'asrama' => 'Al-Mubarok',
                    'kamar' => 'Kamar 05',
                    'kelas' => 'X IPA 1',
                    'sekolah' => 'SMA Darul Ulum 1',
                    'alamat' => 'Jl. Pasanggar RT 03 RW 02',
                    'kelurahan' => 'Pasanggar',
                    'kecamatan' => 'Pegantenan',
                    'kabupaten' => 'Pamekasan',
                    'provinsi' => 'Jawa Timur',
                    'nama_ayah' => 'Bambang Irawan',
                    'nama_ibu' => 'Endang Sulastri',
                    'status' => SantriStatus::Aktif,
                    'created_by' => $fo->id_user,
                ]
            );

            $santriAisyah = Santri::updateOrCreate(
                ['id_santri' => 'SIS-2026-0005'],
                [
                    'no_induk' => '2026005',
                    'no_rm' => 'RM-00005',
                    'nama' => 'Nur Aisyah',
                    'jenis_kelamin' => SantriGender::P,
                    'tempat_lahir' => 'Sumenep',
                    'tanggal_lahir' => '2006-07-25',
                    'asrama' => 'Aisyah',
                    'kamar' => 'Kamar 04',
                    'kelas' => 'XI IPS 2',
                    'sekolah' => 'MA Darul Ulum',
                    'alamat' => 'Dusun Murkelep RT 01 RW 04',
                    'kelurahan' => 'Kadur',
                    'kecamatan' => 'Kadur',
                    'kabupaten' => 'Pamekasan',
                    'provinsi' => 'Jawa Timur',
                    'nama_ayah' => 'KH. Abdul Wahid',
                    'nama_ibu' => 'Nyai Masruroh',
                    'status' => SantriStatus::Aktif,
                    'created_by' => $fo->id_user,
                ]
            );

            // B. Master Penyakit (ICD-10)
            $penyakitIspa = MasterPenyakit::updateOrCreate(
                ['kode_icd' => 'J06.9'],
                [
                    'nama_penyakit' => 'ISPA (Infeksi Saluran Pernapasan Akut)',
                    'keterangan' => 'Respirasi Akut',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $dokter->id_user,
                ]
            );

            $penyakitDispepsia = MasterPenyakit::updateOrCreate(
                ['kode_icd' => 'K30'],
                [
                    'nama_penyakit' => 'Dispepsia (Gangguan Asam Lambung)',
                    'keterangan' => 'Pencernaan',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $dokter->id_user,
                ]
            );

            $penyakitDermatitis = MasterPenyakit::updateOrCreate(
                ['kode_icd' => 'L30.9'],
                [
                    'nama_penyakit' => 'Dermatitis Kontak Alergi',
                    'keterangan' => 'Kulit & Alergi',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $dokter->id_user,
                ]
            );

            $penyakitFebris = MasterPenyakit::updateOrCreate(
                ['kode_icd' => 'R50.9'],
                [
                    'nama_penyakit' => 'Febris (Demam Tanpa Sebab Spesifik)',
                    'keterangan' => 'Gejala Umum',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $dokter->id_user,
                ]
            );

            $penyakitCephalgia = MasterPenyakit::updateOrCreate(
                ['kode_icd' => 'R51'],
                [
                    'nama_penyakit' => 'Cephalgia (Sakit Kepala Tegang/Tension)',
                    'keterangan' => 'Saraf & Kepala',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $dokter->id_user,
                ]
            );

            // C. Master Tindakan
            $tindakanPeriksa = MasterTindakan::updateOrCreate(
                ['nama_tindakan' => 'Pemeriksaan Klinis & Konsultasi Medis'],
                [
                    'harga' => 10000.00,
                    'satuan' => 'tindakan',
                    'jenis_input' => 'normal',
                    'keterangan' => 'Pemeriksaan Umum',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $dokter->id_user,
                ]
            );

            $tindakanInjeksi = MasterTindakan::updateOrCreate(
                ['nama_tindakan' => 'Pemberian Terapi Injeksi Parenteral'],
                [
                    'harga' => 15000.00,
                    'satuan' => 'ampul',
                    'jenis_input' => 'jumlah',
                    'keterangan' => 'Tindakan Keperawatan',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $perawat->id_user,
                ]
            );

            $tindakanVerban = MasterTindakan::updateOrCreate(
                ['nama_tindakan' => 'Ganti Verban & Perawatan Luka (Wound Care)'],
                [
                    'harga' => 20000.00,
                    'satuan' => 'tindakan',
                    'jenis_input' => 'normal',
                    'keterangan' => 'Tindakan Bedah Minor',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $perawat->id_user,
                ]
            );

            $tindakanNebulizer = MasterTindakan::updateOrCreate(
                ['nama_tindakan' => 'Terapi Inhalasi / Nebulizer'],
                [
                    'harga' => 30000.00,
                    'satuan' => 'sesi',
                    'jenis_input' => 'normal',
                    'keterangan' => 'Tindakan Terapi Pernapasan',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $dokter->id_user,
                ]
            );

            $tindakanHecting = MasterTindakan::updateOrCreate(
                ['nama_tindakan' => 'Jahit Luka Sederhana (Hecting)'],
                [
                    'harga' => 35000.00,
                    'satuan' => 'tindakan',
                    'jenis_input' => 'normal',
                    'keterangan' => 'Tindakan Bedah Minor',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $dokter->id_user,
                ]
            );

            $tindakanInfus = MasterTindakan::updateOrCreate(
                ['nama_tindakan' => 'Pemasangan Infus'],
                [
                    'harga' => 25000.00,
                    'satuan' => 'tindakan',
                    'jenis_input' => 'normal',
                    'keterangan' => 'Pemasangan jalur infus intravena (IV Line) dan fiksasi steril',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $dokter->id_user,
                ]
            );

            // D. Master Obat (Stok Awal > 50, Stok Min 10)
            $obatRL = MasterObat::updateOrCreate(
                ['nama_obat' => 'Cairan Infus Ringer Lactate (RL) 500ml'],
                [
                    'satuan' => 'botol',
                    'stok' => 50,
                    'stok_minimum' => 10,
                    'lokasi_rak' => 'Rak Alkes & Cairan A',
                    'keterangan' => 'Cairan resusitasi & rehidrasi kristaloid fisiologis',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $apoteker->id_user,
                ]
            );

            $obatD5 = MasterObat::updateOrCreate(
                ['nama_obat' => 'Cairan Infus Dextrose 5% (D5) 500ml'],
                [
                    'satuan' => 'botol',
                    'stok' => 50,
                    'stok_minimum' => 10,
                    'lokasi_rak' => 'Rak Alkes & Cairan A',
                    'keterangan' => 'Cairan infus penambah energi glukosa kristaloid',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $apoteker->id_user,
                ]
            );

            $obatAbocath = MasterObat::updateOrCreate(
                ['nama_obat' => 'Abocath / IV Cannula No. 22G'],
                [
                    'satuan' => 'pcs',
                    'stok' => 100,
                    'stok_minimum' => 20,
                    'lokasi_rak' => 'Rak Jarum & Spuit B',
                    'keterangan' => 'Jarum kateter intravena steril nomor 22G',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $apoteker->id_user,
                ]
            );

            $obatInfusSet = MasterObat::updateOrCreate(
                ['nama_obat' => 'Infus Set Dewasa (Infusion Set)'],
                [
                    'satuan' => 'set',
                    'stok' => 80,
                    'stok_minimum' => 15,
                    'lokasi_rak' => 'Rak Alkes & Selang B',
                    'keterangan' => 'Set selang infus makro drip steril dewasa dengan filter',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $apoteker->id_user,
                ]
            );

            $obatParacetamol = MasterObat::updateOrCreate(
                ['nama_obat' => 'Paracetamol 500mg Tablet'],
                [
                    'satuan' => 'tablet',
                    'stok' => 120,
                    'stok_minimum' => 10,
                    'lokasi_rak' => 'Rak A-01',
                    'keterangan' => 'Analgesik & Antipiretik',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $apoteker->id_user,
                ]
            );

            $obatAmoxicillin = MasterObat::updateOrCreate(
                ['nama_obat' => 'Amoxicillin 500mg Kapsul'],
                [
                    'satuan' => 'kapsul',
                    'stok' => 100,
                    'stok_minimum' => 10,
                    'lokasi_rak' => 'Rak B-02',
                    'keterangan' => 'Antibiotik spektrum luas',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $apoteker->id_user,
                ]
            );

            $obatAntasida = MasterObat::updateOrCreate(
                ['nama_obat' => 'Antasida Doen Tablet Kunyah'],
                [
                    'satuan' => 'tablet',
                    'stok' => 80,
                    'stok_minimum' => 10,
                    'lokasi_rak' => 'Rak A-03',
                    'keterangan' => 'Antasida Lambung',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $apoteker->id_user,
                ]
            );

            $obatCetirizine = MasterObat::updateOrCreate(
                ['nama_obat' => 'Cetirizine 10mg Tablet'],
                [
                    'satuan' => 'tablet',
                    'stok' => 90,
                    'stok_minimum' => 10,
                    'lokasi_rak' => 'Rak C-01',
                    'keterangan' => 'Antihistamin Alergi',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $apoteker->id_user,
                ]
            );

            $obatBetadine = MasterObat::updateOrCreate(
                ['nama_obat' => 'Betadine Antiseptic Solution 60ml'],
                [
                    'satuan' => 'botol',
                    'stok' => 60,
                    'stok_minimum' => 10,
                    'lokasi_rak' => 'Rak D-01',
                    'keterangan' => 'Antiseptik Luar',
                    'status' => MasterStatus::Aktif,
                    'created_by' => $apoteker->id_user,
                ]
            );

            // -------------------------------------------------------------
            // 3. SKENARIO TRANSAKSI 1: RAWAT JALAN SELESAI
            //    Pendaftaran -> Periksa Dokter -> Apotek Serahkan Obat -> Kasir Lunas
            // -------------------------------------------------------------
            // 1. Pendaftaran
            $pendaftaran1 = Pendaftaran::updateOrCreate(
                ['no_pendaftaran' => 'REG-DUMMY-0001'],
                [
                    'nomor_antrean' => 'A-01',
                    'id_santri' => $santriFaiz->id_santri,
                    'tanggal_daftar' => $today,
                    'jam_daftar' => '08:15:00',
                    'jenis_pelayanan' => 'RAWAT_JALAN',
                    'keluhan_awal' => 'Demam dan sakit kepala sejak kemarin sore',
                    'status' => PendaftaranStatus::Selesai->value,
                    'created_by' => $fo->id_user,
                ]
            );

            // 2. Billing Kasir Awal
            $pembayaran1 = Pembayaran::updateOrCreate(
                ['no_pembayaran' => 'INV-DUMMY-0001'],
                [
                    'id_pendaftaran' => $pendaftaran1->id_pendaftaran,
                    'biaya_pendaftaran' => 3000.00,
                    'biaya_tindakan' => 10000.00,
                    'biaya_rawat_inap' => 0.00,
                    'biaya_surat' => 0.00,
                    'biaya_lain' => 0.00,
                    'diskon' => 0.00,
                    'grand_total' => 13000.00,
                    'total_bayar' => 15000.00,
                    'metode_pembayaran' => 'TUNAI',
                    'status' => PembayaranStatus::Lunas->value,
                    'tanggal_bayar' => $now,
                    'kasir' => $fo->id_user,
                    'catatan' => 'Lunas - Pelayanan Rawat Jalan Santri',
                    'created_by' => $fo->id_user,
                ]
            );

            // Rincian Tagihan
            PembayaranDetail::updateOrCreate(
                ['id_pembayaran' => $pembayaran1->id_pembayaran, 'nama_biaya' => 'Biaya Registrasi Pendaftaran'],
                [
                    'harga' => 3000.00,
                    'qty' => 1,
                    'subtotal' => 3000.00,
                    'keterangan' => 'REGISTRASI',
                    'created_at' => $now,
                ]
            );

            PembayaranDetail::updateOrCreate(
                ['id_pembayaran' => $pembayaran1->id_pembayaran, 'id_tindakan' => $tindakanPeriksa->id_tindakan],
                [
                    'nama_biaya' => 'Pemeriksaan Klinis & Konsultasi Medis',
                    'harga' => 10000.00,
                    'qty' => 1,
                    'subtotal' => 10000.00,
                    'keterangan' => 'TINDAKAN_POLI',
                    'created_at' => $now,
                ]
            );

            // 3. Pemeriksaan Dokter
            $resepItemsPoli1 = [
                [
                    'id_obat' => $obatParacetamol->id_obat,
                    'nama_obat' => $obatParacetamol->nama_obat,
                    'qty' => 10,
                    'aturan_pakai' => '3x1 tablet sesudah makan',
                    'keterangan' => 'Diminum saat demam',
                ],
            ];

            $pemeriksaan1 = Pemeriksaan::updateOrCreate(
                ['no_pemeriksaan' => 'PRX-DUMMY-0001'],
                [
                    'id_pendaftaran' => $pendaftaran1->id_pendaftaran,
                    'id_santri' => $santriFaiz->id_santri,
                    'id_penyakit' => $penyakitFebris->id_penyakit,
                    'id_tindakan' => $tindakanPeriksa->id_tindakan,
                    'jumlah_tindakan' => 1,
                    'subtotal_tindakan' => 10000.00,
                    'id_petugas' => $dokter->id_user,
                    'diperiksa_oleh' => $dokter->id_user,
                    'tanggal_pemeriksaan' => $now,
                    'keluhan' => 'Demam tinggi 38.3C, badan ngilu dan lemas',
                    'keluhan_utama' => 'Demam tinggi dan sakit kepala',
                    'tekanan_darah' => '110/70',
                    'nadi' => 84,
                    'respirasi' => 20,
                    'suhu' => 38.3,
                    'diagnosa' => 'Febris (Demam Tanpa Sebab Spesifik)',
                    'resep_obat' => "- Paracetamol 500mg Tablet (10 tablet) : 3x1 tablet sesudah makan (Diminum saat demam)",
                    'catatan_resep' => json_encode($resepItemsPoli1, JSON_UNESCAPED_UNICODE),
                    'status_obat' => 'SUDAH_DISERAHKAN',
                    'keputusan_akhir' => 'RAWAT_JALAN',
                    'keputusan' => 'RAWAT_JALAN',
                    'status' => 'SELESAI',
                    'created_by' => $dokter->id_user,
                ]
            );

            // Hubungkan id_pemeriksaan ke pembayaran
            $pembayaran1->update(['id_pemeriksaan' => $pemeriksaan1->id_pemeriksaan]);

            // 4. Apotek & Dispensing Obat
            $apotek1 = Apotek::updateOrCreate(
                ['no_apotek' => 'APT-DUMMY-0001'],
                [
                    'id_pembayaran' => $pembayaran1->id_pembayaran,
                    'id_pemeriksaan' => $pemeriksaan1->id_pemeriksaan,
                    'id_santri' => $santriFaiz->id_santri,
                    'tanggal_penyerahan' => $now,
                    'catatan_resep' => $pemeriksaan1->resep_obat,
                    'catatan_apoteker' => 'Telah diserahkan dan diedukasi aturan minum obat serta istirahat.',
                    'status' => 'SELESAI',
                    'diserahkan_oleh' => $apoteker->id_user,
                    'created_by' => $apoteker->id_user,
                ]
            );

            $apotekDetail1 = ApotekDetail::updateOrCreate(
                ['id_apotek' => $apotek1->id_apotek, 'id_obat' => $obatParacetamol->id_obat],
                [
                    'qty' => 10,
                    'aturan_pakai' => '3x1 tablet sesudah makan',
                    'keterangan' => 'Penyerahan resep rawat jalan',
                    'created_at' => $now,
                ]
            );

            // Potong stok Paracetamol: 120 - 10 = 110
            $obatParacetamol->update(['stok' => 110]);

            // Catat ke kartu stok keluar
            StokKeluar::updateOrCreate(
                ['id_apotek_detail' => $apotekDetail1->id_detail],
                [
                    'id_obat' => $obatParacetamol->id_obat,
                    'tanggal_keluar' => $now,
                    'jumlah' => 10,
                    'petugas' => $apoteker->id_user,
                    'created_at' => $now,
                ]
            );

            // -------------------------------------------------------------
            // 4. SKENARIO TRANSAKSI 2: RAWAT INAP AKTIF
            //    Pendaftaran -> Periksa Dokter (RAWAT_INAP) -> Bangsal Inap (Bed 1) -> Observasi TTV
            // -------------------------------------------------------------
            // 1. Pendaftaran
            $pendaftaran2 = Pendaftaran::updateOrCreate(
                ['no_pendaftaran' => 'REG-DUMMY-0002'],
                [
                    'nomor_antrean' => 'A-02',
                    'id_santri' => $santriZaelani->id_santri,
                    'tanggal_daftar' => $today,
                    'jam_daftar' => '09:00:00',
                    'jenis_pelayanan' => 'RAWAT_INAP',
                    'keluhan_awal' => 'Nyeri ulu hati melilit hebat muntah 3x lemas',
                    'status' => PendaftaranStatus::SelesaiPemeriksaan->value,
                    'created_by' => $fo->id_user,
                ]
            );

            // 2. Pemeriksaan Dokter (Keputusan RAWAT_INAP)
            $pemeriksaan2 = Pemeriksaan::updateOrCreate(
                ['no_pemeriksaan' => 'PRX-DUMMY-0002'],
                [
                    'id_pendaftaran' => $pendaftaran2->id_pendaftaran,
                    'id_santri' => $santriZaelani->id_santri,
                    'id_penyakit' => $penyakitDispepsia->id_penyakit,
                    'id_tindakan' => $tindakanInjeksi->id_tindakan,
                    'jumlah_tindakan' => 1,
                    'subtotal_tindakan' => 15000.00,
                    'id_petugas' => $dokter->id_user,
                    'diperiksa_oleh' => $dokter->id_user,
                    'tanggal_pemeriksaan' => $now,
                    'keluhan' => 'Nyeri epigastrium hebat, mual muntah, lemas',
                    'keluhan_utama' => 'Nyeri ulu hati melilit',
                    'tekanan_darah' => '100/65',
                    'nadi' => 88,
                    'respirasi' => 22,
                    'suhu' => 37.0,
                    'diagnosa' => 'Dispepsia Akut Dehidrasi Ringan',
                    'resep_obat' => '- Antasida Doen Tablet (10 tablet) : 3x1 kunyah 1 jam sebelum makan',
                    'catatan_resep' => json_encode([['id_obat' => $obatAntasida->id_obat, 'qty' => 10, 'aturan_pakai' => '3x1 kunyah 1 jam sebelum makan']], JSON_UNESCAPED_UNICODE),
                    'status_obat' => 'BELUM_DISERAHKAN',
                    'keputusan_akhir' => 'RAWAT_INAP',
                    'keputusan' => 'RAWAT_INAP',
                    'status' => 'SELESAI',
                    'created_by' => $dokter->id_user,
                ]
            );

            // 3. Admisi Rawat Inap (Kamar Shofa Bed 1, Status DIRAWAT)
            $rawatInap1 = RawatInap::updateOrCreate(
                ['no_rawat_inap' => 'RI-DUMMY-0001'],
                [
                    'id_pendaftaran' => $pendaftaran2->id_pendaftaran,
                    'id_pemeriksaan' => $pemeriksaan2->id_pemeriksaan,
                    'id_santri' => $santriZaelani->id_santri,
                    'asal' => 'PEMERIKSAAN',
                    'tanggal_masuk' => $now,
                    'keluhan_masuk' => 'Nyeri epigastrium hebat melilit lemas',
                    'diagnosa_awal' => 'Dispepsia Akut',
                    'catatan_resep' => $pemeriksaan2->resep_obat,
                    'id_tindakan' => $tindakanInjeksi->id_tindakan,
                    'jumlah_tindakan' => 1,
                    'subtotal_tindakan' => 15000.00,
                    'kamar' => 'Kamar Shofa',
                    'tempat_tidur' => 'Bed 1',
                    'status' => 'DIRAWAT',
                    'penanggung_jawab' => $dokter->id_user,
                    'created_by' => $dokter->id_user,
                ]
            );

            // 4. Lembar Observasi TTV Berkala oleh Perawat
            RawatInapObservasi::updateOrCreate(
                ['id_rawat_inap' => $rawatInap1->id_rawat_inap, 'kondisi_pasien' => 'Pasien mulai tenang, nyeri ulu hati mereda setelah injeksi dan infus RL.'],
                [
                    'tanggal_observasi' => $now,
                    'tekanan_darah' => '115/75',
                    'nadi' => 80,
                    'respirasi' => 18,
                    'suhu' => 36.8,
                    'tindakan' => 'Pemasangan infus RL 20 tpm & injeksi vitamin',
                    'id_tindakan' => $tindakanInjeksi->id_tindakan,
                    'jumlah_tindakan' => 1,
                    'subtotal_tindakan' => 15000.00,
                    'catatan' => 'Lanjutkan observasi cairan & diet bubur halus',
                    'diperiksa_oleh' => $perawat->id_user,
                    'created_at' => $now,
                ]
            );

            // 5. Billing Rawat Inap (Status BELUM_LUNAS)
            $pembayaran2 = Pembayaran::updateOrCreate(
                ['no_pembayaran' => 'INV-DUMMY-0002'],
                [
                    'id_pendaftaran' => $pendaftaran2->id_pendaftaran,
                    'id_pemeriksaan' => $pemeriksaan2->id_pemeriksaan,
                    'id_rawat_inap' => $rawatInap1->id_rawat_inap,
                    'biaya_pendaftaran' => 3000.00,
                    'biaya_tindakan' => 30000.00,
                    'biaya_rawat_inap' => 20000.00,
                    'biaya_surat' => 0.00,
                    'biaya_lain' => 0.00,
                    'diskon' => 0.00,
                    'grand_total' => 53000.00,
                    'total_bayar' => 0.00,
                    'metode_pembayaran' => 'TUNAI',
                    'status' => PembayaranStatus::BelumLunas->value,
                    'catatan' => 'Tagihan Rawat Inap Aktif Kamar Shofa Bed 1',
                    'created_by' => $fo->id_user,
                ]
            );

            PembayaranDetail::updateOrCreate(
                ['id_pembayaran' => $pembayaran2->id_pembayaran, 'nama_biaya' => 'Biaya Registrasi Pendaftaran'],
                [
                    'harga' => 3000.00,
                    'qty' => 1,
                    'subtotal' => 3000.00,
                    'keterangan' => 'REGISTRASI',
                    'created_at' => $now,
                ]
            );

            PembayaranDetail::updateOrCreate(
                ['id_pembayaran' => $pembayaran2->id_pembayaran, 'nama_biaya' => 'Pemberian Terapi Injeksi Parenteral (Poli)'],
                [
                    'id_tindakan' => $tindakanInjeksi->id_tindakan,
                    'harga' => 15000.00,
                    'qty' => 1,
                    'subtotal' => 15000.00,
                    'keterangan' => 'TINDAKAN_POLI',
                    'created_at' => $now,
                ]
            );

            // -------------------------------------------------------------
            // 5. SKENARIO TRANSAKSI 3: PERSURATAN MEDIS
            //    Surat Rekomendasi Izin Pulang (PULANG) & Surat Rujukan Faskes (RUJUK)
            // -------------------------------------------------------------
            // Surat 1: Surat Rekomendasi Izin Pulang Santri
            Surat::updateOrCreate(
                ['no_surat' => 'SKP-20261018-0001'],
                [
                    'asal_data' => 'PEMERIKSAAN',
                    'id_pemeriksaan' => $pemeriksaan1->id_pemeriksaan,
                    'id_santri' => $santriFaiz->id_santri,
                    'jenis_surat' => 'PULANG',
                    'diagnosis' => 'Febris (Demam Tanpa Sebab Spesifik)',
                    'isi_surat' => 'Diberikan rekomendasi istirahat pemulihan kesehatan di rumah selama 3 hari.',
                    'nama_penanggung_jawab' => 'H. Hasan Basri (Wali Santri)',
                    'no_wa' => '081234567891',
                    'tanggal_mulai' => $today,
                    'tanggal_selesai' => Carbon::parse($today)->addDays(3)->toDateString(),
                    'lama_hari' => 3,
                    'tanggal_surat' => $now,
                    'tanggal_disetujui' => $now,
                    'disetujui_oleh' => $dokter->id_user,
                    'dibuat_oleh' => $dokter->id_user,
                    'status' => 'DISETUJUI',
                    'created_by' => $dokter->id_user,
                ]
            );

            // Surat 2: Surat Rujukan Medis
            Surat::updateOrCreate(
                ['no_surat' => 'SRK-20261018-0001'],
                [
                    'asal_data' => 'MANUAL',
                    'id_santri' => $santriRizky->id_santri,
                    'jenis_surat' => 'RUJUK',
                    'tujuan_rujukan' => 'RSUD dr. H. Slamet Martodirdjo Pamekasan',
                    'tujuan' => 'Poli Saraf / THT',
                    'diagnosis' => 'Cephalgia Kronik Susp. Sinusitis Akut',
                    'isi_surat' => 'Mohon evaluasi pemeriksaan CT-Scan sinus paranasal dan penanganan spesialis lanjutan.',
                    'nama_penanggung_jawab' => 'Ustadz Mansur',
                    'no_wa' => '081298765432',
                    'tanggal_surat' => $now,
                    'tanggal_disetujui' => $now,
                    'disetujui_oleh' => $dokter->id_user,
                    'dibuat_oleh' => $dokter->id_user,
                    'status' => 'DISETUJUI',
                    'created_by' => $dokter->id_user,
                ]
            );

            // -------------------------------------------------------------
            // 6. SKENARIO TRANSAKSI 4: PENERIMAAN STOK MASUK (INBOUND LOGISTIK)
            //    Penerimaan 50 tablet Paracetamol dari supplier farmasi
            // -------------------------------------------------------------
            StokMasuk::updateOrCreate(
                ['no_batch' => 'BATCH-PCT-202610'],
                [
                    'id_obat' => $obatParacetamol->id_obat,
                    'tanggal_masuk' => $now,
                    'jumlah' => 50,
                    'tanggal_expired' => Carbon::parse($today)->addYears(2)->toDateString(),
                    'supplier' => 'PT Kimia Farma Trading & Distribution',
                    'keterangan' => 'Penerimaan stok masuk pengadaan logistik farmasi triwulan IV',
                    'petugas' => $apoteker->id_user,
                    'created_at' => $now,
                ]
            );

            // Tambahkan stok Paracetamol: 110 + 50 = 160
            $obatParacetamol->update(['stok' => 160]);

            // -------------------------------------------------------------
            // 7. AUDIT LOG INITIAL SEEDING
            // -------------------------------------------------------------
            LogAktivitas::catat(
                'SYSTEM',
                'Inisialisasi data seeder klinik dummy realistis berhasil dieksekusi.',
                'SYSTEM',
                ['version' => '2.0.0', 'environment' => 'development'],
                $dokter
            );
        });
    }
}
