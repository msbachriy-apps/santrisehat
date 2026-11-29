# SantriSehat Poskestren V2

Sistem Informasi Manajemen Kesehatan Pesantren (**SIM-Poskestren / Rekam Medis Elektronik**) berbasis web yang terintegrasi dari hulu ke hilir: Kiosk pendaftaran mandiri santri, display antrean TV ruang tunggu, pendaftaran pasien, pemeriksaan poli dokter/perawat, rawat inap bangsal, apotek & farmasi, kasir & arus kas, surat medis, hingga laporan surveilans kesehatan asrama.

---

## Tech Stack
- **Backend:** PHP `^8.3`, Laravel `^13.17`
- **Frontend:** Blade Templates, Tailwind CSS `^4.0` (`@tailwindcss/vite`), Vite `^8.0`, Chart.js
- **Database:** MySQL / MariaDB (Produksi) & SQLite `:memory:` (Testing PHPUnit `^12.5.12`)
- **Desain & Produk:** Lihat [DESIGN.md](DESIGN.md) dan [PRD.md](PRD.md)

---

## Instalasi Lokal
1. **Clone repository & masuk ke folder proyek:**
   ```bash
   git clone https://github.com/msbachriy-apps/santrisehat.git
   cd santrisehat
   ```
2. **Install dependensi PHP & Node.js:**
   ```bash
   composer install
   npm install
   ```
3. **Konfigurasi environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi database (`DB_CONNECTION=mysql`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) pada file `.env`.
4. **Migrasi database & seeder:**
   ```bash
   php artisan migrate --seed
   ```
5. **Build aset frontend & jalankan server:**
   ```bash
   npm run build
   php artisan serve
   ```

---

## Checklist Keamanan & Persiapan Hosting (Produksi)
Sebelum menghubungkan aplikasi ke hosting/server produksi, pastikan hal-hal berikut:

1. **Environment Produksi (`.env`):**
   - Set `APP_ENV=production`
   - Set `APP_DEBUG=false` (wajib agar stack trace & variabel sensitif tidak tampil ke publik)
   - Set `APP_URL=https://domain-anda.com`
   - Pastikan `APP_KEY` terisi hasil `php artisan key:generate`
2. **Document Root:**
   - Arahkan web server (Apache/Nginx) ke folder **`public/`** (bukan root proyek) agar file `.env`, `storage/`, dan `vendor/` tidak dapat diakses langsung dari browser.
3. **Cache Konfigurasi & Route:**
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan storage:link
   ```
4. **Password Akun Bawaan:**
   - Segera ubah seluruh password akun seeder bawaan (`admin`, `dokter`, `perawat`, `apoteker`, `fo`, dll.) melalui menu **Profil Saya** atau **Pengaturan → Pengguna Sistem** setelah deploy.
5. **Izin Folder (`chmod`):**
   - Pastikan folder `storage/` dan `bootstrap/cache/` memiliki izin tulis (`775` / writable oleh user web server).

---

## Pengujian
```bash
php artisan test
```
