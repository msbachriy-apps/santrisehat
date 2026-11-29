<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Santri;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SantriRequest extends FormRequest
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
        $rawRoute = $this->route('santri') instanceof Santri
            ? $this->route('santri')->id_santri
            : ($this->route('santri') ?? $this->route('id'));
        $santriId = is_scalar($rawRoute) ? (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $rawRoute) : null;

        return [
            'id_santri' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('santri', 'id_santri')->ignore($santriId, 'id_santri')->whereNull('deleted_at'),
            ],
            'no_induk' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('santri', 'no_induk')->ignore($santriId, 'id_santri')->whereNull('deleted_at'),
            ],
            'no_rm' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('santri', 'no_rm')->ignore($santriId, 'id_santri')->whereNull('deleted_at'),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'asrama' => ['nullable', 'string', 'max:100'],
            'kamar' => ['nullable', 'string', 'max:50'],
            'sekolah' => ['nullable', 'string', 'max:100'],
            'kelas' => ['nullable', 'string', 'max:50'],
            'nama_ayah' => ['nullable', 'string', 'max:150'],
            'nama_ibu' => ['nullable', 'string', 'max:150'],
            'nama_wali' => ['nullable', 'string', 'max:150'],
            'no_hp_wali' => ['nullable', 'string', 'max:20'],
            'golongan_darah' => ['nullable', 'string', 'max:10'],
            'alergi' => ['nullable', 'string'],
            'riwayat_penyakit' => ['nullable', 'string'],
            'status' => ['nullable', 'in:AKTIF,ALUMNI,KELUAR'],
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
            'nama.required' => 'Nama santri wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus L (Laki-laki) atau P (Perempuan).',
            'no_induk.unique' => 'Nomor induk santri (NIS) sudah terdaftar.',
            'no_rm.unique' => 'Nomor Rekam Medis (No. RM) sudah terdaftar.',
            'id_santri.unique' => 'ID Santri sudah terdaftar dalam sistem.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'status.in' => 'Status santri harus AKTIF, ALUMNI, atau KELUAR.',
        ];
    }
}
