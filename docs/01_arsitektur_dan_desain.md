# Arsitektur & Pedoman Desain

## Palet Warna
- **Primary:** `#2563EB` (Aksi & CTA)
- **Background:** `#F8FAFC`
- **Surface:** `#FFFFFF`
- **Teks:** `#0F172A` (Heading), `#334155` (Body)
- **Borders:** `#E2E8F0`

## Standar Kode
- Controller hanya menangani request dan response (Thin Controller).
- Logika bisnis kompleks ditaruh di dalam direktori `app/Services/`.
- Validasi data wajib menggunakan Form Request (`app/Http/Requests/`).