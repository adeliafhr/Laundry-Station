<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stamp_histories', function (Blueprint $table) {
            $table->id();

            // Pelanggan penerima stamp
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Transaksi yang menjadi dasar pemberian stamp
            $table->foreignId('transaction_id')
                ->nullable()
                ->constrained('transactions')
                ->nullOnDelete();

            // Tanggal perolehan stamp
            $table->date('stamp_date');

            // Jumlah stamp
            $table->unsignedInteger('stamp_value')->default(1);

            $table->timestamps();

            // Satu pelanggan hanya boleh mendapat
            // satu stamp dalam satu tanggal
            $table->unique(
                ['user_id', 'stamp_date'],
                'stamp_user_daily_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stamp_histories');
    }
};
