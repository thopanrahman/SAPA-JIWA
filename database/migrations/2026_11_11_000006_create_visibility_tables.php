<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Visibilitas per akun.
     *
     * Tabel ini hanya mengatur tampilan bagi satu akun. Tidak ada penghapusan
     * global: sumber data dan akses pengguna lain yang berhak tetap utuh.
     * Kombinasi (resource_id, user_id) unik.
     */
    public function up(): void
    {
        Schema::create('complaint_visibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')
                ->constrained('complaints', 'complaint_id')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users', 'user_id')
                ->cascadeOnDelete();
            $table->timestampTz('hidden_at')->useCurrent();

            $table->unique(['complaint_id', 'user_id'], 'complaint_visibilities_pair_unique');
        });

        Schema::create('message_visibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')
                ->constrained('messages', 'message_id')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users', 'user_id')
                ->cascadeOnDelete();
            $table->timestampTz('hidden_at')->useCurrent();

            $table->unique(['message_id', 'user_id'], 'message_visibilities_pair_unique');
        });

        Schema::create('conversation_visibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')
                ->constrained('conversations', 'conversation_id')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users', 'user_id')
                ->cascadeOnDelete();
            $table->timestampTz('hidden_at')->useCurrent();

            $table->unique(['conversation_id', 'user_id'], 'conversation_visibilities_pair_unique');
        });

        Schema::create('attachment_visibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attachment_id')
                ->constrained('attachments', 'attachment_id')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users', 'user_id')
                ->cascadeOnDelete();
            $table->timestampTz('hidden_at')->useCurrent();

            $table->unique(['attachment_id', 'user_id'], 'attachment_visibilities_pair_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachment_visibilities');
        Schema::dropIfExists('conversation_visibilities');
        Schema::dropIfExists('message_visibilities');
        Schema::dropIfExists('complaint_visibilities');
    }
};
