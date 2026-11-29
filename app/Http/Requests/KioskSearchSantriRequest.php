<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KioskSearchSantriRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare inputs for validation (sanitization).
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('q')) {
            $raw = (string) $this->input('q');
            // Strip null bytes, tags, and sanitize control characters
            $clean = trim(strip_tags($raw));
            $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $clean) ?? '';
            $this->merge(['q' => $clean]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'min:1', 'max:100'],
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
            'q.required' => 'Kata kunci pencarian tidak boleh kosong.',
            'q.min' => 'Kata kunci pencarian minimal 2 karakter.',
            'q.max' => 'Kata kunci pencarian maksimal 100 karakter.',
        ];
    }

    /**
     * Get the validated query string.
     */
    public function searchQuery(): string
    {
        return (string) $this->validated('q');
    }
}
