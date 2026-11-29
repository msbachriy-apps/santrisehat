# PRD & Dokumentasi Aplikasi — SantriSehat Poskestren V2

> **Hak Cipta:** `© 2026 SantriSehat Poskestren`

---

## 1. Tentang Aplikasi

**SantriSehat Poskestren V2** adalah sistem informasi manajemen kesehatan pesantren (SIM-Poskestren / Rekam Medis Elektronik) berbasis web yang terintegrasi dari hulu ke hilir: mulai dari pendaftaran mandiri santri di Kiosk, layar antrean TV ruang tunggu, pemeriksaan poli dokter/perawat, rawat inap bangsal, pelayanan farmasi/apotek, kasir & buku arus kas, penerbitan surat medis, hingga pelaporan dan surveilans kesehatan asrama.

### Tech Stack & Spesifikasi Teknis
- **Backend:** PHP `^8.3`, Laravel Framework `^13.17`
- **Frontend:** Blade Templates, Tailwind CSS `^4.0` (`@tailwindcss/vite`), Vite `^8.0`, Chart.js
- **Database:** MySQL / MariaDB (Produksi/Laragon) & SQLite `:memory:` (Pengujian Otomatis PHPUnit `^12.5.12`)
- **Desain:** Referensi token pada [DESIGN.md](DESIGN.md) (`Plus Jakarta Sans`, palet netral `Slate`, aksen utama `Blue-600`, warna semantik `Emerald` / `Amber` / `Rose`)

---

## 2. Daftar Akun & Password Login Bawaan

### A. Akun dari `DatabaseSeeder` (`php artisan db:seed`)
Sumber: [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php)

| Role | Username | Password | Nama Lengkap |
| :--- | :--- | :--- | :--- |
| `ADMIN` (Super Admin) | `admin` | `admin123` | Administrator |
| `DOKTER` | `dokter` | `password123` | dr. Ahmad Fauzi, Sp.PD |
| `PERAWAT` | `perawat` | `password123` | prwt. Junaidi Mokhtar, S.Kep., Ns |
| `APOTEKER` | `apoteker` | `password123` | Apoteker Utama |
| `FO` (Front Office) | `fo` | `password123` | Petugas Front Office |

### B. Akun dari `DummyKlinikSeeder` (`php artisan db:seed --class=DummyKlinikSeeder`)
Sumber: [DummyKlinikSeeder.php](database/seeders/DummyKlinikSeeder.php)

| Role | Username | Password | Nama Lengkap |
| :--- | :--- | :--- | :--- |
| `ADMIN` (Super Admin) | `admin` | `password123` | Super Administrator Poskestren |
| `ADMIN_MASTER` | `adminmaster` | `password123` | Admin Master Data Santri |
| `DOKTER` | `dokter1` | `password123` | dr. H. Rahmat Hidayat, Sp.A |
| `PERAWAT` | `perawat1` | `password123` | Ns. Nurul Hidayah, S.Kep. |
| `FO` (Front Office & Kasir) | `fo1` | `password123` | Ahmad Zaki (Front Office & Kasir) |
| `APOTEKER` | `apoteker1` | `password123` | apt. Siti Maryam, S.Farm. |
| `PENGURUS` | `pengurus1` | `password123` | Ustadz Zainal Arifin (Pengurus Poskestren) |

> **Catatan Keamanan:** Segera ubah seluruh kata sandi bawaan melalui menu **Profil Saya** atau **Pengaturan → Pengguna Sistem** sebelum digunakan di lingkungan produksi.

---

## 3. Matriks Hak Akses (RBAC) per Role

Daftar role resmi pada [UserRole.php](app/Enums/UserRole.php) dan matriks izin default pada [Pengaturan.php](app/Models/Pengaturan.php) & [RoleMiddleware.php](app/Http/Middleware/RoleMiddleware.php):

| Modul | `ADMIN` | `ADMIN_MASTER` | `DOKTER` | `PERAWAT` | `FO` | `PENDAFTARAN` | `KASIR` | `APOTEKER` | `PENGURUS` |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Pendaftaran Pasien** | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| **Pemeriksaan Klinis & Poli** | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Rawat Inap Bangsal** | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Rekam Medis Elektronik** | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ |
| **Apotek & Farmasi** | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ |
| **Kasir & Buku Keuangan** | ✅ | ❌ | 🚫 *(Blokir Mutlak)* | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ |
| **Surat Sakit & Rujukan** | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ |
| **Master Data Santri** | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| **Master Data Obat** | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ |
| **Master Penyakit (ICD-10)** | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Master Tindakan Medis** | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Laporan & Statistik** | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| **Pengguna Sistem & Pengaturan** | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |

