<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PendaftaranRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_santri' => ['required', 'string', 'exists:santri,id_santri'],
            'jenis_pelayanan' => ['required', 'in:RAWAT_JALAN,RAWAT_INAP'],
            'tujuan' => ['nullable', 'in:PEMERIKSAAN,RAWAT_INAP'],
            'keluhan_awal' => ['nullable', 'string', 'max:1000'],
            'konfirmasi_alih_layanan' => ['nullable'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $santriId = $this->input('id_santri');
            $jenisPelayanan = $this->input('jenis_pelayanan');
            $today = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();

            if (! $santriId || ! $jenisPelayanan) {
                return;
            }

            // 1. Rawat Jalan: Cek apakah sedang dirawat di bangsal (Skenario B) & limit 1x per hari
            if ($jenisPelayanan === 'RAWAT_JALAN') {
                $activeRi = \App\Models\RawatInap::query()
                    ->where('id_santri', $santriId)
                    ->where('status', 'DIRAWAT')
                    ->first();

                if ($activeRi) {
                    $validator->errors()->add('id_santri', "Santri masih berstatus pasien aktif di Rawat Inap (Kamar: {$activeRi->kamar} - Bed: {$activeRi->tempat_tidur}). Selesaikan proses rawat inap terlebih dahulu.");
                    return;
                }

                $hasRawatJalan = \App\Models\Pendaftaran::query()
                    ->where('id_santri', $santriId)
                    ->whereDate('tanggal_daftar', $today)
                    ->where('jenis_pelayanan', 'RAWAT_JALAN')
                    ->where('status', '!=', \App\Enums\PendaftaranStatus::Batal->value)
                    ->exists();

                if ($hasRawatJalan) {
                    $validator->errors()->add('id_santri', 'Santri ini sudah terdaftar di antrean Rawat Jalan untuk hari ini.');
                }
            }

            // 2. Rawat Inap Limit & Cross-Service Alert (Skenario A)
            if ($jenisPelayanan === 'RAWAT_INAP') {
                $isCurrentlyHospitalized = \App\Models\RawatInap::query()
                    ->where('id_santri', $santriId)
                    ->where('status', 'DIRAWAT')
                    ->exists();

                if ($isCurrentlyHospitalized) {
                    $validator->errors()->add('id_santri', 'Santri ini sedang dalam perawatan aktif rawat inap.');
                    return;
                }

                // Cek Skenario A: Deteksi jika santri masih berstatus MENUNGGU atau DIPERIKSA di Rawat Jalan
                $activeRj = \App\Models\Pendaftaran::query()
                    ->where('id_santri', $santriId)
                    ->whereDate('tanggal_daftar', $today)
                    ->where('jenis_pelayanan', 'RAWAT_JALAN')
                    ->whereNotIn('status', [
                        \App\Enums\PendaftaranStatus::Batal->value,
                        \App\Enums\PendaftaranStatus::Selesai->value,
                        \App\Enums\PendaftaranStatus::DirujukInap->value,
                        'BATAL',
                        'SELESAI',
                        'DIRUJUK_INAP',
                    ])
                    ->first();

                if ($activeRj && ! $this->boolean('konfirmasi_alih_layanan')) {
                    $validator->errors()->add('konfirmasi_alih_layanan', 'Santri ini sedang terdaftar di Rawat Jalan. Lanjutkan untuk mengalihkan ke Rawat Inap?');
                    $validator->errors()->add('id_santri', 'Santri ini sedang terdaftar di Rawat Jalan. Lanjutkan untuk mengalihkan ke Rawat Inap?');
                    return;
                }

                $hasRawatInapToday = \App\Models\Pendaftaran::query()
                    ->where('id_santri', $santriId)
                    ->whereDate('tanggal_daftar', $today)
                    ->where('jenis_pelayanan', 'RAWAT_INAP')
                    ->where('status', '!=', \App\Enums\PendaftaranStatus::Batal->value)
                    ->exists();

                if ($hasRawatInapToday) {
                    $validator->errors()->add('id_santri', 'Santri ini sudah memiliki pendaftaran Rawat Inap pada hari ini / sedang dalam perawatan.');
                }
            }

            // 3. Pengurusan Surat Mandiri Limit: Max 1 kali per hari
            if ($this->input('tujuan') === 'SURAT' || $this->input('jenis_pelayanan') === 'SURAT') {
                $hasSuratMandiriToday = \App\Models\Surat::query()
                    ->where('id_santri', $santriId)
                    ->whereDate('tanggal_surat', $today)
                    ->where('asal_data', 'MANDIRI')
                    ->exists();

                if ($hasSuratMandiriToday) {
                    $validator->errors()->add('id_santri', 'Santri ini sudah memiliki pengurusan surat mandiri untuk hari ini.');
                }
            }
        });
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_santri.required' => 'Silakan pilih santri terlebih dahulu.',
            'id_santri.exists' => 'Data santri tidak ditemukan.',
            'jenis_pelayanan.required' => 'Pilih jenis pelayanan (Rawat Jalan / Rawat Inap).',
            'jenis_pelayanan.in' => 'Jenis pelayanan harus RAWAT_JALAN atau RAWAT_INAP.',
            'tujuan.in' => 'Tujuan pelayanan harus PEMERIKSAAN atau RAWAT_INAP.',
            'keluhan_awal.max' => 'Keluhan awal maksimal 1.000 karakter.',
        ];
    }
}
