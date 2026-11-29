<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StokMasukRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare data before validation.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('id_obat') && $this->route('id')) {
            $this->merge(['id_obat' => (int) $this->route('id')]);
        }

        if (! $this->filled('tanggal_masuk')) {
            $this->merge(['tanggal_masuk' => now('Asia/Jakarta')->toDateTimeString()]);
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
            'id_obat' => ['required', 'integer', 'exists:master_obat,id_obat'],
            'tanggal_masuk' => ['required', 'date'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'no_batch' => ['nullable', 'string', 'max:50'],
            'tanggal_expired' => ['nullable', 'date'],
            'supplier' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Custom attribute names for validation errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id_obat' => 'Obat',
            'tanggal_masuk' => 'Tanggal Masuk',
            'jumlah' => 'Jumlah Masuk',
            'no_batch' => 'Nomor Batch',
            'tanggal_expired' => 'Tanggal Kadaluarsa',
            'supplier' => 'Pemasok / Supplier',
            'keterangan' => 'Keterangan Pengadaan',
        ];
    }
}
