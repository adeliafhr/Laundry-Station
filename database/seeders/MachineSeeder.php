<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MachineSeeder extends Seeder
{
    public function run(): void
    {
        $machines = [
            // Mesin Cuci
            ['machine_code' => 'WC-01', 'type' => 'washer'],
            ['machine_code' => 'WC-02', 'type' => 'washer'],
            ['machine_code' => 'WC-03', 'type' => 'washer'],
            ['machine_code' => 'WC-04', 'type' => 'washer'],

            // Mesin Pengering
            ['machine_code' => 'PG-01', 'type' => 'dryer'],
            ['machine_code' => 'PG-02', 'type' => 'dryer'],
            ['machine_code' => 'PG-03', 'type' => 'dryer'],
        ];

        foreach ($machines as $machine) {
            DB::table('machines')->updateOrInsert(
                [
                    'machine_code' => $machine['machine_code'],
                ],
                [
                    'type' => $machine['type'],
                    'capacity' => 8.00,
                    'status' => 'available',
                    'updated_at' => now(),
                ]
            );
        }
    }
}
