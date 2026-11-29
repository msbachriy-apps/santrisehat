<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSantriRequest extends FormRequest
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
            'id_santri' => ['nullable', 'string', 'max:30', Rule::unique('santri', 'id_santri')->whereNull('deleted_at')],
            'no_induk' => ['nullable', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', 'string', Rule::enum(SantriGender::class)],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'asrama' => ['nullable', 'string', 'max:100'],
            'kamar' => ['nullable', 'string', 'max:50'],
            'sekolah' => ['nullable', 'string', 'max:100'],
            'kelas' => ['nullable', 'string', 'max:50'],
            'golongan_darah' => ['nullable', 'string', 'max:5'],
            'alergi' => ['nullable', 'string', 'max:255'],
            'riwayat_penyakit' => ['nullable', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'string', Rule::enum(SantriStatus::class)],
        ];
    }
}
