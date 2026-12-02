<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queues', function (Blueprint $table) {
            $table->id();

            // Relasi transaksi
            $table->foreignId('transaction_id')
                ->constrained('transactions')
                ->cascadeOnDelete();

            // Mesin yang dialokasikan
            $table->foreignId('machine_id')
                ->nullable()
                ->constrained('machines')
                ->nullOnDelete();

            // Informasi antrean
            $table->date('queue_date');
            $table->unsignedInteger('queue_number');

            // Tahapan mesin
            $table->string('stage', 20);

            // Status antrean
            $table->string('status', 20)->default('waiting');

            // Konfirmasi kasir
            $table->boolean('confirmation_required')->default(true);

            // Durasi penggunaan mesin (menit)
            $table->unsignedInteger('duration_minutes')->default(30);

            // Pemanggilan antrean
            $table->timestamp('called_at')->nullable();
            $table->timestamp('confirmation_deadline_at')->nullable();

            // Konfirmasi pembayaran
            $table->timestamp('confirmed_at')->nullable();

            $table->foreignId('confirmed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Penggunaan mesin
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // Informasi skip
            $table->timestamp('skipped_at')->nullable();

            $table->foreignId('skipped_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('skip_reason')->nullable();

            $table->timestamps();

            // Nomor antrean terpisah per tanggal dan tahap
            $table->unique(
                ['queue_date', 'stage', 'queue_number'],
                'queues_daily_stage_number_unique'
            );

            // Satu transaksi maksimal satu antrean per tahap
            $table->unique(
                ['transaction_id', 'stage'],
                'queues_transaction_stage_unique'
            );

            $table->index(['stage', 'status']);
            $table->index(['machine_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queues');
    }
};
