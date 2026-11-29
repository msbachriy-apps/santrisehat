<?php

declare(strict_types=1);

use App\Enums\MasterStatus;
use App\Models\MasterObat;
use App\Models\MasterTindakan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Master Tindakan Medis: Pemasangan Infus
        MasterTindakan::updateOrCreate(
            ['nama_tindakan' => 'Pemasangan Infus'],
            [
                'harga' => 25000.00,
                'satuan' => 'tindakan',
                'jenis_input' => 'normal',
                'keterangan' => 'Pemasangan jalur infus intravena (IV Line) dan fiksasi steril',
                'status' => MasterStatus::Aktif,
            ]
        );

        // 2. Master Obat & Alkes Farmasi: Cairan Infus, Abocath, Infus Set
        MasterObat::updateOrCreate(
            ['nama_obat' => 'Cairan Infus Ringer Lactate (RL) 500ml'],
            [
                'satuan' => 'botol',
                'stok' => 50,
                'stok_minimum' => 10,
                'lokasi_rak' => 'Rak Alkes & Cairan A',
                'keterangan' => 'Cairan resusitasi & rehidrasi kristaloid fisiologis',
                'status' => MasterStatus::Aktif,
            ]
        );

        MasterObat::updateOrCreate(
            ['nama_obat' => 'Cairan Infus Dextrose 5% (D5) 500ml'],
            [
                'satuan' => 'botol',
                'stok' => 50,
                'stok_minimum' => 10,
                'lokasi_rak' => 'Rak Alkes & Cairan A',
                'keterangan' => 'Cairan infus penambah energi glukosa kristaloid',
                'status' => MasterStatus::Aktif,
            ]
        );

        MasterObat::updateOrCreate(
            ['nama_obat' => 'Abocath / IV Cannula No. 22G'],
            [
                'satuan' => 'pcs',
                'stok' => 100,
                'stok_minimum' => 20,
                'lokasi_rak' => 'Rak Jarum & Spuit B',
                'keterangan' => 'Jarum kateter intravena steril nomor 22G',
                'status' => MasterStatus::Aktif,
            ]
        );

        MasterObat::updateOrCreate(
            ['nama_obat' => 'Infus Set Dewasa (Infusion Set)'],
            [
                'satuan' => 'set',
                'stok' => 80,
                'stok_minimum' => 15,
                'lokasi_rak' => 'Rak Alkes & Selang B',
                'keterangan' => 'Set selang infus makro drip steril dewasa dengan filter',
                'status' => MasterStatus::Aktif,
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        MasterTindakan::where('nama_tindakan', 'Pemasangan Infus')->delete();
        MasterObat::whereIn('nama_obat', [
            'Cairan Infus Ringer Lactate (RL) 500ml',
            'Cairan Infus Dextrose 5% (D5) 500ml',
            'Abocath / IV Cannula No. 22G',
            'Infus Set Dewasa (Infusion Set)',
        ])->delete();
    }
};
