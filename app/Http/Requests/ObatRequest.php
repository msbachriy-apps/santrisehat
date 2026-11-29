<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\MasterObat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ObatRequest extends FormRequest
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
        $idObat = $this->route('obat') ? (int) $this->route('obat') : ($this->route('id') ? (int) $this->route('id') : null);
        if ($this->route('obat') instanceof MasterObat) {
            $idObat = (int) $this->route('obat')->id_obat;
        }

        return [
            'nama_obat' => [
                'required',
                'string',
                'max:150',
                Rule::unique('master_obat', 'nama_obat')->ignore($idObat, 'id_obat')->whereNull('deleted_at'),
            ],
            'satuan' => ['required', 'string', 'max:30'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'stok_minimum' => ['nullable', 'integer', 'min:0'],
            'harga_jual' => ['nullable', 'numeric', 'min:0'],
            'lokasi_rak' => ['nullable', 'string', 'max:100'],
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
            'nama_obat.required' => 'Nama obat wajib diisi.',
            'nama_obat.unique' => 'Nama obat sudah ada dalam master data.',
            'satuan.required' => 'Satuan obat wajib diisi.',
            'stok.integer' => 'Jumlah stok harus berupa bilangan bulat.',
            'stok.min' => 'Jumlah stok tidak boleh bernilai negatif.',
            'stok_minimum.integer' => 'Stok minimum harus berupa bilangan bulat.',
            'stok_minimum.min' => 'Stok minimum tidak boleh bernilai negatif.',
            'status.in' => 'Status obat harus AKTIF atau NONAKTIF.',
        ];
    }
}
