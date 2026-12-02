<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();

            // Pemilik perangkat
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Alamat endpoint browser
            $table->text('endpoint');

            // Hash endpoint untuk mencegah duplikasi
            $table->char('endpoint_hash', 64)->unique();

            // Kunci autentikasi perangkat
            $table->string('public_key', 255);
            $table->string('auth_token', 255);

            // Format enkripsi push notification
            $table->string('content_encoding', 50)
                ->default('aes128gcm');

            // Terakhir digunakan
            $table->timestamp('last_used_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }
};