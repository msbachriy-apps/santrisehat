<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\MasterStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreObatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_obat' => ['required', 'string', 'max:150', Rule::unique('master_obat', 'nama_obat')->whereNull('deleted_at')],
            'satuan' => ['required', 'string', 'max:30'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'stok_minimum' => ['nullable', 'integer', 'min:0'],
            'lokasi_rak' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string', Rule::enum(MasterStatus::class)],
        ];
    }
}
