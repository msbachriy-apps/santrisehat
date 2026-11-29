<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProsesPembayaranRequest extends FormRequest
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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id_pembayaran' => [
                'required',
                'integer',
                Rule::exists('pembayaran', 'id_pembayaran')->whereNull('deleted_at'),
            ],
            'nominal_bayar' => ['required', 'numeric', 'min:0'],
            'metode_pembayaran' => ['required', 'string', Rule::in(['TUNAI', 'TRANSFER', 'QRIS'])],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Custom error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_pembayaran.required' => 'ID tagihan pembayaran wajib diisi.',
            'id_pembayaran.exists' => 'Data tagihan pembayaran tidak ditemukan.',
            'nominal_bayar.required' => 'Nominal uang pembayaran wajib diisi.',
            'nominal_bayar.min' => 'Nominal pembayaran tidak boleh bernilai negatif.',
            'metode_pembayaran.in' => 'Metode pembayaran harus berupa TUNAI, TRANSFER, atau QRIS.',
        ];
    }
}
