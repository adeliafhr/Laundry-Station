<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_maintenances', function (Blueprint $table) {
            $table->id();

            // Mesin yang mengalami masalah
            $table->foreignId('machine_id')
                ->constrained('machines')
                ->restrictOnDelete();

            // Petugas yang melaporkan
            $table->foreignId('reported_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Detail kerusakan
            $table->text('problem_description');

            // Waktu perbaikan
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();

            // Status perbaikan
            // ongoing, completed
            $table->string('status', 20)->default('ongoing');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['machine_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_maintenances');
    }
};
