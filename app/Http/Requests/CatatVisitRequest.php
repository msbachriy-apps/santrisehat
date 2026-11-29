<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatatVisitRequest extends FormRequest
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
        // Prioritize structured resep_items[] when present and non-empty
        if ($this->has('resep_items') && is_array($this->input('resep_items'))) {
            $filtered = array_values(array_filter($this->input('resep_items'), function ($item) {
                return is_array($item) && ! empty($item['id_obat']);
            }));
            if (! empty($filtered)) {
                $this->merge(['resep_items' => $filtered]);

                return;
            }
        }

        // Fallback: handle id_obat[] flat array input
        if ($this->has('id_obat') && is_array($this->input('id_obat'))) {
            $idObats = $this->input('id_obat');
            $qtys = $this->input('qty_obat', []);
            $keterangans = $this->input('keterangan_obat', []);
            $items = [];
            foreach ($idObats as $idx => $idObat) {
                if (! empty($idObat)) {
                    $items[] = [
                        'id_obat' => (int) $idObat,
                        'qty' => isset($qtys[$idx]) ? max(1, (int) $qtys[$idx]) : 1,
                        'aturan_pakai' => $keterangans[$idx] ?? null,
                        'keterangan' => $keterangans[$idx] ?? null,
                    ];
                }
            }
            $this->merge(['resep_items' => $items]);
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
            'kondisi_pasien' => ['required', 'string', 'max:2000'],
            'tekanan_darah' => ['nullable', 'string', 'max:20'],
            'nadi' => ['nullable', 'integer', 'between:30,250'],
            'respirasi' => ['nullable', 'integer', 'between:8,80'],
            'suhu' => ['nullable', 'numeric', 'between:30.0,45.0'],
            'id_tindakan' => [
                'nullable',
                'integer',
                Rule::exists('master_tindakan', 'id_tindakan')->whereNull('deleted_at'),
            ],
            'jumlah_tindakan' => ['nullable', 'integer', 'min:1', 'max:100'],
            'tindakan_lain' => ['nullable', 'string', 'max:255'],
            'tindakan' => ['nullable', 'string', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'catatan_resep' => ['nullable', 'string', 'max:2000'],
            'resep_items' => ['nullable', 'array'],
            'resep_items.*.id_obat' => ['required_with:resep_items', 'integer', Rule::exists('master_obat', 'id_obat')->whereNull('deleted_at')],
            'resep_items.*.qty' => ['required_with:resep_items', 'integer', 'min:1'],
            'resep_items.*.aturan_pakai' => ['nullable', 'string', 'max:255'],
            'resep_items.*.keterangan' => ['nullable', 'string', 'max:255'],
            'dispense_langsung' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Custom validation error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kondisi_pasien.required' => 'Catatan perkembangan / kondisi pasien wajib diisi.',
            'suhu.between' => 'Nilai suhu tubuh harus berada dalam rentang wajar (30.0 - 45.0 °C).',
        ];
    }
}
