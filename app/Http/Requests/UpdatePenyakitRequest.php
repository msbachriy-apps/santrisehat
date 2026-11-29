<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\MasterStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePenyakitRequest extends FormRequest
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
        $rawId = $this->route('id') ?? $this->route('penyakit');
        $idPenyakit = $rawId !== null ? (int) $rawId : null;

        return [
            'kode_icd' => ['required', 'string', 'max:20', Rule::unique('master_penyakit', 'kode_icd')->ignore($idPenyakit, 'id_penyakit')->whereNull('deleted_at')],
            'nama_penyakit' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string', Rule::enum(MasterStatus::class)],
        ];
    }
}
