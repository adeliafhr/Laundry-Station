<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_usages', function (Blueprint $table) {
            $table->id();

            // Antrean yang menggunakan mesin
            $table->foreignId('queue_id')
                ->unique()
                ->constrained('queues')
                ->restrictOnDelete();

            // Mesin yang digunakan
            $table->foreignId('machine_id')
                ->constrained('machines')
                ->restrictOnDelete();

            // Waktu penggunaan
            $table->timestamp('started_at');
            $table->unsignedInteger('duration_minutes');

            // Perkiraan waktu selesai
            $table->timestamp('estimated_end_at');

            // Waktu selesai aktual
            $table->timestamp('completed_at')->nullable();

            // Status penggunaan
            // in_progress, completed, interrupted
            $table->string('status', 20)->default('in_progress');

            $table->timestamps();

            $table->index(['machine_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_usages');
    }
};
