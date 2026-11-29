<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The model being factory-built.
     *
     * @var string
     */
    protected $model = User::class;

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_lengkap' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Set user as admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Admin,
        ]);
    }

    /**
     * Set user as doctor.
     */
    public function dokter(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Dokter,
        ]);
    }

    /**
     * Set user as nurse.
     */
    public function perawat(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Perawat,
        ]);
    }

    /**
     * Set user as pharmacist.
     */
    public function apoteker(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Apoteker,
        ]);
    }

    /**
     * Set user as dormitory administrator.
     */
    public function pengurus(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Pengurus,
        ]);
    }
}
