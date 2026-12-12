<?php

namespace Database\Seeders;

use App\Models\EmissionFactor;
use App\Models\Machine;
use Illuminate\Database\Seeder;

class MachineSeeder extends Seeder
{
    public function run(): void
    {
        $electricity = EmissionFactor::where('type', EmissionFactor::TYPE_ELECTRICITY)
            ->orderBy('id')
            ->first();

        $machines = [
            ['code' => 'MSN-SAW-01', 'name' => 'Mesin Gergaji Panel', 'power_kw' => 3.5, 'status' => 'active'],
            ['code' => 'MSN-SND-01', 'name' => 'Mesin Amplas Orbital', 'power_kw' => 0.75, 'status' => 'active'],
            ['code' => 'MSN-PRS-01', 'name' => 'Mesin Press Laminasi', 'power_kw' => 5.5, 'status' => 'maintenance'],
        ];

        foreach ($machines as $machine) {
            Machine::updateOrCreate(['code' => $machine['code']], $machine + [
                'power_unit' => 'kW',
                'emission_factor_id' => $electricity?->id,
            ]);
        }
    }
}
