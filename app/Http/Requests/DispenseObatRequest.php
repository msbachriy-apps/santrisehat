<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DispenseObatRequest extends FormRequest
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
        $idParam = $this->route('id');
        if (! $this->filled('id_pendaftaran') && $idParam) {
            $apotek = \App\Models\Apotek::find($idParam);
            if ($apotek) {
                $idPendaftaran = $apotek->pemeriksaan?->id_pendaftaran
                    ?? $apotek->pembayaran?->id_pendaftaran
                    ?? $apotek->rawatInap?->id_pendaftaran
                    ?? (int) $idParam;
                $this->merge(['id_pendaftaran' => $idPendaftaran]);
            } else {
                $this->merge(['id_pendaftaran' => (int) $idParam]);
            }
        }

        if ($this->has('items') && is_array($this->input('items'))) {
            $mappedItems = array_map(function ($it) {
                if (isset($it['jumlah']) && ! isset($it['qty'])) {
                    $it['qty'] = $it['jumlah'];
                }
                return $it;
            }, $this->input('items'));
            $this->merge(['items' => $mappedItems]);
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
            'id_pendaftaran' => [
                'required',
                'integer',
                Rule::exists('pendaftaran', 'id_pendaftaran')->whereNull('deleted_at'),
            ],
            'items' => ['nullable', 'array'],
            'items.*.id_obat' => [
                'required_with:items',
                'integer',
                Rule::exists('master_obat', 'id_obat')->whereNull('deleted_at'),
            ],
            'items.*.qty' => ['required_with:items', 'integer', 'min:1', 'max:1000'],
            'items.*.aturan_pakai' => ['nullable', 'string', 'max:100'],
            'items.*.keterangan' => ['nullable', 'string', 'max:255'],
            'catatan_apoteker' => ['nullable', 'string', 'max:1000'],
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
            'id_pendaftaran.required' => 'Pendaftaran antrean apotek wajib dipilih.',
            'id_pendaftaran.exists' => 'Data pendaftaran tidak ditemukan.',
            'items.*.id_obat.exists' => 'Item obat tidak valid atau sudah tidak aktif di master obat.',
            'items.*.qty.min' => 'Jumlah obat yang diserahkan minimal 1 item.',
        ];
    }
}
