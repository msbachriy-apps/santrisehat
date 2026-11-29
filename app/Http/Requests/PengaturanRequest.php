<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PengaturanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare inputs for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('biaya_pendaftaran')) {
            $cleaned = preg_replace('/[^0-9.]/', '', (string) $this->input('biaya_pendaftaran'));
            $this->merge(['biaya_pendaftaran' => $cleaned !== '' ? (float) $cleaned : 0.00]);
        }

        if ($this->has('biaya_surat')) {
            $cleaned = preg_replace('/[^0-9.]/', '', (string) $this->input('biaya_surat'));
            $this->merge(['biaya_surat' => $cleaned !== '' ? (float) $cleaned : 0.00]);
        }

        if ($this->has('biaya_rawat_inap')) {
            $cleaned = preg_replace('/[^0-9.]/', '', (string) $this->input('biaya_rawat_inap'));
            $this->merge(['biaya_rawat_inap' => $cleaned !== '' ? (float) $cleaned : 0.00]);
        }

        if ($this->has('tampilkan_logo_kop')) {
            $this->merge([
                'tampilkan_logo_kop' => $this->boolean('tampilkan_logo_kop'),
            ]);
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
            'nama_instansi' => ['nullable', 'string', 'max:200'],
            'nama_klinik' => ['required', 'string', 'max:200'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'website' => ['nullable', 'string', 'max:100'],
            'pimpinan' => ['nullable', 'string', 'max:150'],
            'dokter_pj' => ['nullable', 'string', 'max:150'],
            'sip_dokter' => ['nullable', 'string', 'max:100'],
            'jam_layanan' => ['nullable', 'string', 'max:150'],
            'nomor_darurat' => ['nullable', 'string', 'max:50'],
            'running_text_tv' => ['nullable', 'string', 'max:2000'],
            'video_url_tv' => ['nullable', 'string', 'max:5000'],
            'biaya_pendaftaran' => ['nullable', 'numeric', 'min:0'],
            'biaya_surat' => ['nullable', 'numeric', 'min:0'],
            'biaya_rawat_inap' => ['nullable', 'numeric', 'min:0'],
            'tampilkan_logo_kop' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:ico,png,svg,x-icon,jpeg,jpg,webp', 'max:1024'],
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
            'nama_klinik' => 'Nama Poskestren / Klinik',
            'alamat' => 'Alamat Klinik',
            'telepon' => 'Nomor Telepon',
            'email' => 'Alamat Email',
            'website' => 'Website Resmi',
            'pimpinan' => 'Kepala / Pimpinan Poskestren',
            'biaya_pendaftaran' => 'Biaya Pendaftaran Default',
            'biaya_surat' => 'Biaya Surat Default',
            'logo' => 'File Logo Poskestren',
            'favicon' => 'File Favicon Sistem',
        ];
    }
}
