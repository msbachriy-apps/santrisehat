# Modul Autentikasi & Pengguna

## Alur Migrasi
- Tabel sumber: `users` / `pengguna`
- Model: `App\Models\User`
- Login & Register: Menggunakan Laravel Breeze / Fortify.

## Penanganan Hash Password Lama
Jika sistem lama menggunakan format non-standar, gunakan listener event autentikasi:
1. Verifikasi kecocokan hash lama.
2. Jika valid, update kolom `password` menggunakan `Hash::make()` secara otomatis saat login berhasil.