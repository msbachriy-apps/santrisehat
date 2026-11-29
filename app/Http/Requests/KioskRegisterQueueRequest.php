<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PelayananType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KioskRegisterQueueRequest extends FormRequest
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
        $sanitized = [];

        if ($this->has('id_santri')) {
            $rawId = (string) $this->input('id_santri');
            $cleanId = trim(strip_tags($rawId));
            $cleanId = preg_replace('/[\x00-\x1F\x7F]/u', '', $cleanId) ?? '';
            $sanitized['id_santri'] = $cleanId;
        }

        if ($this->has('jenis_pelayanan')) {
            $rawLayanan = (string) $this->input('jenis_pelayanan');
            $sanitized['jenis_pelayanan'] = strtoupper(trim(strip_tags($rawLayanan)));
        } else {
            $sanitized['jenis_pelayanan'] = PelayananType::RawatJalan->value;
        }

        if ($this->has('keluhan_awal')) {
            $rawKeluhan = (string) $this->input('keluhan_awal');
            $sanitized['keluhan_awal'] = trim(strip_tags($rawKeluhan));
        }

        $this->merge($sanitized);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id_santri' => [
                'required',
                'string',
                'max:30',
                Rule::exists('santri', 'id_santri')->whereNull('deleted_at'),
            ],
            'jenis_pelayanan' => [
                'sometimes',
                'string',
                Rule::in([
                    PelayananType::RawatJalan->value,
                    PelayananType::RawatInap->value,
                ]),
            ],
            'keluhan_awal' => ['nullable', 'string', 'max:1000'],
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
            'id_santri.required' => 'Data santri tidak boleh kosong. Silakan pilih santri terlebih dahulu.',
            'id_santri.exists' => 'Data santri tidak ditemukan di sistem atau telah dinonaktifkan.',
            'jenis_pelayanan.in' => 'Jenis pelayanan tidak valid (harus Rawat Jalan atau Rawat Inap).',
            'keluhan_awal.max' => 'Keluhan awal maksimal 1.000 karakter.',
        ];
    }

    /**
     * Resolved clinical service type enum.
     */
    public function pelayananType(): PelayananType
    {
        $raw = (string) $this->validated('jenis_pelayanan', PelayananType::RawatJalan->value);

        return PelayananType::tryFrom($raw) ?? PelayananType::RawatJalan;
    }
}
