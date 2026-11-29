<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdmisiRawatInapRequest extends FormRequest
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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id_pendaftaran' => [
                'required',
                'integer',
                Rule::exists('pendaftaran', 'id_pendaftaran')->whereNull('deleted_at'),
            ],
            'kamar' => ['required', 'string', 'max:50'],
            'tempat_tidur' => ['required', 'string', 'max:30'],
            'keluhan_masuk' => ['nullable', 'string', 'max:2000'],
            'diagnosa_awal' => ['nullable', 'string', 'max:1000'],
            'id_tindakan' => [
                'nullable',
                'integer',
                Rule::exists('master_tindakan', 'id_tindakan')->whereNull('deleted_at'),
            ],
            'jumlah_tindakan' => ['nullable', 'integer', 'min:1', 'max:100'],
            'tindakan_lain' => ['nullable', 'string', 'max:255'],
            'catatan_resep' => ['nullable', 'string', 'max:2000'],
            'konfirmasi_alih_layanan' => ['nullable'],
        ];
    }

    /**
     * Custom validation error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_pendaftaran.required' => 'Pendaftaran santri untuk rawat inap wajib dipilih.',
            'id_pendaftaran.exists' => 'Data pendaftaran santri tidak ditemukan.',
            'kamar.required' => 'Nama / nomor kamar rawat inap wajib diisi.',
            'tempat_tidur.required' => 'Nomor tempat tidur / bed wajib diisi.',
            'id_tindakan.exists' => 'Tindakan medis tidak valid atau tidak aktif.',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $validator): void {
            $idPendaftaran = (int) $this->input('id_pendaftaran');
            $santriId = $this->input('santri_id') ?? $this->input('id_santri');

            if (! $santriId && $idPendaftaran > 0) {
                $santriId = \App\Models\Pendaftaran::where('id_pendaftaran', $idPendaftaran)->value('id_santri');
            }

            if ($santriId) {
                $today = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();

                $sudahRawatHariIni = \App\Models\RawatInap::query()
                    ->where('id_santri', $santriId)
                    ->whereDate('tanggal_masuk', $today)
                    ->exists();

                if ($sudahRawatHariIni) {
                    $validator->errors()->add('id_santri', 'Santri ini sudah memiliki riwayat rawat inap hari ini. Batas maksimal 1 kali rawat inap per hari.');
                }

                // Cek Skenario A jika santri masih aktif di Rawat Jalan
                $activeRj = \App\Models\Pendaftaran::query()
                    ->where('id_santri', $santriId)
                    ->whereDate('tanggal_daftar', $today)
                    ->where('jenis_pelayanan', \App\Enums\PelayananType::RawatJalan->value)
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
                }
            }
        });
    }
}
