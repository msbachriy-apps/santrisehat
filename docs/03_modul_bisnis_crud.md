# Modul CRUD & Operasional

## Daftar Menu & Endpoint
1. **Dashboard**
   - Route: `/dashboard`
   - Controller: `DashboardController@index`
   - Tampilan: Ringkasan data statistik dalam bentuk metric cards.
2. **Manajemen Data Utama**
   - Route: `/master-data` (Resource route)
   - Controller: `MasterDataController`
   - Validasi: `StoreMasterRequest`, `UpdateMasterRequest`

## Migrasi File Upload
- Pindahkan folder upload lama ke `storage/app/public/`.
- Jalankan `php artisan storage:link` agar file dapat diakses publik.