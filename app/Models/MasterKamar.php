<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterKamar extends Model
{
    use SoftDeletes;

    protected $table = 'master_kamar';

    protected $primaryKey = 'id_kamar';

    protected $guarded = ['id_kamar'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kapasitas_bed' => 'integer',
        ];
    }

    /**
     * Generate list of bed labels (Bed 1, Bed 2, ...) based on room capacity.
     *
     * @return list<string>
     */
    public function getBedLabels(): array
    {
        if (! empty($this->daftar_bed)) {
            $beds = array_filter(array_map('trim', explode(',', (string) $this->daftar_bed)));
            if (! empty($beds)) {
                return array_values($beds);
            }
        }

        $count = max(1, (int) $this->kapasitas_bed);
        $beds = [];
        for ($i = 1; $i <= $count; $i++) {
            $beds[] = "Bed {$i}";
        }

        return $beds;
    }

    /**
     * Relationship to creator user.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    /**
     * Relationship to active/past rawat inap admissions assigned to this room name.
     */
    public function rawatInaps(): HasMany
    {
        return $this->hasMany(RawatInap::class, 'kamar', 'nama_kamar');
    }
}
