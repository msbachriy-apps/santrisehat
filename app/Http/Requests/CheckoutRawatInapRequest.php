<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRawatInapRequest extends FormRequest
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
            'hasil_akhir' => ['required', 'string', Rule::in(['SEMBUH', 'RUJUK', 'PULANG', 'IZIN_PULANG'])],
            'catatan_keluar' => ['nullable', 'string', 'max:2000'],
            'catatan_resep' => ['nullable', 'string', 'max:2000'],
            'resep_items' => ['nullable', 'array'],
            'resep_items.*.id_obat' => ['required_with:resep_items', 'integer', Rule::exists('master_obat', 'id_obat')->whereNull('deleted_at')],
            'resep_items.*.qty' => ['required_with:resep_items', 'integer', 'min:1'],
            'resep_items.*.aturan_pakai' => ['nullable', 'string', 'max:255'],
            'resep_items.*.keterangan' => ['nullable', 'string', 'max:255'],
            'dispense_langsung' => ['nullable', 'boolean'],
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
            'hasil_akhir.required' => 'Hasil akhir rawat inap wajib dipilih (SEMBUH, RUJUK, atau PULANG).',
            'hasil_akhir.in' => 'Hasil akhir rawat inap harus bernilai SEMBUH, RUJUK, atau PULANG.',
        ];
    }
}
