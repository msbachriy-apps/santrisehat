# DESIGN.md — SantriSehat V2

## Identity & Audience
- **Product:** SantriSehat V2 (Sistem Informasi Kesehatan & Poskestren Pesantren)
- **Audience:** Tenaga medis pesantren (dokter, perawat, apoteker), petugas front office/kasir, dan santri (layanan kiosk & display antrean).
- **Visual Language:** Clean Clinical Operational (terang, kontras tinggi, fokus pada keterbacaan data medis dan kecepatan aksi).
- **Dial:** `ENERGY 1 / RHYTHM 2 / MOTION 1`

## Color Palette (2 Core + 1 Accent)
- **Core Neutral Base:** Slate (`#ffffff`, `#f8fafc`, `#f1f5f9`, `#334155`, `#0f172a`)
- **Core Dark Navigation:** Deep Slate (`#0f172a` untuk sidebar navigasi tetap)
- **Primary Accent:** Clinical Blue (`#2563eb` / `blue-600`, hover `#1d4ed8` / `blue-700`) — digunakan khusus untuk aksi utama, tautan aktif, dan fokus formulir.
- **Semantic Clinical Status (hanya untuk status nyata):**
  - Sukses / Lunas / Tersedia: `emerald-600` / `emerald-700`
  - Peringatan / Menunggu: `amber-600` / `amber-700`
  - Kritis / Error / Darurat: `rose-600` / `rose-700`

## Typography
- **Primary Sans:** `Plus Jakarta Sans` — dipilih karena keterbacaan angka dan label formulir medis yang jelas di ukuran kecil maupun besar.
- **Monospace:** Hanya untuk data tabular terstruktur (nomor RM, kode transaksi, nominal uang, TTV).

## Principles
- Tidak menggunakan em dash (`—`) pada teks antarmuka.
- Kontrol interaktif wajib menggunakan elemen semantik (`<button>`, `<a href>`), memiliki `cursor: pointer`, focus ring yang jelas, dan target sentuh minimal 44px pada perangkat mobile.
- Animasi dibatasi hanya untuk transisi state yang fungsional dan menghormati `prefers-reduced-motion: reduce`.
