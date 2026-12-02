<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            // Kode transaksi
            $table->string('transaction_code', 50)->unique();

            // Relasi pelanggan dan layanan
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('service_id')
                ->constrained('services')
                ->restrictOnDelete();

            // Informasi pembuat dan petugas transaksi
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Persiapan relasi reward
            // Relasi reward
            $table->foreignId('reward_redemption_id')
                ->nullable()
                ->unique();

            // Berat dan jumlah barang
            $table->decimal('weight_input', 8, 2)->nullable();
            $table->decimal('actual_weight', 8, 2)->nullable();
            $table->unsignedInteger('piece_count')->nullable();

            // Perhitungan harga
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);

            // Informasi pembayaran
            $table->string('payment_method', 20)->nullable();
            $table->string('payment_status', 20)->default('unpaid');
            $table->timestamp('paid_at')->nullable();

            // Status transaksi
            $table->string('status', 20)->default('pending');

            // Catatan transaksi
            $table->text('notes')->nullable();

            // Waktu proses transaksi
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            // Index untuk mempercepat pencarian
            $table->index(['user_id', 'status']);
            $table->index(['service_id', 'status']);
            $table->index(['payment_status', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