> **Penyesuaian Profil per Role:**
> - `DOKTER` & `PERAWAT`: Tab **Data Profesi Medis** (`SIP/STR`, `Spesialisasi`, `Jadwal Praktik`, `Paraf Digital`).
> - `APOTEKER`: Tab **Data Profesi Farmasi** (`SIPA/STRA`, `Unit Farmasi`, `Jadwal Shift`, `Paraf Digital`).
> - Role Administrasi/Manajemen (`ADMIN`, `ADMIN_MASTER`, `FO`, `PENDAFTARAN`, `KASIR`, `PENGURUS`): Tab **Data Petugas & Hak Akses** (kontak, domisili, paraf digital petugas, serta daftar modul aktif sesuai role tanpa field SIP dokter).

---

## 4. Product Requirements Document (PRD)

### 4.1 Tujuan Produk
1. Mempercepat alur pelayanan kesehatan santri dari pendaftaran hingga penyerahan obat dan administrasi kasir.
2. Menjaga akurasi stok obat (pemotongan stok atomik saat ACC apoteker) dan transparansi keuangan (billing pasien + buku arus kas operasional).
3. Menyediakan data surveilans penyakit per asrama dan laporan cetak formal siap arsip untuk pimpinan pesantren.

### 4.2 Alur & Spesifikasi Fitur Utama

#### A. Kiosk Mandiri & Display Antrean TV (Publik)
- **Kiosk (`/kiosk`):** Pendaftaran mandiri santri lama maupun santri/pasien umum baru (Asatidz menggunakan kategori `UMUM`), tanpa teks contoh placeholder berlebihan.
- **Layar TV Ruang Tunggu (`/tv` / `/display-antrean`):**
  - Menampilkan panggilan antrean aktif secara real-time dengan panggilan suara.
  - **Video Edukasi Santri (YouTube):** Mendukung banyak tautan video (playlist) yang diputar otomatis berurutan (**Auto-Next**) dan mengulang dari awal (**Auto-Replay**) dalam mode mute.
  - **Running Text:** Teks berjalan pengumuman poskestren yang dapat dikustomisasi dari menu Pengaturan.

#### B. Pendaftaran & Pemeriksaan Klinis (Poli)
- **Pendaftaran (`/pendaftaran`):** Registrasi rawat jalan/inap, panggil antrean suara, cetak karcis thermal (`<x-kop-thermal />`).
- **Pemeriksaan Klinis (`/pemeriksaan`):**
  - Filter periode tanggal di pojok kanan atas: **Hari Ini**, **Minggu Ini**, **Bulan Ini**, dan **Custom** (rentang tanggal).
  - 4 Kartu Statistik: **Menunggu Periksa**, **Selesai Diperiksa**, **Dialihkan Rawat Inap**, dan **Dialihkan ke Surat Medis** (`Rujuk RS` & `Izin Pulang`).
  - Pencatatan TTV, anamnesa, diagnosa ICD-10, tindakan medis, resep terstruktur, dan keputusan akhir (`RAWAT_JALAN`, `RAWAT_INAP`, `RUJUK`, `PULANG`).

#### C. Rawat Inap Bangsal (`/rawat-inap`)
- **Monitoring Kamar & Bed:** Manajemen ketersediaan tempat tidur bangsal secara real-time.
- **Penanggung Jawab Otomatis:** Diambil dari dokter/perawat pertama yang memeriksa di Poli (`pemeriksaan.diperiksa_oleh`), atau perawat/dokter pertama yang menerima saat admisi langsung.
- **Observasi Harian & Permintaan Farmasi:** Pencatatan SOAP harian beserta permintaan obat/cairan ke Apotek.
- **Aturan Checkout & Pembatalan Permintaan:**
  - Rawat Inap **tidak dapat di-checkout** selama masih ada permintaan obat/alkes ke Apotek yang berstatus `MENUNGGU` / `DIPROSES`.
  - Apotek tidak memiliki hak menolak permintaan (hanya **ACC & Serahkan**). Jika obat tidak jadi digunakan, pihak Rawat Inap dapat menekan **Batalkan Permintaan** (`status = BATAL`) dari halaman detail Rawat Inap sebelum checkout.

