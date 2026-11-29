<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\MasterStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTindakanRequest extends FormRequest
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
            'nama_tindakan' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'jenis_input' => ['nullable', 'string', Rule::in(['normal', 'jumlah', 'lainnya'])],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string', Rule::enum(MasterStatus::class)],
        ];
    }
}
