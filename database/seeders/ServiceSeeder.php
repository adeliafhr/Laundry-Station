<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            // =====================================
            // LAUNDRY KOIN (SELF SERVICE)
            // =====================================
            [
                'type' => 'coin',
                'name' => 'Cuci Saja (Basah)',
                'price' => 10000,
            ],
            [
                'type' => 'coin',
                'name' => 'Kering Saja',
                'price' => 10000,
            ],
            [
                'type' => 'coin',
                'name' => 'Cuci Kering',
                'price' => 20000,
            ],
            [
                'type' => 'coin',
                'name' => 'Bed Cover',
                'price' => 20000,
            ],
            [
                'type' => 'coin',
                'name' => 'Selimut/Sprei',
                'price' => 20000,
            ],

            // =====================================
            // LAUNDRY REGULER (DROP OFF)
            // =====================================
            [
                'type' => 'regular',
                'name' => 'Cuci Saja',
                'price' => 15000,
            ],
            [
                'type' => 'regular',
                'name' => 'Cuci Kering',
                'price' => 25000,
            ],
            [
                'type' => 'regular',
                'name' => 'Cuci Kering Lipat',
                'price' => 30000,
            ],
            [
                'type' => 'regular',
                'name' => 'Cuci Setrika',
                'price' => 45000,
            ],
            [
                'type' => 'regular',
                'name' => 'Bed Cover',
                'price' => 25000,
            ],
            [
                'type' => 'regular',
                'name' => 'Selimut/Sprei',
                'price' => 25000,
            ],
            [
                'type' => 'regular',
                'name' => 'Setrika Per Kg',
                'price' => 4000,
            ],
        ];

        foreach ($services as $service) {
            DB::table('services')->updateOrInsert(
                [
                    'type' => $service['type'],
                    'name' => $service['name'],
                ],
                [
                    'price' => $service['price'],
                    'is_active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