#### D. Farmasi & Apotek (`/apotek`)
- **Antrean Resep Terkelompok per Pasien:** Menampilkan pasien dengan permintaan obat/alkes dari Poli maupun observasi Rawat Inap, diurutkan dari permintaan terbaru.
- **Aksi Apoteker:** Hanya **Panggil** dan **Lihat** (masuk ke Telaah Obat untuk **ACC & Serahkan** dan pemotongan stok atomik).
- **Riwayat Penyerahan:**
  - Pasien non-rawat inap masuk riwayat setelah di-ACC/diserahkan.
  - Pasien rawat inap masuk riwayat setelah di-ACC **dan** pasien selesai checkout dari bangsal.
  - Halaman detail riwayat hanya mendukung edit aturan pakai (tanpa hapus/ACC ulang).

#### E. Kasir, Tagihan & Buku Arus Kas (`/pembayaran` & `/keuangan`)
- **Kasir (`/pembayaran`):** Sinkronisasi otomatis komponen biaya pendaftaran, tindakan medis, kamar rawat inap, obat non-subsidi, dan surat medis; cetak nota thermal (`<x-kop-thermal />`).
- **Buku Arus Kas (`/keuangan`):** Pencatatan uang masuk otomatis (dari kasir) + pemasukan manual serta pengeluaran operasional poskestren, lengkap dengan cetak laporan keuangan (`<x-kop-laporan />`).

#### F. Persuratan Medis & Rekam Medis (`/surat` & `/rekam-medis`)
- **Persuratan Medis (`/surat`):** Penerbitan dan persetujuan Surat Izin Sakit, Surat Izin Pulang, dan Surat Rujukan RS menggunakan template kop resmi `<x-kop-surat />`.
- **Rekam Medis (`/rekam-medis`):** Riwayat kunjungan lengkap dan timeline medis santri, termasuk cetak resume medis (`<x-kop-surat />`).

#### G. Laporan & Statistik (`/laporan`)
- Ringkasan KPI Kunjungan, Morbiditas ICD-10, Rawat Inap, Farmasi, Kasir & Buku Arus Kas, serta Rekap Penerbitan Surat Medis.
- Surveilans klaster asrama & rekomendasi kesehatan lingkungan pesantren.
- Export CSV (Kunjungan, Morbiditas, Obat, Keuangan) dan Cetak Rekapitulasi A4 (`<x-kop-laporan />`).

#### H. Master Data & Pengaturan Sistem
- **Master Data:** Santri (`/santri`), Obat (`/obat`), Penyakit ICD-10 (`/penyakit`), Tindakan (`/tindakan`), seluruhnya dilengkapi **Live Search**.
- **Pengaturan (`/pengaturan`):** Identitas klinik & tarif default, pengaturan TV (running text & daftar putar YouTube tanpa preset bawaan, lengkap dengan thumbnail & judul otomatis via oEmbed), matriks RBAC, log aktivitas (live search), serta reset data operasional/santri terproteksi password admin.

---

## 5. Standar UI/UX, Cetak, & Konsistensi Sistem
1. **Layout Full-Width:** Seluruh halaman internal aplikasi menggunakan lebar penuh (`w-full`) tanpa pemotongan container sempit.
2. **Tombol Kembali Seragam:** Seluruh tombol kembali menggunakan komponen bersama [btn-back.blade.php](resources/views/components/btn-back.blade.php).
3. **Tanpa Duplikasi Tombol:** Setiap halaman hanya memiliki satu tombol aksi utama per fungsi (tidak ada tombol duplikat untuk fungsi yang sama dalam satu halaman).
4. **Live Search Global:** Seluruh kotak pencarian pada halaman index menggunakan helper live search terpusat (`data-live-search`).
5. **Responsif Mobile (`375px`–`768px`):** Target sentuh tombol minimal `44px`, tinggi input nyaman (`42px`), dan batas tinggi modal `90vh` dengan scroll internal.
6. **Kop Cetak & Copyright Seragam:**
   - Footer di seluruh halaman: `© 2026 SantriSehat Poskestren`
   - Surat & Resume: `<x-kop-surat />`
   - Laporan & Buku Keuangan: `<x-kop-laporan />`
   - Struk Thermal (Nota, Antrean, Etiket): `<x-kop-thermal />`
