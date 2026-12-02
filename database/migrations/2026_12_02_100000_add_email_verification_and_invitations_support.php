<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'requires_email_verification')) {
                $table->boolean('requires_email_verification')
                    ->default(false)
                    ->after('email_verified_at');
            }

            if (!Schema::hasColumn('users', 'is_primary_owner')) {
                $table->boolean('is_primary_owner')
                    ->default(false)
                    ->after('role');
            }

            if (!Schema::hasColumn('users', 'created_by')) {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('is_active')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('users', 'invitation_accepted_at')) {
                $table->timestamp('invitation_accepted_at')
                    ->nullable()
                    ->after('created_by');
            }
        });

        // Tandai owner pertama yang sudah ada tanpa mengubah role, data akun lama,
        // transaksi, atau reward apa pun.
        $firstOwnerId = DB::table('users')
            ->where('role', 'owner')
            ->orderBy('id')
            ->value('id');

        if ($firstOwnerId !== null) {
            DB::table('users')
                ->where('id', $firstOwnerId)
                ->update(['is_primary_owner' => true]);
        }

        if (!Schema::hasTable('user_invitations')) {
            Schema::create('user_invitations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->string('email', 255);
                $table->string('token', 64)->index();
                $table->timestamp('expires_at');
                $table->timestamp('accepted_at')->nullable();
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_invitations');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }

            $columns = array_values(array_filter([
                Schema::hasColumn('users', 'requires_email_verification') ? 'requires_email_verification' : null,
                Schema::hasColumn('users', 'is_primary_owner') ? 'is_primary_owner' : null,
                Schema::hasColumn('users', 'invitation_accepted_at') ? 'invitation_accepted_at' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
