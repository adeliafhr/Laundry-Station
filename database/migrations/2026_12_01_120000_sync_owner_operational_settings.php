<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('system_settings')) {
            return;
        }

        // Nilai 30 berasal dari nilai awal lama. Sesuaikan hanya nilai default
        // tersebut menjadi 35 menit; nilai khusus yang pernah diatur Owner tidak ditimpa.
        DB::table('system_settings')
            ->where('key', 'wash_duration')
            ->where('value', '30')
            ->update(['value' => '35', 'updated_at' => now()]);

        DB::table('system_settings')->insertOrIgnore([
            'key' => 'auto_machine_allocation',
            'value' => '1',
            'group' => 'queue',
            'description' => 'Mengaktifkan pemanggilan antrean dan alokasi mesin secara otomatis.',
            'updated_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('system_settings')) {
            return;
        }

        DB::table('system_settings')
            ->where('key', 'auto_machine_allocation')
            ->delete();

        // Tidak mengembalikan wash_duration ke 30 karena dapat menghapus
        // perubahan nilai operasional yang dibuat Owner setelah migrasi.
    }
};
