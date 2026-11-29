<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        $rawId = $this->route('id') ?? $this->route('user');
        $idUser = $rawId !== null ? (int) $rawId : null;

        return [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($idUser, 'id_user')->whereNull('deleted_at')],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'string', Rule::enum(UserRole::class)],
            'status' => ['nullable', 'string', Rule::enum(UserStatus::class)],
            'sip' => ['nullable', 'string', 'max:100'],
            'spesialisasi' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'jenis_kelamin' => ['nullable', 'string', 'in:L,P'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'jadwal_praktik' => ['nullable', 'string', 'max:255'],
        ];
    }
}
