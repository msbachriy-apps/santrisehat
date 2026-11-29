<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\MasterTindakan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TindakanRequest extends FormRequest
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
        $idTindakan = $this->route('tindakan') ? (int) $this->route('tindakan') : ($this->route('id') ? (int) $this->route('id') : null);
        if ($this->route('tindakan') instanceof MasterTindakan) {
            $idTindakan = (int) $this->route('tindakan')->id_tindakan;
        }

        return [
            'nama_tindakan' => [
                'required',
                'string',
                'max:150',
                Rule::unique('master_tindakan', 'nama_tindakan')->ignore($idTindakan, 'id_tindakan')->whereNull('deleted_at'),
            ],
            'harga' => ['required', 'numeric', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'jenis_input' => ['nullable', 'in:normal,jumlah,lainnya'],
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
            'nama_tindakan.required' => 'Nama tindakan medis wajib diisi.',
            'nama_tindakan.unique' => 'Nama tindakan sudah ada dalam katalog master data.',
            'harga.required' => 'Tarif tindakan wajib diisi.',
            'harga.numeric' => 'Tarif tindakan harus berupa angka.',
            'harga.min' => 'Tarif tindakan tidak boleh bernilai negatif.',
            'status.in' => 'Status tindakan harus AKTIF atau NONAKTIF.',
        ];
    }
}
