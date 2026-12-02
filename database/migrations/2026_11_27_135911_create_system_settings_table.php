<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();

            // Nama unik pengaturan
            $table->string('key', 100)->unique();

            // Nilai pengaturan
            $table->text('value')->nullable();

            // Kelompok pengaturan
            $table->string('group', 50)->index();

            // Penjelasan pengaturan
            $table->text('description')->nullable();

            // Owner yang terakhir mengubah pengaturan
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
