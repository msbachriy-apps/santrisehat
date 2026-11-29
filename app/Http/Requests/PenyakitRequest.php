<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\MasterPenyakit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenyakitRequest extends FormRequest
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
        $idPenyakit = $this->route('penyakit') ? (int) $this->route('penyakit') : ($this->route('id') ? (int) $this->route('id') : null);
        if ($this->route('penyakit') instanceof MasterPenyakit) {
            $idPenyakit = (int) $this->route('penyakit')->id_penyakit;
        }

        return [
            'nama_penyakit' => [
                'required',
                'string',
                'max:150',
                Rule::unique('master_penyakit', 'nama_penyakit')->ignore($idPenyakit, 'id_penyakit')->whereNull('deleted_at'),
            ],
            'kode_icd' => ['nullable', 'string', 'max:20'],
            'keterangan' => ['nullable', 'string'],
            'status' => ['nullable', 'in:AKTIF,NONAKTIF'],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_penyakit.required' => 'Nama penyakit atau diagnosa wajib diisi.',
            'nama_penyakit.unique' => 'Nama penyakit sudah ada dalam master data.',
            'status.in' => 'Status penyakit harus AKTIF atau NONAKTIF.',
        ];
    }
}
