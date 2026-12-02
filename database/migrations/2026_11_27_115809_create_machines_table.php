<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machines', function (Blueprint $table) {
            $table->id();

            $table->string('machine_code', 30)->unique();

            // washer atau dryer
            $table->string('type', 20);
            
            // Kapasitas nominal mesin (informasi administrasi).
            // Tidak digunakan sebagai syarat alokasi antrean.
            $table->decimal('capacity', 5, 2)->default(8);

            // available, reserved, in_use, maintenance, broken
            $table->string('status', 20)->default('available');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};
