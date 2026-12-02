<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_redemptions', function (Blueprint $table) {
            $table->id();

            // Pelanggan yang menukarkan stamp
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Jumlah stamp yang digunakan
            $table->unsignedInteger('stamps_used')->default(10);

            // Status reward
            // available, used, cancelled
            $table->string('status', 20)->default('available');

            // Waktu penukaran dan penggunaan
            $table->timestamp('redeemed_at');
            $table->timestamp('used_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_redemptions');
    }
};
