<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanPemeriksaanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare inputs for validation (sanitization).
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('keluhan_utama') && ! $this->filled('keluhan')) {
            $this->merge(['keluhan' => $this->input('keluhan_utama')]);
        } elseif ($this->has('keluhan') && ! $this->filled('keluhan_utama')) {
            $this->merge(['keluhan_utama' => $this->input('keluhan')]);
        }

        if ($this->has('keluhan')) {
            $this->merge(['keluhan' => trim(strip_tags((string) $this->input('keluhan')))]);
        }

        if ($this->has('keputusan_akhir')) {
            $this->merge(['keputusan_akhir' => strtoupper(trim((string) $this->input('keputusan_akhir')))]);
        }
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
            'keluhan' => ['required', 'string', 'max:2000'],
            'keluhan_utama' => ['nullable', 'string', 'max:2000'],
            'anamnesa' => ['nullable', 'string', 'max:2000'],
            'tekanan_darah' => ['nullable', 'string', 'max:20'],
            'nadi' => ['nullable', 'integer', 'between:30,250'],
            'respirasi' => ['nullable', 'integer', 'between:8,80'],
            'suhu' => ['nullable', 'numeric', 'between:30.0,45.0'],
            'id_penyakit' => [
                'nullable',
                'integer',
                Rule::exists('master_penyakit', 'id_penyakit')->whereNull('deleted_at'),
            ],
            'diagnosa' => ['nullable', 'string', 'max:1000'],
            'diagnosa_lain' => ['nullable', 'string', 'max:1000'],
            'id_tindakan' => [
                'nullable',
                'integer',
                Rule::exists('master_tindakan', 'id_tindakan')->whereNull('deleted_at'),
            ],
            'tindakan_lain' => ['nullable', 'string', 'max:255'],
            'jumlah_tindakan' => ['nullable', 'integer', 'min:1', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'catatan_dokter' => ['nullable', 'string', 'max:2000'],
            'kamar_rawat' => ['nullable', 'string', 'max:100'],
            'bed_rawat' => ['nullable', 'string', 'max:50'],
            'tujuan_rujukan' => ['nullable', 'string', 'max:200'],
            'tujuan' => ['nullable', 'string', 'max:200'],
            'lama_hari' => ['nullable', 'integer', 'min:1'],
            'resep_obat' => ['nullable', 'string'],
            'keputusan_akhir' => [
                'required',
                'string',
                Rule::in(['RAWAT_JALAN', 'RAWAT_INAP', 'RUJUK', 'PULANG', 'SELESAI']),
            ],
            'resep_items' => ['nullable', 'array'],
            'resep_items.*.id_obat' => [
                'required_with:resep_items',
                'integer',
                Rule::exists('master_obat', 'id_obat')->whereNull('deleted_at'),
            ],
            'resep_items.*.qty' => ['required_with:resep_items', 'integer', 'min:1', 'max:1000'],
            'resep_items.*.aturan_pakai' => ['nullable', 'string', 'max:100'],
            'resep_items.*.keterangan' => ['nullable', 'string', 'max:255'],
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
            'id_pendaftaran.required' => 'Pendaftaran pasien wajib dipilih.',
            'id_pendaftaran.exists' => 'Data pendaftaran pasien tidak ditemukan.',
            'keluhan.required' => 'Keluhan pasien wajib diisi.',
            'keputusan_akhir.required' => 'Keputusan akhir pemeriksaan wajib dipilih.',
            'keputusan_akhir.in' => 'Keputusan akhir tidak valid (Rawat Jalan, Rawat Inap, Rujuk, atau Pulang).',
            'suhu.between' => 'Nilai suhu tubuh harus berada dalam rentang 30.0 - 45.0 °C.',
        ];
    }
}
