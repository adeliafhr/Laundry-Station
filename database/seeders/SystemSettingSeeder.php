<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'queue_grace_period',
                'value' => '5',
                'group' => 'queue',
                'description' => 'Batas waktu pelanggan datang setelah dipanggil (menit).',
            ],
            [
                'key' => 'auto_machine_allocation',
                'value' => '1',
                'group' => 'queue',
                'description' => 'Mengaktifkan pemanggilan antrean dan alokasi mesin secara otomatis.',
            ],
            [
                'key' => 'wash_duration',
                'value' => '30',
                'group' => 'machine',
                'description' => 'Durasi standar penggunaan mesin cuci (menit).',
            ],
            [
                'key' => 'dry_duration',
                'value' => '30',
                'group' => 'machine',
                'description' => 'Durasi standar penggunaan mesin pengering (menit).',
            ],
            [
                'key' => 'machine_capacity',
                'value' => '8',
                'group' => 'machine',
                'description' => 'Kapasitas default mesin baru (kg).',
            ],
            [
                'key' => 'coin_max_weight',
                'value' => '8',
                'group' => 'laundry',
                'description' => 'Batas maksimal berat Laundry Koin per transaksi (kg).',
            ],
            [
                'key' => 'regular_package_weight',
                'value' => '8',
                'group' => 'laundry',
                'description' => 'Berat standar paket Laundry Reguler (kg).',
            ],
            [
                'key' => 'stamp_reward_threshold',
                'value' => '10',
                'group' => 'reward',
                'description' => 'Jumlah stamp untuk menukarkan reward.',
            ],
            [
                'key' => 'payment_method',
                'value' => 'cash',
                'group' => 'payment',
                'description' => 'Metode pembayaran yang digunakan.',
            ],
        ];

        foreach ($settings as $setting) {
            DB::table('system_settings')->insertOrIgnore([
                ...$setting,
                'updated_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
