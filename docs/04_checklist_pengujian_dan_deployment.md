# Checklist Pengujian & Rilis

- [ ] Seluruh migrasi database berhasil dijalankan tanpa error (`php artisan migrate:status`).
- [ ] Fitur login, logout, dan pemulihan kata sandi berfungsi normal.
- [ ] Validasi form menampilkan pesan kesalahan sesuai bahasa antarmuka.
- [ ] Penyimpanan dan penarikan file/gambar berfungsi via symbolic link.
- [ ] Variabel environment produksi di `.env` sudah diatur (`APP_DEBUG=false`, `APP_ENV=production`).
- [ ] Cache rute dan konfigurasi dioptimalkan (`php artisan config:cache`, `php artisan route:cache`).