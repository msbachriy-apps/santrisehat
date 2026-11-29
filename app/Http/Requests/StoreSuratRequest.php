<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('jenis_surat') === 'PULANG') {
            $tglMulai = $this->input('tanggal_mulai') ?: date('Y-m-d');
            $tglSelesai = $this->input('tanggal_selesai');
            $lamaHari = $this->input('lama_hari');

            if (empty($tglSelesai) && ! empty($lamaHari) && (int) $lamaHari >= 1) {
                $tglSelesai = Carbon::parse($tglMulai)->addDays((int) $lamaHari - 1)->toDateString();
                $this->merge(['tanggal_selesai' => $tglSelesai]);
            } elseif (! empty($tglSelesai) && empty($lamaHari)) {
                $start = Carbon::parse($tglMulai);
                $end = Carbon::parse($tglSelesai);
                $lamaHari = max(1, (int) $start->diffInDays($end) + 1);
                $this->merge(['lama_hari' => $lamaHari]);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id_santri' => ['required', 'string', Rule::exists('santri', 'id_santri')->whereNull('deleted_at')],
            'jenis_surat' => ['required', 'string', Rule::in(['RUJUK', 'PULANG'])],
            'asal_data' => ['nullable', 'string', Rule::in(['PEMERIKSAAN', 'RAWAT_INAP', 'MANUAL'])],
            'id_pemeriksaan' => ['nullable', 'integer', Rule::exists('pemeriksaan', 'id_pemeriksaan')->whereNull('deleted_at')],
            'id_rawat_inap' => ['nullable', 'integer', Rule::exists('rawat_inap', 'id_rawat_inap')->whereNull('deleted_at')],
            'tujuan_rujukan' => ['nullable', 'string', 'max:200'],
            'tujuan' => ['nullable', 'string', 'max:200'],
            'diagnosis' => ['nullable', 'string', 'max:1000'],
            'isi_surat' => ['nullable', 'string', 'max:2000'],
            'nama_penanggung_jawab' => ['nullable', 'string', 'max:150'],
            'no_wa' => ['nullable', 'string', 'max:30'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'required_if:jenis_surat,PULANG', 'date', 'after_or_equal:tanggal_mulai'],
            'lama_hari' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_selesai.required_if' => 'Tanggal selesai wajib dipilih untuk surat izin pulang.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ];
    }
}
