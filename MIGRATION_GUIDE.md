# PANDUAN EKSEKUSI MIGRASI: SANTRISEHAT V2 (PHP NATIVE -> LARAVEL)

Dokumen ini adalah instruksi arsitektural dan operasional untuk AI Agent (Antigravity) dalam memigrasikan seluruh kode dari direktori PHP native ke Laravel.

---

## 1. Design System & UI Specs (Tailwind CSS)

Antarmuka wajib konsisten di seluruh modul menggunakan palet warna dan komponen berikut:

### Color Palette
- **Primary:** `#2563EB` (Blue 600) | Hover: `#1D4ED8` (Blue 700)
- **Neutral Dark (Heading & Sidebar):** `#0F172A` (Slate 900)
- **Neutral Text (Body):** `#334155` (Slate 700)
- **Neutral Muted:** `#64748B` (Slate 500)
- **Border / Divider:** `#E2E8F0` (Slate 200)
- **Surface Background:** `#F8FAFC` (Slate 50)
- **Surface Container (Card/Modal):** `#FFFFFF` (White)
- **State Badges:**
  - Success: `#16A34A` (Green 600) / `#DCFCE7` (Green 100)
  - Warning: `#D97706` (Amber 600) / `#FEF3C7` (Amber 100)
  - Danger: `#DC2626` (Red 600) / `#FEE2E2` (Red 100)

### UI Layout Foundation
- Master layout: `resources/views/layouts/app.blade.php`.
- Sidebar navigasi tetap selebar `w-64` (260px) di kiri, warna gelap (`bg-slate-900` teks `text-slate-300`).
- Header topbar putih (`bg-white border-b border-slate-200`) berisi informasi klinik, tanggal aktif, dan dropdown profil user.
- Komponen Data Table: Selalu menggunakan container putih `bg-white rounded-lg border border-slate-200 shadow-sm overflow-hidden` dengan header tabel `bg-slate-50 text-slate-700 text-xs font-semibold uppercase`.

---

## 2. Pemetaan Modul Lama ke Arsitektur Laravel

| Modul Lama (`modules/`) | Laravel Controller | Model Eloquent Terkait | Fitur Kunci |
| :--- | :--- | :--- | :--- |
| `dashboard/` | `DashboardController` | Santri, Pendaftaran, Pemeriksaan, Pembayaran | Statistik harian, antrean aktif, grafik kunjungan |
| `master_santri/` | `SantriController` | `Santri` (`$primaryKey = 'id_santri'`) | CRUD Santri, no_induk, no_rm, filter asrama |
| `master_obat/` | `ObatController` | `MasterObat`, `StokMasuk`, `StokKeluar` | CRUD Obat, stok minimum alert, kartu stok |
| `master_penyakit/` | `PenyakitController` | `MasterPenyakit` | Katalog ICD & diagnosa |
| `master_tindakan/` | `TindakanController` | `MasterTindakan` | Tarif tindakan klinik |
| `pendaftaran/` | `PendaftaranController` | `Pendaftaran`, `Santri` | Cetak nomor antrean, filter tanggal, rawat jalan/inap |
| `pemeriksaan/` | `PemeriksaanController` | `Pemeriksaan`, `MasterPenyakit`, `MasterTindakan` | Form anamnesa, TTV (tekanan darah, suhu), resep |
| `rawat_inap/` | `RawatInapController` | `RawatInap`, `RawatInapObservasi` | Manajemen bangsal/kamar, form observasi TTV berkala |
| `apotek/` | `ApotekController` | `Apotek`, `ApotekDetail`, `StokKeluar` | Verifikasi resep, penyerahan obat, update stok otomatis |
| `pembayaran/` | `PembayaranController` | `Pembayaran`, `PembayaranDetail` | Kasir, rincian biaya, kalkulasi grand total |
| `surat/` | `SuratController` | `Surat` | Generator Surat Izin Pulang & Surat Rujukan |
| `rekam_medis/` | `RekamMedisController` | `Pemeriksaan`, `Santri` (View `v_rekam_medis`) | Riwayat medis santri per no_rm |
| `laporan/` | `LaporanController` | Multi-model (View `v_laporan_pembayaran`) | Filter laporan kunjungan, keuangan, dan stok |
| `users/` | `UserController` | `User` | Role: ADMIN, DOKTER, PERAWAT, FO, APOTEKER, PENGURUS |
| `pengaturan/` | `PengaturanController` | `Pengaturan` | Profil klinik, tarif dasar pendaftaran/surat, logo |

---

## 3. Aturan Khusus Migrasi Kode

### A. Autentikasi & Password Compatibility
Database lama menggunakan MD5 untuk password `admin123`.
Buat kustom logic pada proses Login:
```php
// Cek MD5 untuk password warisan lama
if (strlen($user->password) === 32 && md5($password) === $user->password) {
    // Re-hash otomatis ke standar Bcrypt Laravel
    $user->password = Hash::make($password);
    $user->save();
    Auth::login($user);
    return redirect()->intended('dashboard');
}

// Login standar Laravel
if (Auth::attempt(['username' => $username, 'password' => $password, 'status' => 'AKTIF'])) {
    return redirect()->intended('dashboard');
}