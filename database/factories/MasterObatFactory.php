<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MasterStatus;
use App\Models\MasterObat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MasterObat>
 */
class MasterObatFactory extends Factory
{
    protected $model = MasterObat::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_obat' => fake()->unique()->words(2, true).' '.fake()->randomElement(['500mg', '10mg', 'Syrup']),
            'satuan' => fake()->randomElement(['tablet', 'kapsul', 'botol', 'ampul']),
            'stok' => 100,
            'stok_minimum' => 10,
            'lokasi_rak' => 'Rak '.fake()->randomLetter().'-'.fake()->randomDigitNotNull(),
            'status' => MasterStatus::Aktif,
        ];
    }
}
