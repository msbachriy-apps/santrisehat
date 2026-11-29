<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Models\Santri;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Santri>
 */
class SantriFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Santri>
     */
    protected $model = Santri::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $idNumber = (string) fake()->unique()->numerify('##########');

        return [
            'id_santri' => $idNumber,
            'no_induk' => $idNumber,
            'no_rm' => 'RM-'.fake()->unique()->numerify('#####'),
            'nama' => fake()->name('male'),
            'jenis_kelamin' => SantriGender::L->value,
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => fake()->date('Y-m-d', '-15 years'),
            'asrama' => 'Sunan Giri',
            'kamar' => 'A-01',
            'sekolah' => 'MA Darul Ulum',
            'kelas' => '10 IPA 1',
            'golongan_darah' => 'O',
            'alergi' => null,
            'riwayat_penyakit' => null,
            'alamat' => fake()->address(),
            'status' => SantriStatus::Aktif->value,
        ];
    }

    /**
     * State for inactive alumni santri.
     */
    public function alumni(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SantriStatus::Alumni->value,
        ]);
    }

    /**
     * State for santri who has moved out / mutasi.
     */
    public function mutasi(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SantriStatus::Mutasi->value,
        ]);
    }
}
